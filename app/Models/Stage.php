<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stage extends Model
{
    protected $fillable = ['phase', 'state', 'no_documents', 'requires_director'];

    protected $attributes = ['state' => 'open', 'no_documents' => false, 'requires_director' => false];

    protected $casts = ['no_documents' => 'boolean', 'requires_director' => 'boolean'];

    public function activity()
    {
        return $this->belongsTo(Activity::class);
    }

    public function documents()
    {
        return $this->hasMany(Document::class)->orderBy('id');
    }

    public function decisions()
    {
        return $this->hasMany(StageDecision::class)->latest('id');
    }

    public function label(): string
    {
        return $this->phase === 'before' ? 'Sebelum Kegiatan' : 'Sesudah Kegiatan';
    }

    public function isActive(): bool
    {
        return $this->phase === 'before' || $this->activity->ended_at !== null;
    }

    public function approvedCount(): int
    {
        return $this->documents->where('state', 'approved')->count();
    }

    public function progress(): int
    {
        $total = $this->documents->count();

        return $total ? (int) round(100 * $this->approvedCount() / $total) : ($this->no_documents ? 100 : 0);
    }

    public function readyForFinal(): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        if ($this->documents->isEmpty()) {
            return $this->no_documents && $this->state !== 'returned';
        }

        return $this->approvedCount() === $this->documents->count();
    }

    public function statusLabel(): string
    {
        if (! $this->isActive()) {
            return 'Menunggu pelaksanaan selesai';
        }
        if ($this->state === 'approved') {
            return 'Persetujuan akhir selesai';
        }
        if ($this->state === 'mel') {
            return $this->requires_director ? 'Menunggu persetujuan Manager MEL' : 'Menunggu persetujuan akhir Manager MEL';
        }
        if ($this->state === 'director') {
            return 'Menunggu pengesahan Direktur Eksekutif';
        }
        if ($this->readyForFinal()) {
            return 'Menunggu persetujuan akhir Manager Program';
        }
        if ($this->state === 'returned') {
            return 'Tahap perlu perbaikan';
        }

        return $this->documents->isEmpty() ? 'Daftar dokumen belum ditetapkan' : 'Dokumen wajib belum disetujui';
    }
}
