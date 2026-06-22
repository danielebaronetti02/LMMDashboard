<?php

namespace App\Livewire;

use App\Models\ChatEvaluation;
use App\Models\ImportedStudent;
use App\Models\Sperimentazione;
use App\Models\StudentEvaluation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class StudentDossierViewer extends Component
{
    public int $studentId;
    public int $sperimentazioneId;
    public bool $isOwner = false;
    public bool $showPromptBox = true;

    public function mount(int $studentId): void
    {
        $this->studentId = $studentId;

        $student = ImportedStudent::with('uploadedDatabase')->findOrFail($this->studentId);
        abort_unless($student->uploadedDatabase, 404);
        $this->sperimentazioneId = $student->uploadedDatabase->sperimentazione_id;

        $this->authorizeAccess();

        $eval = StudentEvaluation::where('imported_student_id', $this->studentId)
            ->where('evaluated_by', Auth::id())
            ->first();

        if ($eval && $eval->prompt_score !== null) {
            $this->showPromptBox = false;
        }
    }

    private function authorizeAccess(): void
    {
        $sperimentazione = Sperimentazione::findOrFail($this->sperimentazioneId);
        $this->isOwner = $sperimentazione->user_id === Auth::id();
        $isShared = $sperimentazione->sharedWith()->where('users.id', Auth::id())->exists();

        abort_unless($this->isOwner || $isShared, 403);
    }

    public function with(): array
    {
        $student = ImportedStudent::with('chats')->findOrFail($this->studentId);

        $myGlobal = StudentEvaluation::firstOrCreate([
            'imported_student_id' => $this->studentId,
            'evaluated_by'        => Auth::id(),
        ]);

        $evaluatedChatsCount = ChatEvaluation::where('imported_student_id', $this->studentId)
            ->where('evaluated_by', Auth::id())
            ->whereNotNull('soft_skills_score')
            ->count();

        $colleaguesCards = collect();
        if ($this->isOwner) {
            $sperim = Sperimentazione::find($this->sperimentazioneId);
            if ($sperim) {
                $invitedTeachers = $sperim->sharedWith()->where('users.id', '!=', Auth::id())->get();

                foreach ($invitedTeachers as $teacher) {
                    $cEval = StudentEvaluation::where('imported_student_id', $this->studentId)
                        ->where('evaluated_by', $teacher->id)
                        ->first();

                    $colleaguesCards->push([
                        'teacher_name'    => $teacher->name,
                        'has_started'     => $cEval !== null,
                        'prompt_score'    => ($cEval && $cEval->prompt_score !== null) ? $cEval->prompt_score : '-',
                        'prompt_feedback' => ($cEval && $cEval->prompt_feedback) ? $cEval->prompt_feedback : null,
                        'soft_avg'        => ($cEval && $cEval->soft_skills_avg !== null) ? $cEval->soft_skills_avg : '-',
                        'hard_avg'        => ($cEval && $cEval->hard_skills_avg !== null) ? $cEval->hard_skills_avg : '-',
                        'feedback'        => ($cEval && $cEval->global_combined_feedback) ? $cEval->global_combined_feedback : null,
                    ]);
                }
            }
        }

        return [
            'student'             => $student,
            'myGlobal'            => $myGlobal,
            'evaluatedChatsCount' => $evaluatedChatsCount,
            'totalChatsCount'     => $student->chats->count(),
            'colleaguesCards'     => $colleaguesCards,
        ];
    }
}
