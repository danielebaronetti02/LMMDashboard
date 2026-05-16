<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UploadedDatabase extends Model
{
    protected $fillable = [
        'user_id',
        'original_name',
        'stored_path',
        'is_active',
    ];
}
