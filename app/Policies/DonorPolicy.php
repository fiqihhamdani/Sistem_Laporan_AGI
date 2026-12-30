<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\User;

class DonorPolicy
{
    public function manage(User $user): bool
    {
        return $user->role === Role::Program;
    }
}
