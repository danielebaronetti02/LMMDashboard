<?php

namespace App\Livewire;

use App\Models\ChatEvaluation;
use App\Models\ImportedStudent;
use App\Models\Sperimentazione;
use App\Models\StudentEvaluation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class StudentGlobalEvaluator extends Component
{
    public int $studentId;
    public int $sperimentazioneId; // <--- AGGIUNTA PER IL TASTO TORNA INDIETRO

    public $promptScoreInput = null;
    public bool $showPromptBox = true;
    public bool $isOwner = false;

    public function mount(int $studentId): void
    {
        $this->studentId = $studentId;

        // Recuperiamo subito lo studente con la sperimentazione per la rotta di ritorno
        $student = ImportedStudent::with('uploadedDatabase')->findOrFail($this->studentId);
        abort_unless($student->uploadedDatabase, 404);
        $this->sperimentazioneId = $student->uploadedDatabase->sperimentazione_id;

        $this->authorizeAccess();

        $eval = StudentEvaluation::where('imported_student_id', $this->studentId)
            ->where('evaluated_by', Auth::id())
            ->first();

        if ($eval) {
            $this->promptScoreInput = $eval->prompt_score;
            $this->showPromptBox    = ($eval->prompt_score === null);
        }
    }

    // CONFERMA VOTO PROMPT
    public function confirmPromptScore(): void
    {
        $this->authorizeAccess();

        $checkStudent = ImportedStudent::find($this->studentId);
        if (!$checkStudent || empty($checkStudent->prompt)) {
            session()->flash('error', 'Devi prima caricare e salvare il testo del Prompt di Sistema nel riquadro superiore!');
            return;
        }

        $this->validate(
            ['promptScoreInput' => ['required', 'numeric', 'min:0', 'max:30']],
            ['promptScoreInput.required' => 'Inserisci un voto da 0 a 30.']
        );

        $voto = (int) $this->promptScoreInput;

        StudentEvaluation::updateOrCreate(
            [
                'imported_student_id' => $this->studentId,
                'evaluated_by'        => Auth::id(),
            ],
            ['prompt_score' => $voto]
        );

        $this->showPromptBox = false;
        session()->flash('success_prompt', "Voto del Prompt ($voto/30) sigillato e acquisito in via definitiva!");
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
                        'teacher_name' => $teacher->name,
                        'has_started'  => $cEval !== null,
                        'prompt_score' => ($cEval && $cEval->prompt_score !== null) ? $cEval->prompt_score : '-',
                        'soft_avg'     => ($cEval && $cEval->soft_skills_avg !== null) ? $cEval->soft_skills_avg : '-',
                        'hard_avg'     => ($cEval && $cEval->hard_skills_avg !== null) ? $cEval->hard_skills_avg : '-',
                        'feedback'     => ($cEval && $cEval->global_combined_feedback) ? $cEval->global_combined_feedback : null,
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
