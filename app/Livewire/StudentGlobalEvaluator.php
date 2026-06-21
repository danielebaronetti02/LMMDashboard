<?php

namespace App\Livewire;

use App\Models\ChatEvaluation;
use App\Models\ImportedStudent;
use App\Models\Sperimentazione;
use App\Models\StudentEvaluation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\Attributes\On;

class StudentGlobalEvaluator extends Component
{
    public int $studentId;
    public int $sperimentazioneId;

    public $promptScoreInput = null;
    public $promptFeedbackInput = ''; // <--- IL CAMPO TESTUALE

    public bool $showPromptBox = true;
    public bool $isOwner = false;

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

        if ($eval) {
            $this->promptScoreInput    = $eval->prompt_score;
            $this->promptFeedbackInput = $eval->prompt_feedback ?? '';
            $this->showPromptBox       = ($eval->prompt_score === null);
        }
    }

    public function confirmPromptScore(): void
    {
        $this->authorizeAccess();

        $checkStudent = ImportedStudent::find($this->studentId);
        if (!$checkStudent || empty($checkStudent->prompt)) {
            // Sparato in sessione: la vista lo farà comparire esattamente sopra al bottone!
            session()->flash('error', 'Salva prima il testo del Prompt di Sistema nel riquadro superiore.');
            return;
        }

        $this->validate(
            [
                'promptScoreInput'    => ['required', 'numeric', 'min:0', 'max:30'],
                'promptFeedbackInput' => ['nullable', 'string', 'max:1500'],
            ],
            [
                'promptScoreInput.required' => 'Inserisci un voto da 0 a 30.',
                'promptScoreInput.numeric'  => 'Il voto deve essere un numero.',
                'promptScoreInput.min'      => 'Il voto minimo consentito è 0.',
                'promptScoreInput.max'      => 'Il voto massimo consentito è 30.',
                'promptFeedbackInput.max'   => 'Il giudizio non può superare i 1500 caratteri.',
            ]
        );

        $voto = (int) $this->promptScoreInput;
        $feedbackPulito = empty(trim($this->promptFeedbackInput)) ? null : trim($this->promptFeedbackInput);

        StudentEvaluation::updateOrCreate(
            [
                'imported_student_id' => $this->studentId,
                'evaluated_by'        => Auth::id(),
            ],
            [
                'prompt_score'    => $voto,
                'prompt_feedback' => $feedbackPulito, // <--- SALVATO A DB
            ]
        );

        $this->showPromptBox = false;
        session()->flash('success_prompt', "Valutazione del prompt ($voto/30) registrata con successo.");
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
        $student = ImportedStudent::with(['chats', 'prompt'])->findOrFail($this->studentId);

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
    #[On('prompt-saved')]
    #[On('promptSaved')]
    #[On('prompt_saved')]
   public function refreshParentData(): void
   {

   }
}
