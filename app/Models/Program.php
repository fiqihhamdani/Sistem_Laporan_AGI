<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    protected $fillable = ['code', 'name', 'description', 'donor_id', 'starts_on', 'ends_on'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'matrix_revision' => 'integer'];

    public function durationDays(): ?int
    {
        return $this->starts_on && $this->ends_on
            ? (int) $this->starts_on->diffInDays($this->ends_on) + 1
            : null;
    }

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }

    public function fundings(): HasMany
    {
        return $this->hasMany(ProgramFunding::class)->orderBy('id');
    }

    public function locations(): HasMany
    {
        return $this->hasMany(ProgramLocation::class)->orderBy('id');
    }

    public function pics(): HasMany
    {
        return $this->hasMany(ProgramPic::class)->orderBy('id');
    }

    public function scopeFundedBy(Builder $query, Donor $donor): Builder
    {
        return $query->where(fn (Builder $projects) => $projects->whereBelongsTo($donor)
            ->orWhereHas('fundings', fn (Builder $fundings) => $fundings->whereBelongsTo($donor)));
    }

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
        return $this->users()->withPivot('coordination_note')->eligibleCoordinators();
    }

    public function isCoordinatedBy(User $user): bool
    {
        return $this->relationLoaded('heads')
            ? $this->heads->contains($user)
            : $this->heads()->whereKey($user->id)->exists();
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
