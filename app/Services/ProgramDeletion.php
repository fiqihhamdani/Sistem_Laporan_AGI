<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Program;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\FilesystemException;

class ProgramDeletion
{
    public function __construct(private Workflow $workflow) {}

    public function deleteProgram(Program $program): bool
    {
        $paths = DB::transaction(function () use ($program) {
            $locked = Program::lockForUpdate()->findOrFail($program->id);
            $activities = $locked->activities()->orderBy('id')->lockForUpdate()->pluck('id');
            $paths = $this->deleteActivities($activities);
            $locked->delete();

            return $paths;
        }, 3);

        return $this->deleteUnusedFiles($paths);
    }

    public function deleteActivity(Activity $activity): bool
    {
        $paths = $this->workflow->change($activity, fn (Activity $locked) => $this->deleteActivities(collect([$locked->id])));

        return $this->deleteUnusedFiles($paths);
    }

    private function deleteActivities(Collection $activityIds): Collection
    {
        if ($activityIds->isEmpty()) {
            return collect();
        }

        $stages = DB::table('stages')->whereIntegerInRaw('activity_id', $activityIds);
        $documents = DB::table('documents')->whereIn('stage_id', (clone $stages)->select('id'));
        $versions = DB::table('document_versions')->whereIn('document_id', (clone $documents)->select('id'));
        $attachments = DB::table('document_version_attachments')->whereIn('document_version_id', (clone $versions)->select('id'));
        $paths = $versions->pluck('path')->merge($attachments->pluck('path'))->unique();

        DB::table('document_reviews')->whereIn('document_version_id', (clone $versions)->select('id'))->delete();
        $attachments->delete();
        $versions->delete();
        $documents->delete();
        DB::table('stage_decisions')->whereIn('stage_id', (clone $stages)->select('id'))->delete();
        $stages->delete();
        DB::table('activities')->whereIntegerInRaw('id', $activityIds)->delete();

        return $paths;
    }

    private function deleteUnusedFiles(Collection $paths): bool
    {
        $complete = true;

        // Delete files after the database commit, and retain files shared by surviving versions.
        foreach ($paths->chunk(500) as $chunk) {
            $referenced = DB::table('document_versions')->whereIn('path', $chunk)->pluck('path')
                ->merge(DB::table('document_version_attachments')->whereIn('path', $chunk)->pluck('path'));
            $unused = $chunk->diff($referenced)->values()->all();
            if ($unused === []) {
                continue;
            }

            try {
                if (Storage::disk('local')->delete($unused)) {
                    continue;
                }
            } catch (FilesystemException $exception) {
                report($exception);
            }

            $complete = false;
            Log::warning('Pembersihan berkas privat setelah penghapusan belum selesai.', ['paths' => $unused]);
        }

        return $complete;
    }
}
