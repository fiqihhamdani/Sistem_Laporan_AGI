<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Program;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ProgramPolicy
{
    public function view(User $user, Program $program): Response
    {
        return Program::visibleTo($user)->whereKey($program->id)->exists()
            ? Response::allow() : Response::denyAsNotFound();
    }

    public function manage(User $user): bool
    {
        return $user->role === Role::Program;
    }

    public function create(User $user): bool
    {
        return $this->manage($user) || $user->role === Role::Mel;
    }

    public function assign(User $user): bool
    {
        return in_array($user->role, [Role::Program, Role::Mel], true);
    }
}
