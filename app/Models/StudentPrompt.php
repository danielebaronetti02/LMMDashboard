<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentPrompt extends Model
{
    protected $fillable = [
        'imported_student_id',
        'uploaded_database_id',
        'source_type',
        'original_filename',
        'prompt_text',
        'created_by',
    ];

    public function student()
    {
        return $this->belongsTo(ImportedStudent::class, 'imported_student_id');
    }

    public function uploadedDatabase()
    {
        return $this->belongsTo(UploadedDatabase::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
