<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentVersion extends Model
{
    protected $fillable = ['number', 'path', 'filename', 'submitted_by', 'submitter_name'];

    public function document()
    {
        return $this->belongsTo(Document::class);
    }

    public function review()
    {
        return $this->hasOne(DocumentReview::class);
    }
}
