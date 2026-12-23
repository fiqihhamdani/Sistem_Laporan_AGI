<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\Document;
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
            $locked = Activity::query()->lockForUpdate()->findOrFail($activity->id);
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
            Role::Program => in_array($stage->state, ['open', 'returned'], true),
            Role::Mel => $stage->state === 'mel',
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
}
