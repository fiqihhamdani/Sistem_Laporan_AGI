<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Donor extends Model
{
    protected $fillable = ['name'];

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return $user->can('create', Program::class)
            ? $query
            : $query->whereHas('programs', fn (Builder $programs) => $programs->visibleTo($user));
    }
}
