<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramPic extends Model
{
    public const ROLES = ['koord' => 'Koord', 'po' => 'PO', 'finc' => 'FINC', 'mel' => 'MEL'];

    protected $fillable = ['user_id', 'role', 'note'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
