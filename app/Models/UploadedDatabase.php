<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB; // AGGIUNGI QUESTA IN ALTO

class UploadedDatabase extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'original_name',
        'stored_path',
        'is_active',
        'sperimentazione_id',
    ];

    public function getStudentsCountAttribute()
    {
        return DB::table('imported_students')
            ->where('uploaded_database_id', $this->id)
            ->count();
    }
}
