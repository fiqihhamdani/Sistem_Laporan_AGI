<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgramFunding extends Model
{
    protected $fillable = ['donor_id', 'starts_on', 'ends_on'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date'];

    public function donor(): BelongsTo
    {
        return $this->belongsTo(Donor::class);
    }
}
