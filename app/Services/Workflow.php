<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Document;
use App\Models\Program;
use App\Models\Stage;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class Workflow
{
    // Semua perubahan pada kegiatan mengambil kunci induk yang sama.
    public function change(Activity $activity, Closure $action): mixed
    {
        return DB::transaction(function () use ($activity, $action) {
            $program = Program::lockForUpdate()->findOrFail($activity->program_id);
            $locked = $program->activities()->lockForUpdate()->findOrFail($activity->id);
            $locked->setRelation('program', $program);
            Gate::authorize('view', $locked);

            return $action($locked);
        });
    }

    public static function require(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['workflow' => $message]);
        }
    }

    public static function actor(User $user): array
    {
        return ['user_id' => $user->id, 'actor_name' => $user->name, 'actor_role' => $user->role];
    }

    public static function isConfigurable(Stage $stage): bool
    {
        return $stage->state === 'open' && ! $stage->decisions()->exists();
    }

    public static function canDecide(User $user, Stage $stage): bool
    {
        return $stage->readyForFinal() && match ($user->role) {
            Role::Program, Role::Mel => in_array($stage->state, ['open', 'returned'], true),
            Role::Director => $stage->requires_director && $stage->state === 'director',
            default => false,
        };
    }

    public static function canSubmit(Document $doc): bool
    {
        return $doc->stage->isActive()
            && in_array($doc->stage->state, ['open', 'returned'], true)
            && in_array($doc->state, ['missing', 'revision'], true);
    }

    /** @return array<string, Document|null> */
    public static function pendingPjumPrerequisites(Document $document): array
    {
        $stage = $document->stage;
        if ($stage->phase !== 'before' || ! self::isPjum($document)) {
            return [];
        }

        $documents = $stage->documents->keyBy(fn (Document $entry) => mb_strtolower(trim($entry->name)));
        $prerequisites = [
            'Itinerary' => $stage->documents->firstWhere('submission_type', Document::ITINERARY) ?? $documents->get('itinerary'),
            'Undangan' => $documents->get('undangan'),
            'ToR' => $documents->get('tor'),
        ];

        return array_filter($prerequisites, fn (?Document $entry) => $entry?->state !== 'approved');
    }

    /** @return list<string> */
    public static function missingPjumPrerequisites(Stage $stage): array
    {
        if ($stage->phase !== 'before' || ! in_array($stage->state, ['open', 'returned'], true)) {
            return [];
        }

        $pjum = $stage->documents->first(fn (Document $entry) => self::isPjum($entry)
            && in_array($entry->state, ['missing', 'revision'], true));
        if ($pjum === null) {
            return [];
        }
        $pjum->setRelation('stage', $stage);

        return array_keys(array_filter(self::pendingPjumPrerequisites($pjum), fn (?Document $entry) => $entry === null));
    }

    private static function isPjum(Document $document): bool
    {
        return strcasecmp(trim($document->name), 'PJUM') === 0;
    }
}
