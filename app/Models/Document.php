<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    protected $fillable = ['name', 'kind', 'state', 'deadline', 'revision_note', 'submission_type'];

    protected $attributes = ['state' => 'missing'];

    protected $casts = ['deadline' => 'date'];

    public const PHOTOS = 'photos';

    public const FOLLOW_UP = 'follow_up';

    public const ITINERARY = 'itinerary';

    public const RESULTS = 'results';

    public const FIELD_NOTES = 'field_notes';

    public const REALIZATION = 'realization';

    public const MAX_PHOTOS = 3;

    public const STATUSES = [
        'missing' => 'Belum Diunggah',
        'pending' => 'Menunggu Pemeriksaan',
        'revision' => 'Perlu Revisi',
        'approved' => 'Disetujui',
    ];

    public function stage()
    {
        return $this->belongsTo(Stage::class);
    }

    public function versions()
    {
        return $this->hasMany(DocumentVersion::class)->orderByDesc('number');
    }

    public function latestVersion()
    {
        return $this->hasOne(DocumentVersion::class)->latestOfMany('number');
    }

    public function drafts()
    {
        return $this->hasMany(DocumentDraft::class);
    }

    public function reviewer(): Role
    {
        return $this->kind === 'finance' ? Role::Finance : Role::Program;
    }

    public function reviewerLabel(): string
    {
        return $this->reviewer() === Role::Finance ? Role::Finance->label() : 'Manager Program atau Manager MEL';
    }
}
