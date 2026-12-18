<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;

class StageDecision extends Model
{
    protected $fillable = ['user_id', 'actor_name', 'actor_role', 'decision', 'note', 'document_names'];

    protected $casts = ['actor_role' => Role::class, 'document_names' => 'array'];
}
