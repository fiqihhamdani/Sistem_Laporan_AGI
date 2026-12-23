<?php

namespace App\Models;

use App\Enums\Urgency;
use Illuminate\Database\Eloquent\Model;

class DocumentVersion extends Model
{
    protected $fillable = ['number', 'path', 'filename', 'submitted_by', 'submitter_name', 'urgency', 'urgency_note', 'form_data'];

    protected $casts = ['urgency' => Urgency::class, 'form_data' => 'array'];

    public function attachments()
    {
        return $this->hasMany(DocumentVersionAttachment::class)->orderBy('id');
    }

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function review()
    {
        return $this->hasOne(DocumentReview::class);
    }
}
