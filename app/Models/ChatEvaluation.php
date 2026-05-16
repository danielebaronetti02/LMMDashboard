<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatEvaluation extends Model
{
    protected $fillable = [
        'imported_chat_id',
        'imported_student_id',
        'evaluated_by',
        'soft_skills_score',
        'hard_skills_score',
        'prompt_score',
        'teacher_feedback',
    ];

    public function chat()
    {
        return $this->belongsTo(ImportedChat::class, 'imported_chat_id');
    }

    public function student()
    {
        return $this->belongsTo(ImportedStudent::class, 'imported_student_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    public function isComplete(): bool
    {
        return filled($this->soft_skills_score)
            && filled($this->hard_skills_score)
            && filled($this->prompt_score)
            && filled($this->teacher_feedback);
    }
}
