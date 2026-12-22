<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Program extends Model
{
    protected $fillable = ['code', 'name', 'description'];

    public function activities()
    {
        return $this->hasMany(Activity::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }

    public function fieldStaff()
    {
        return $this->users()->where('users.role', Role::Field->value)->where('users.active', true);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->role->isAssignedTeam()) {
            return $query->whereHas('users', fn (Builder $users) => $users->whereKey($user->id));
        }

        return $query;
    }
}
