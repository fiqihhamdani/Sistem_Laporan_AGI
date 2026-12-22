<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\User;

class ActivityPolicy
{
    public function plan(User $user, Activity $activity): bool
    {
        return $user->role === Role::Lead && $user->active
            && $activity->program->users()->whereKey($user->id)->exists();
    }

    public function proposeSchedule(User $user, Activity $activity): bool
    {
        return $user->role === Role::Field && $activity->activeFieldTeam()->whereKey($user->id)->exists();
    }
}
