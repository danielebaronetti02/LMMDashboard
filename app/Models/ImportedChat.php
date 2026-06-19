<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportedChat extends Model
{
    protected $fillable = [
        'uploaded_database_id',
        'imported_student_id',
        'external_chat_id',
        'title',
        'model_name',
        'started_at',
        'ended_at',
        'total_seconds',
        'total_student_interactions',
        'question_messages_count',
        'non_question_messages_count',
        'total_student_tokens',
        'total_tokens',
        'evaluation_status',
    ];

    protected $casts = [
        'started_at' => 'datetime',
        'ended_at' => 'datetime',
    ];

    public function student()
    {
        return $this->belongsTo(ImportedStudent::class, 'imported_student_id');
    }

    public function messages()
    {
        return $this->hasMany(ImportedMessage::class, 'imported_chat_id');
    }

    public function exportedInteractions()
    {
        return $this->hasMany(ExportedInteraction::class, 'imported_chat_id');
    }

    public function evaluations()
    {
        return $this->hasMany(\App\Models\ChatEvaluation::class, 'imported_chat_id', 'id');
    }
    /**
     * Accessor per ottenere il tempo formattato (es. 2m 15s)
     */
    public function getFormattedTimeAttribute(): string
    {
        $minutes = floor($this->total_seconds / 60);
        $seconds = $this->total_seconds % 60;

        return "{$minutes}m {$seconds}s";
    }

    /**
     * Calcola lo stato della valutazione per un determinato utente
     */
    public function evaluationStatusFor(int $userId): string
    {
        $myEval = $this->evaluations->where('evaluated_by', $userId)->first();

        if (!$myEval) {
            return 'non_valutata';
        }

        $isComplete = filled($myEval->soft_skills_score)
            && filled($myEval->hard_skills_score)
            && filled($myEval->prompt_score)
            && filled($myEval->teacher_feedback);

        return $isComplete ? 'valutata' : 'bozza';
    }
}
