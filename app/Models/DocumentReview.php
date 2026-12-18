<?php

namespace App\Models;

use App\Enums\Role;
use Illuminate\Database\Eloquent\Model;

class DocumentReview extends Model
{
    protected $fillable = ['user_id', 'actor_name', 'actor_role', 'decision', 'note'];

    protected $casts = ['actor_role' => Role::class];
}
