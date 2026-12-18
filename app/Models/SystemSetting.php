<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SystemSetting extends Model
{
    protected $fillable = ['id', 'upload_limit_mb'];

    public static function uploadLimit(): int
    {
        return (int) (self::find(1)?->upload_limit_mb ?? 10);
    }
}
