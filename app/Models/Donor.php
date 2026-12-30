<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Donor extends Model
{
    protected $fillable = ['name'];

    public function programs(): HasMany
    {
        return $this->hasMany(Program::class);
    }

    public function additionalPrograms(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'program_fundings')->whereColumn('programs.donor_id', '!=', 'program_fundings.donor_id');
    }

    public function fundings(): HasMany
    {
        return $this->hasMany(ProgramFunding::class);
    }

    public function isUsed(): bool
    {
        return $this->programs()->exists() || $this->fundings()->exists();
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        $visible = fn (Builder $programs) => $programs->visibleTo($user);

        return $user->can('create', Program::class)
            ? $query
            : $query->where(fn (Builder $donors) => $donors
                ->whereHas('programs', $visible)->orWhereHas('additionalPrograms', $visible));
    }
}
