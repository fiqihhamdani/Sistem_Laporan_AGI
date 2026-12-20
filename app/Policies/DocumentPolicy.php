<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Document;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DocumentPolicy
{
    public function view(User $user, Document $document): Response
    {
        return $user->can('view', $document->stage->activity->program)
            ? Response::allow() : Response::denyAsNotFound();
    }

    public function submit(User $user, Document $document): Response
    {
        return $this->view($user, $document)->denied()
            ? Response::denyAsNotFound()
            : ($user->role->isAssignedTeam() ? Response::allow() : Response::deny());
    }

    public function review(User $user, Document $document): bool
    {
        return $user->role === $document->reviewer();
    }

    public function approve(User $user, Document $document): bool
    {
        return $this->review($user, $document)
            || ($user->role === Role::Mel && $document->reviewer() === Role::Program);
    }
}
