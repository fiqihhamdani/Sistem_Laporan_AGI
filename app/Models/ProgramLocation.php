<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgramLocation extends Model
{
    protected $fillable = ['regency', 'district', 'village', 'details'];
}
