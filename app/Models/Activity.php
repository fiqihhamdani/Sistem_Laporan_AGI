<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    protected $fillable = ['name', 'location', 'scheduled_on', 'deadline', 'started_at', 'ended_at'];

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
