<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportedStudent extends Model
{
    protected $fillable = [
        'uploaded_database_id',
        'external_user_id',
        'anonymous_id',
        'name',
        'email',
    ];

    public function uploadedDatabase()
    {
        return $this->belongsTo(UploadedDatabase::class);
    }

    public function chats()
    {
        return $this->hasMany(ImportedChat::class, 'imported_student_id');
    }

    public function prompt()
    {
        return $this->hasOne(StudentPrompt::class, 'imported_student_id');
    }
}
