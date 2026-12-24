<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Program;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ExecutiveReporting
{
    public function summarize(Collection $programs, User $user, ?Program $selected, ?Carbon $period): array
    {
        $reportCount = 0;
        $revisionCount = 0;
        $comparison = [];
        $activityEvents = collect();

        foreach ($programs as $program) {
            $statuses = array_fill_keys(array_keys(Activity::STATUSES), 0);
            foreach ($program->activities as $activity) {
                if ($activity->ended_at && $activity->stage('after')->documents->contains(fn ($document) => $document->state !== 'missing')) {
                    $reportCount++;
                }
                foreach ($activity->stages as $stage) {
                    if ($stage->isActive()) {
                        $revisionCount += $stage->documents->where('state', 'revision')->count();
                    }
                }
                if (! $period || $activity->scheduled_on?->isSameMonth($period)) {
                    $statuses[$activity->status()]++;
                }
                foreach ([
                    [$activity->started_at, 'Kegiatan dimulai', 'before'],
                    [$activity->ended_at, 'Pelaksanaan berakhir', 'after'],
                ] as [$date, $label, $phase]) {
                    if ($date) {
                        $activityEvents->push([
                            'date' => $date, 'activity' => $activity->name, 'subject' => null, 'actor' => null,
                            'label' => $label, 'icon' => 'calendar',
                            'url' => route('activity', ['activity' => $activity, 'tahap' => $phase]).'#tindakan-kegiatan',
                        ]);
                    }
                }
            }
            $comparison[] = ['program' => $program, 'statuses' => $statuses, 'total' => array_sum($statuses)];
        }

        return [
            'reportCount' => $reportCount,
            'revisionCount' => $revisionCount,
            'comparison' => $comparison,
            'recent' => $this->reportingEvents($user, $selected)->concat($activityEvents)
                ->sortByDesc('date')->take(5)->values(),
        ];
    }

    private function reportingEvents(User $user, ?Program $program): Collection
    {
        $visible = Activity::visibleTo($user)
            ->when($program, fn ($query) => $query->whereBelongsTo($program))
            ->select('activities.id');

        $versions = DB::table('document_versions as version')
            ->join('documents as document', 'version.document_id', '=', 'document.id')
            ->join('stages as stage', 'document.stage_id', '=', 'stage.id')
            ->join('activities as activity', 'stage.activity_id', '=', 'activity.id')
            ->whereIn('activity.id', clone $visible);

        $submissions = (clone $versions)
            ->whereNotNull('version.created_at')
            ->select('version.created_at', 'activity.id as activity_id', 'activity.name as activity_name', 'stage.phase',
                'document.id as document_id', 'document.name as subject', 'version.submitter_name as actor')
            ->orderByDesc('version.created_at')->orderByDesc('version.id')->limit(5)->get()
            ->map(fn ($entry) => $this->event($entry, 'Dokumen diajukan', 'file'));

        $reviews = (clone $versions)
            ->join('document_reviews as review', 'review.document_version_id', '=', 'version.id')
            ->whereNotNull('review.created_at')
            ->select('review.created_at', 'activity.id as activity_id', 'activity.name as activity_name', 'stage.phase',
                'document.id as document_id', 'document.name as subject', 'review.actor_name as actor', 'review.decision')
            ->orderByDesc('review.created_at')->orderByDesc('review.id')->limit(5)->get()
            ->map(fn ($entry) => $this->event(
                $entry, $entry->decision === 'return' ? 'Revisi diminta' : 'Dokumen disetujui',
                $entry->decision === 'return' ? 'clock' : 'check',
            ));

        $decisions = DB::table('stage_decisions as decision')
            ->join('stages as stage', 'decision.stage_id', '=', 'stage.id')
            ->join('activities as activity', 'stage.activity_id', '=', 'activity.id')
            ->whereIn('activity.id', clone $visible)
            ->whereNotNull('decision.created_at')
            ->select('decision.created_at', 'activity.id as activity_id', 'activity.name as activity_name', 'stage.phase',
                'decision.actor_name as actor', 'decision.decision')
            ->orderByDesc('decision.created_at')->orderByDesc('decision.id')->limit(5)->get()
            ->map(function ($entry) {
                $entry->subject = $entry->phase === 'before' ? 'Sebelum Kegiatan' : 'Sesudah Kegiatan';
                $label = match ($entry->decision) {
                    'return' => 'Tahap dikembalikan',
                    'address' => 'Perbaikan tahap diajukan',
                    default => 'Persetujuan tahap dicatat',
                };

                return $this->event($entry, $label, $entry->decision === 'approve' ? 'check' : 'clock');
            });

        return $reviews->concat($decisions)->concat($submissions);
    }

    private function event(object $entry, string $label, string $icon): array
    {
        return [
            'date' => Carbon::parse($entry->created_at),
            'activity' => $entry->activity_name,
            'subject' => $entry->subject,
            'actor' => $entry->actor,
            'label' => $label,
            'icon' => $icon,
            'url' => route('activity', ['activity' => $entry->activity_id, 'tahap' => $entry->phase])
                .(isset($entry->document_id) ? '#dokumen-'.$entry->document_id : '#alur'),
        ];
    }
}
