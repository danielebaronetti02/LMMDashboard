<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StudentEvaluation extends Model
{
    protected $fillable = [
        'imported_student_id',
        'evaluated_by',
        'prompt_score',
        'prompt_feedback',
        'is_final',
    ];

    protected $casts = [
        'is_final' => 'boolean',
    ];

    public function student()
    {
        return $this->belongsTo(ImportedStudent::class, 'imported_student_id');
    }

    public function teacher()
    {
        return $this->belongsTo(User::class, 'evaluated_by');
    }

    // ================= I SUPERPOTERI (Calcoli dinamici in tempo reale) =================

    public function getSoftSkillsAvgAttribute(): ?float
    {
        $avg = ChatEvaluation::where('imported_student_id', $this->imported_student_id)
            ->where('evaluated_by', $this->evaluated_by)
            ->avg('soft_skills_score');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function getHardSkillsAvgAttribute(): ?float
    {
        $avg = ChatEvaluation::where('imported_student_id', $this->imported_student_id)
            ->where('evaluated_by', $this->evaluated_by)
            ->avg('hard_skills_score');

        return $avg !== null ? round((float) $avg, 1) : null;
    }

    public function getGlobalCombinedFeedbackAttribute(): string
    {
        $chatEvaluations = ChatEvaluation::with('chat')
            ->where('imported_student_id', $this->imported_student_id)
            ->where('evaluated_by', $this->evaluated_by)
            ->whereNotNull('teacher_feedback')
            ->get();

        $blocks = [];

        foreach ($chatEvaluations as $eval) {
            $chatTitle = $eval->chat->title ?? 'Chat';
            $blocks[] = "💬 **[{$chatTitle}]**:\n" . $eval->teacher_feedback;
        }

        return implode("\n\n---\n\n", $blocks);
    }
}
