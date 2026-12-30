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
        return $user->can('view', $document->stage->activity)
            ? Response::allow() : Response::denyAsNotFound();
    }

    public function submit(User $user, Document $document): Response
    {
        return $this->view($user, $document)->denied()
            ? Response::denyAsNotFound()
            : ($user->can('workOn', $document->stage->activity) ? Response::allow() : Response::deny());
    }

    public function review(User $user, Document $document): bool
    {
        return $this->view($user, $document)->allowed()
            && ($user->role === $document->reviewer()
                || ($user->role === Role::Mel && $document->reviewer() === Role::Program))
            && ($document->relationLoaded('versions') ? $document->versions->first() : $document->latestVersion)?->submitted_by !== $user->id;
    }
}
