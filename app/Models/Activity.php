<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = [
        'code', 'name', 'location', 'village', 'regency', 'scheduled_on', 'scheduled_until', 'deadline', 'started_at', 'ended_at',
    ];

    protected $casts = [
        'scheduled_on' => 'date', 'scheduled_until' => 'date', 'deadline' => 'date',
        'started_at' => 'datetime', 'ended_at' => 'datetime',
    ];

    public const STATUSES = [
        'held' => 'Tertahan',
        'ready' => 'Siap Dilaksanakan',
        'running' => 'Sedang Berjalan',
        'reporting' => 'Pelaporan',
        'done' => 'Selesai',
    ];

    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    public function stages()
    {
        return $this->hasMany(Stage::class);
    }

    public function fieldTeam()
    {
        return $this->belongsToMany(User::class)->withPivot('proposed_on', 'proposed_until', 'legacy_access');
    }

    public function activeFieldTeam()
    {
        return $this->fieldTeam()->wherePivot('legacy_access', false)->activeWithRole(Role::Field);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        return match ($user->role) {
            Role::Lead => $query->whereHas('program', fn (Builder $program) => $program->visibleTo($user)),
            Role::Field => $query->whereHas('fieldTeam', fn (Builder $staff) => $staff
                ->activeWithRole(Role::Field)->whereKey($user->id)),
            default => $query,
        };
    }

    public function locationLabel(bool $compact = false): string
    {
        $area = implode(', ', array_filter([$this->village, $this->regency], filled(...)));

        return $compact && $area !== '' ? $area : implode(' · ', array_filter([$this->location, $area], filled(...)));
    }

    public function scheduleLabel(): string
    {
        if (! $this->scheduled_on) {
            return 'Belum dijadwalkan';
        }

        $start = $this->scheduled_on->translatedFormat('d M Y');

        return $this->scheduled_until && ! $this->scheduled_until->isSameDay($this->scheduled_on)
            ? $start.' – '.$this->scheduled_until->translatedFormat('d M Y')
            : $start;
    }

    public function stage(string $phase): Stage
    {
        return $this->stages->firstWhere('phase', $phase);
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        $approved = fn ($stage, string $phase) => $stage->where('phase', $phase)->where('state', 'approved');
        if ($status === 'done') {
            return $query->whereHas('stages', fn ($stage) => $approved($stage, 'after'));
        }
        $query->whereDoesntHave('stages', fn ($stage) => $approved($stage, 'after'));
        if ($status === 'reporting') {
            return $query->whereNotNull('ended_at');
        }
        $query->whereNull('ended_at');
        if ($status === 'running') {
            return $query->whereNotNull('started_at');
        }
        $query->whereNull('started_at');

        return $status === 'ready'
            ? $query->whereHas('stages', fn ($stage) => $approved($stage, 'before'))
            : $query->whereDoesntHave('stages', fn ($stage) => $approved($stage, 'before'));
    }

    public function status(): string
    {
        if ($this->stage('after')->state === 'approved') {
            return 'done';
        }
        if ($this->ended_at) {
            return 'reporting';
        }
        if ($this->started_at) {
            return 'running';
        }

        return $this->stage('before')->state === 'approved' ? 'ready' : 'held';
    }
}
