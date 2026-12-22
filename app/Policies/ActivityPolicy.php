<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ActivityPolicy
{
    public function view(User $user, Activity $activity): Response
    {
        return Activity::visibleTo($user)->whereKey($activity->id)->exists()
            ? Response::allow() : Response::denyAsNotFound();
    }

    public function plan(User $user, Activity $activity): bool
    {
        return $user->role === Role::Lead && $this->view($user, $activity)->allowed();
    }

    public function proposeSchedule(User $user, Activity $activity): bool
    {
        return $user->role === Role::Field && $activity->activeFieldTeam()->whereKey($user->id)->exists();
    }
}
