<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DocumentVersionAttachment extends Model
{
    protected $fillable = ['path', 'filename'];

    public function version()
    {
        return $this->belongsTo(DocumentVersion::class, 'document_version_id');
    }
}
