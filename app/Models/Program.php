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

    public function heads()
    {
        return $this->users()->activeWithRole(Role::Lead);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            Role::Lead => $query->whereHas('heads', fn (Builder $heads) => $heads->whereKey($user->id)),
            Role::Field => $query->whereHas('activities', fn (Builder $activities) => $activities->visibleTo($user)),
            default => $query,
        };
    }
}
