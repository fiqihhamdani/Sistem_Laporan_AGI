<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Program;
use App\Models\SystemSetting;
use App\Services\MonitoringProgress;
use App\Services\Workflow;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;

class MonitoringController extends Controller
{
    public function dashboard(Request $request, MonitoringProgress $progress)
    {
        $user = $request->user();
        $programs = Program::visibleTo($user)->with('activities.stages.documents')->orderBy('code')->get();
        $counts = array_fill_keys(array_keys(Activity::STATUSES), 0);
        $tasks = [];
        foreach ($programs as $program) {
            $programCounts = array_fill_keys(array_keys(Activity::STATUSES), 0);
            foreach ($program->activities as $activity) {
                $status = $activity->status();
                $counts[$status]++;
                $programCounts[$status]++;
                foreach ($activity->stages as $stage) {
                    $stage->setRelation('activity', $activity);
                    if (! $stage->isActive() || $stage->state === 'approved') {
                        continue;
                    }

                    $monitorAll = $user->role === Role::Director;
                    if (Workflow::canDecide($user, $stage) || ($monitorAll && $stage->readyForFinal())) {
                        $tasks[] = [$program, $activity, $stage, 'Persetujuan akhir tahap', $stage->statusLabel(), $activity->deadline, null];
                    }
                    if ($stage->documents->isEmpty() && ! $stage->no_documents && ($monitorAll || $user->role === Role::Program)) {
                        $tasks[] = [$program, $activity, $stage, 'Tetapkan dokumen wajib', 'Manager Program', $activity->deadline, null];
                    }
                    if ($stage->documents->isEmpty() && $stage->state === 'returned' && ($monitorAll || $user->role->isAssignedTeam())) {
                        $tasks[] = [$program, $activity, $stage, 'Tahap perlu perbaikan', 'Tim program', $activity->deadline, null];
                    }
                    foreach ($stage->documents as $doc) {
                        $assignedWork = $user->role->isAssignedTeam() && in_array($doc->state, ['missing', 'revision'], true);
                        $reviewWork = $user->role === $doc->reviewer() && $doc->state === 'pending';
                        if ($assignedWork || $reviewWork || ($monitorAll && $doc->state !== 'approved')) {
                            $owner = $doc->state === 'pending' ? $doc->reviewer()->label() : 'Tim program';
                            $tasks[] = [$program, $activity, $stage, $doc->name, $owner, $doc->deadline ?? $activity->deadline, $doc];
                        }
                    }
                }
            }
            $program->statusCounts = $programCounts;
        }
        usort($tasks, fn (array $a, array $b) => ($a[5]?->timestamp ?? PHP_INT_MAX) <=> ($b[5]?->timestamp ?? PHP_INT_MAX));
        $tasks = collect($tasks);
        $page = max(1, $request->integer('halaman', 1));
        $queue = new LengthAwarePaginator(
            $tasks->forPage($page, 6)->values(), $tasks->count(), 6, $page,
            ['path' => $request->url(), 'pageName' => 'halaman'],
        );
        $queue->fragment('tindak-lanjut');

        $visualization = null;
        if (in_array($user->role, [Role::Director, Role::Program, Role::Mel, Role::Lead], true)) {
            $programId = filter_var($request->query('program'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $selectedProgram = $programId ? $programs->firstWhere('id', $programId) : null;
            abort_if($request->filled('program') && $selectedProgram === null, 404);

            $displayPrograms = $selectedProgram === null ? $programs : $programs->where('id', $selectedProgram->id);
            $visualization = $progress->summarize($displayPrograms) + [
                'selected' => $selectedProgram,
                'programs' => $displayPrograms,
            ];
            if ($selectedProgram) {
                $queue->appends(['program' => $selectedProgram->id]);
            }
        }

        return view('dashboard', compact('programs', 'counts', 'queue', 'visualization'));
    }

    public function programs(Request $request)
    {
        $search = trim($request->string('q')->limit(100)->toString());
        $programs = Program::visibleTo($request->user())
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('name', 'like', "%$search%")->orWhere('code', 'like', "%$search%")))
            ->withCount('activities')->orderBy('code')->paginate(15)->withQueryString();

        return view('programs', compact('programs', 'search'));
    }

    public function activities(Request $request)
    {
        $search = trim($request->string('q')->limit(100)->toString());
        $query = Activity::whereIn('program_id', Program::visibleTo($request->user())->select('id'))
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%$search%"))
            ->with('program', 'stages.documents')->orderBy('scheduled_on')->orderBy('id');
        $activities = $query->paginate(15)->withQueryString();

        return view('activities', compact('activities', 'search'));
    }

    public function program(Program $program)
    {
        Gate::authorize('view', $program);
        $program->load('activities.stages.documents', 'users');
        $activities = $program->activities;

        return view('program', compact('program', 'activities'));
    }

    public function activity(Request $request, Activity $activity)
    {
        Gate::authorize('view', $activity->program);
        $activity->load('program.users', 'stages.decisions', 'stages.documents.versions.review', 'stages.documents.versions.attachments');
        $status = $activity->status();
        $phase = $request->query('tahap', $activity->ended_at ? 'after' : 'before') === 'after' ? 'after' : 'before';
        $stage = $activity->stage($phase);
        $stage->setRelation('activity', $activity);
        foreach ($stage->documents as $document) {
            $document->setRelation('stage', $stage);
        }
        $uploadLimit = SystemSetting::uploadLimit();

        return view('activity', compact('activity', 'stage', 'status', 'uploadLimit'));
    }
}
