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
        return $user->active && in_array($user->role, Role::COORDINATOR_ROLES, true)
            && $activity->program->isCoordinatedBy($user);
    }

    public function workOn(User $user, Activity $activity): bool
    {
        return $user->role === Role::Field ? $this->view($user, $activity)->allowed() : $this->plan($user, $activity);
    }

    public function proposeSchedule(User $user, Activity $activity): bool
    {
        return $user->role === Role::Field && $activity->activeFieldTeam()->whereKey($user->id)->exists();
    }
}
