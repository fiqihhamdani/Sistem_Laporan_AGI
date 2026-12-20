<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = ['code', 'name', 'location', 'scheduled_on', 'deadline', 'started_at', 'ended_at'];

    protected $casts = ['scheduled_on' => 'date', 'deadline' => 'date', 'started_at' => 'datetime', 'ended_at' => 'datetime'];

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
