<?php

namespace App\Livewire;

use App\Models\ImportedStudent;
use App\Models\Sperimentazione;
use App\Models\StudentEvaluation;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Component;

class StudentPromptEvaluator extends Component
{
    public int $studentId;
    public int $sperimentazioneId;

    public ?int $promptScoreInput = null;
    public $promptFeedbackInput = '';

    public bool $showPromptBox = true;
    public bool $isOwner = false;

    public function mount(int $studentId): void
    {
        $this->studentId = $studentId;

        $student = ImportedStudent::with(['uploadedDatabase', 'prompt'])->findOrFail($this->studentId);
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
                'prompt_feedback' => $feedbackPulito,
            ]
        );

        $this->showPromptBox = false;
        session()->flash('success_prompt', "Valutazione del prompt ($voto/30) registrata con successo.Puoi visualizzarla in <strong class='font-bold text-slate-900 dark:text-white'>Valutazioni Generali</strong>.");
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
        return [
            'student' => ImportedStudent::with('prompt')->findOrFail($this->studentId),
        ];
    }

    #[On('prompt-saved')]
    #[On('promptSaved')]
    #[On('prompt_saved')]
    public function refreshParentData(): void
    {
        unset($this->promptScoreInput);
    }
}
