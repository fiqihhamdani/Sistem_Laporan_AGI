<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $fillable = ['name', 'email', 'password', 'role', 'active'];

    protected $attributes = ['role' => 'field', 'active' => true];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['password' => 'hashed', 'role' => Role::class, 'active' => 'boolean'];
    }

    public function programs()
    {
        return $this->belongsToMany(Program::class);
    }

    public function activityAssignments()
    {
        return $this->belongsToMany(Activity::class);
    }

    public function scopeActiveWithRole(Builder $query, Role $role): Builder
    {
        return $query->where('users.active', true)->where('users.role', $role->value);
    }

    public function scopeEligibleCoordinators(Builder $query): Builder
    {
        return $query->where('users.active', true)->whereIn('users.role', Role::COORDINATOR_ROLES);
    }
}
