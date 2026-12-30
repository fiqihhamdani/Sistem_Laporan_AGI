<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\Urgency;
use App\Models\Activity;
use App\Models\Document;
use App\Models\Donor;
use App\Models\Program;
use App\Models\Stage;
use App\Models\SystemSetting;
use App\Services\ExecutiveReporting;
use App\Services\MonitoringProgress;
use App\Services\Workflow;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Gate;

class MonitoringController extends Controller
{
    public function dashboard(Request $request, MonitoringProgress $progress, ExecutiveReporting $reporting)
    {
        $user = $request->user();
        $programOptions = Program::visibleTo($user)->orderBy('name')->orderBy('id')->get();
        $selectedProgram = $this->selectedProgram($request, $programOptions);
        $programs = $selectedProgram ? $programOptions->where('id', $selectedProgram->id) : $programOptions;
        $programs->load(['activities' => fn ($activities) => $activities->visibleTo($user)->with('stages.documents')]);

        $role = $user->role;
        if ($role === Role::Program) {
            $programs->load('heads');
        }
        $activities = $programs->flatMap->activities;
        $financeCounts = array_fill_keys(array_keys(Document::STATUSES), 0);
        $financeState = $request->query('keuangan', 'pending');
        $financeState = is_string($financeState) && isset($financeCounts[$financeState]) ? $financeState : 'pending';
        $finance = [];
        $tracksUrgency = in_array($role, [Role::Director, Role::Program, Role::Mel], true);
        $urgencyCounts = array_fill_keys(array_column(Urgency::cases(), 'value'), 0);
        $followUps = [];
        if ($tracksUrgency || $role === Role::Finance) {
            $tracked = $activities->flatMap->stages->flatMap->documents->filter(
                fn (Document $document) => $role === Role::Finance
                    ? $document->reviewer() === Role::Finance
                    : in_array($document->submission_type, [Document::FOLLOW_UP, Document::RESULTS], true),
            );
            (new Collection($tracked->all()))->load('latestVersion');
        }
        $counts = array_fill_keys(array_keys(Activity::STATUSES), 0);
        $tasks = [];
        foreach ($programs as $program) {
            $programCounts = array_fill_keys(array_keys(Activity::STATUSES), 0);
            $assignedTeam = $role->isAssignedTeam() || ($role === Role::Program && $program->isCoordinatedBy($user));
            foreach ($program->activities as $activity) {
                $activity->setRelation('program', $program);
                $status = $activity->status();
                $counts[$status]++;
                $programCounts[$status]++;
                foreach ($activity->stages as $stage) {
                    $stage->setRelation('activity', $activity);
                    if (! $stage->isActive()) {
                        continue;
                    }
                    foreach ($stage->documents as $document) {
                        if ($role === Role::Finance && $document->reviewer() === Role::Finance) {
                            $financeCounts[$document->state]++;
                            if ($document->state === $financeState) {
                                $finance[] = [$program, $activity, $stage, $document];
                            }
                        }
                        if ($tracksUrgency && in_array($document->submission_type, [Document::FOLLOW_UP, Document::RESULTS], true)
                            && ($level = $document->latestVersion?->urgency)) {
                            $urgencyCounts[$level->value]++;
                            $followUps[] = [$activity, $stage, $document, $level];
                        }
                    }
                    if ($stage->state === 'approved') {
                        continue;
                    }

                    $monitorAll = $user->role === Role::Director;
                    if (Workflow::canDecide($user, $stage) || ($monitorAll && $stage->state !== 'approved' && $stage->readyForFinal())) {
                        $tasks[] = [$program, $activity, $stage, $stage->state === 'director' ? 'Pengesahan tahap' : Stage::MANAGER_APPROVAL,
                            $stage->statusLabel(), $activity->deadline, null];
                    }
                    if ($stage->documents->isEmpty() && ! $stage->no_documents && ($monitorAll || $user->role === Role::Program)) {
                        $tasks[] = [$program, $activity, $stage, 'Tetapkan dokumen wajib', 'Manager Program', $activity->deadline, null];
                    }
                    if ($stage->documents->isEmpty() && $stage->state === 'returned' && ($monitorAll || $assignedTeam)) {
                        $tasks[] = [$program, $activity, $stage, 'Tahap perlu perbaikan', 'Tim proyek', $activity->deadline, null];
                    }
                    foreach ($stage->documents as $doc) {
                        $assignedWork = $assignedTeam && in_array($doc->state, ['missing', 'revision'], true);
                        $reviewWork = $doc->state === 'pending' && $user->can('review', $doc);
                        if ($assignedWork || $reviewWork || ($monitorAll && $doc->state !== 'approved')) {
                            $owner = $doc->state === 'pending' ? $doc->reviewerLabel() : 'Tim proyek';
                            $tasks[] = [$program, $activity, $stage, $doc->name, $owner, $doc->deadline ?? $activity->deadline, $doc];
                        }
                    }
                }
            }
            $program->statusCounts = $programCounts;
        }
        usort($tasks, fn (array $a, array $b) => ($a[5]?->timestamp ?? PHP_INT_MAX) <=> ($b[5]?->timestamp ?? PHP_INT_MAX));
        $tasks = collect($tasks);
        $queueFilter = 'all';
        $queueOptions = match (true) {
            $role === Role::Director => [
                'director' => 'Pengesahan Direktur', 'revision' => 'Perlu revisi', 'pending' => 'Menunggu pemeriksaan',
            ],
            $role === Role::Mel => [
                'before' => 'Dokumen sebelum', 'after' => 'Dokumen sesudah', 'decision' => 'Persetujuan tahap',
            ],
            $role->isAssignedTeam() => [
                'missing' => 'Belum diunggah', 'revision' => 'Perlu revisi', 'decision' => 'Perbaikan tahap',
            ],
            default => [],
        };
        $queueCounts = ['all' => $tasks->count()];
        if ($queueOptions !== []) {
            $groups = $tasks->groupBy(fn ($task) => match (true) {
                $role === Role::Director && $task[6] === null && $task[2]->state === 'director' => 'director',
                $task[6] === null => 'decision',
                $role === Role::Mel => $task[2]->phase,
                default => $task[6]->state,
            });
            foreach ($queueOptions as $key => $label) {
                $queueCounts[$key] = $groups->get($key)?->count() ?? 0;
            }
            $requestedFilter = $request->query('antrean');
            if (is_string($requestedFilter) && isset($queueOptions[$requestedFilter])) {
                $queueFilter = $requestedFilter;
                $tasks = $groups->get($queueFilter, collect());
            }
            $queueOptions = ['all' => 'Semua'] + $queueOptions;
        }

        $page = max(1, $request->integer('halaman', 1));
        $queue = new LengthAwarePaginator(
            $tasks->forPage($page, 6)->values(), $tasks->count(), 6, $page,
            ['path' => $request->url(), 'pageName' => 'halaman'],
        );
        $queue->withQueryString()->fragment('tindak-lanjut');
        if ($role === Role::Mel) {
            $documents = $queue->getCollection()->pluck(6)->filter();
            (new Collection($documents->all()))->loadMissing('latestVersion.attachments');
        }
        $finance = collect($finance)->sortBy(fn ($row) => ($row[3]->deadline ?? $row[1]->deadline)?->timestamp ?? PHP_INT_MAX);
        $financePage = max(1, $request->integer('halaman_keuangan', 1));
        $financeQueue = new LengthAwarePaginator(
            $finance->forPage($financePage, 8)->values(), $finance->count(), 8, $financePage,
            ['path' => $request->url(), 'pageName' => 'halaman_keuangan'],
        );
        $financeQueue->withQueryString()->fragment('tindak-lanjut');

        $visualization = in_array($role, [Role::Director, Role::Program, Role::Mel, Role::Lead], true)
            ? $progress->summarize($programs) + ['selected' => $selectedProgram, 'programs' => $programs]
            : null;
        $reportPeriod = $role === Role::Director ? $this->reportingPeriod($request) : null;
        $executive = $role === Role::Director
            ? $reporting->summarize($programs, $user, $selectedProgram, $reportPeriod)
            : null;
        $urgencyInput = $request->query('urgensi');
        $urgency = is_string($urgencyInput) ? Urgency::tryFrom($urgencyInput) : null;
        $followUps = collect($followUps)->when($urgency, fn ($items) => $items->filter(fn ($item) => $item[3] === $urgency));
        $followUpPage = max(1, $request->integer('halaman_rtl', 1));
        $followUps = new LengthAwarePaginator(
            $followUps->forPage($followUpPage, 6)->values(), $followUps->count(), 6, $followUpPage,
            ['path' => $request->url(), 'pageName' => 'halaman_rtl'],
        );
        $followUps->withQueryString()->fragment('urgensi-rtl');
        $agenda = null;
        if ($role === Role::Program || $role->isAssignedTeam()) {
            $monthInput = $request->query('bulan');
            $month = is_string($monthInput) && preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $monthInput)
                ? Carbon::createFromFormat('!Y-m', $monthInput) : now()->startOfMonth();
            $scheduled = $this->scheduledDays($activities->sortBy('scheduled_on'), $month);
            $today = now()->toDateString();
            $selectedDate = $month->isCurrentMonth()
                ? ($scheduled->keys()->first(fn ($day) => $day >= $today) ?? $today)
                : ($scheduled->keys()->first() ?? $month->toDateString());
            $unscheduled = $activities->whereNull('scheduled_on')->take(3);
            $nextActivity = $activities->filter(fn ($activity) => $activity->scheduled_on && $activity->scheduled_on->toDateString() >= $today)
                ->sortBy('scheduled_on')->first();
            $agenda = compact('month', 'scheduled', 'selectedDate', 'today', 'unscheduled', 'nextActivity');
        }

        return view('dashboard', compact(
            'role', 'programs', 'programOptions', 'selectedProgram', 'counts', 'queue', 'visualization', 'queueOptions', 'queueCounts', 'queueFilter',
            'financeCounts', 'financeState', 'financeQueue', 'urgencyCounts', 'urgency', 'followUps', 'tracksUrgency', 'agenda',
            'executive', 'reportPeriod',
        ));
    }

    private function reportingPeriod(Request $request): ?Carbon
    {
        $month = $request->query('periode');

        return is_string($month) && preg_match('/^[1-9][0-9]{3}-(0[1-9]|1[0-2])$/D', $month)
            ? Carbon::createFromFormat('!Y-m', $month)
            : null;
    }

    private function scheduledDays(iterable $activities, Carbon $month): SupportCollection
    {
        $days = [];
        $monthEnd = $month->copy()->endOfMonth()->startOfDay();
        foreach ($activities as $activity) {
            if (! $activity->scheduled_on) {
                continue;
            }

            $start = $activity->scheduled_on->max($month);
            $end = ($activity->scheduled_until ?? $activity->scheduled_on)->min($monthEnd);
            for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
                $days[$day->toDateString()][] = $activity;
            }
        }

        return collect($days)->sortKeys()->map(fn (array $items) => collect($items));
    }

    private function selectedProgram(Request $request, Collection $programs): ?Program
    {
        $id = filter_var($request->query('program'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $program = $id ? $programs->firstWhere('id', $id) : null;
        abort_if($request->filled('program') && $program === null, 404);

        return $program;
    }

    public function programs(Request $request)
    {
        $search = trim($request->string('q')->limit(100)->toString());
        $user = $request->user();
        $donors = Donor::visibleTo($user)->orderBy('name')->orderBy('id')->get();
        $donorId = filter_var($request->query('donor'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $selectedDonor = $donorId ? $donors->find($donorId) : null;
        abort_if($request->filled('donor') && $selectedDonor === null, 404);
        $programs = Program::visibleTo($user)
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%$search%"))
            ->when($selectedDonor, fn ($programs) => $programs->fundedBy($selectedDonor))
            ->with('donor', 'fundings.donor')
            ->withCount(['activities' => fn ($activities) => $activities->visibleTo($user)])
            ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('programs', compact('programs', 'search', 'donors', 'selectedDonor'));
    }

    public function activities(Request $request)
    {
        $search = trim($request->string('q')->limit(100)->toString());
        $user = $request->user();
        $programs = Program::visibleTo($user)->orderBy('name')->orderBy('id')->get(['id', 'name']);
        $selectedProgram = $this->selectedProgram($request, $programs);
        $status = $request->query('status');
        $status = is_string($status) && isset(Activity::STATUSES[$status]) ? $status : null;
        $phase = $request->query('dokumen');
        $pendingPhase = in_array($phase, ['before', 'after'], true) ? $phase : null;
        $reportPeriod = $this->reportingPeriod($request);
        $activities = Activity::visibleTo($user)
            ->when($selectedProgram, fn ($query) => $query->whereBelongsTo($selectedProgram))
            ->when($status, fn ($query) => $query->withStatus($status))
            ->when($reportPeriod, fn ($query) => $query->whereBetween('scheduled_on', [
                $reportPeriod->toDateString(), $reportPeriod->copy()->endOfMonth()->toDateString(),
            ]))
            ->when($pendingPhase, fn ($query) => $query->whereHas('stages', fn ($stage) => $stage
                ->where('phase', $pendingPhase)
                ->whereHas('documents', fn ($document) => $document->where('state', '!=', 'approved'))))
            ->when($search !== '', fn ($query) => $query->where(fn ($match) => $match->where('name', 'like', "%$search%")->orWhere('code', 'like', "%$search%")))
            ->with('program', 'stages.documents')->orderBy('scheduled_on')->orderBy('id')
            ->paginate(15)->withQueryString();

        return view('activities', compact('activities', 'search', 'programs', 'selectedProgram', 'status', 'pendingPhase', 'reportPeriod'));
    }

    public function program(Request $request, Program $program)
    {
        Gate::authorize('view', $program);
        $program->load([
            'activities' => fn ($activities) => $activities->visibleTo($request->user())->with('stages.documents'),
            'heads',
            'donor',
            'fundings.donor',
            'locations',
            'pics.user',
        ]);
        $activities = $program->activities;

        return view('program', compact('program', 'activities'));
    }

    public function activity(Request $request, Activity $activity)
    {
        Gate::authorize('view', $activity);
        $activity->load('program.donor', 'program.heads', 'stages.decisions', 'stages.documents.versions.review', 'stages.documents.versions.attachments');
        $fieldTeam = $activity->activeFieldTeam()->orderBy('users.name')->orderBy('users.id')->get();
        $status = $activity->status();
        $phase = $request->query('tahap', $activity->ended_at ? 'after' : 'before') === 'after' ? 'after' : 'before';
        $stage = $activity->stage($phase);
        $stage->setRelation('activity', $activity);
        if ($request->user()->can('workOn', $activity)) {
            $stage->documents->load(['drafts' => fn ($drafts) => $drafts->where('user_id', $request->user()->id)]);
        }
        foreach ($stage->documents as $document) {
            $document->setRelation('stage', $stage);
        }
        $uploadLimit = SystemSetting::uploadLimit();

        return view('activity', compact('activity', 'stage', 'status', 'uploadLimit', 'fieldTeam'));
    }
}
