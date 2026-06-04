<?php

namespace App\Livewire;

use App\Models\ImportedStudent;
use App\Models\StudentPrompt;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class StudentPromptManager extends Component
{
    use WithFileUploads;

    public int $studentId;
    public ?StudentPrompt $prompt = null;
    public string $promptText = '';

    #[Validate('nullable|file|mimes:txt|max:2048')]
    public $promptFile;

    public bool $saved = false;
    public string $mode = 'text';

    public function mount(int $studentId): void
    {
        $this->studentId = $studentId;
        $student = ImportedStudent::with('prompt')->findOrFail($this->studentId);
        $this->prompt = $student->prompt;

        if ($this->prompt) {
            $this->promptText = $this->prompt->prompt_text;
            $this->mode = $this->prompt->source_type;
        }
    }

    public function savePrompt(): void
    {
        $this->validate([
            'mode' => ['required', 'in:text,file'],
            'promptText' => ['nullable', 'string'],
            'promptFile' => ['nullable', 'file', 'mimes:txt', 'max:2048'],
        ]);

        $student = ImportedStudent::with('uploadedDatabase')->findOrFail($this->studentId);

        $promptText = null;
        $originalFilename = null;
        $sourceType = $this->mode;

        if ($this->mode === 'file') {
            if (! $this->promptFile && ! $this->prompt) {
                $this->addError('promptFile', 'Carica un file .txt oppure scegli inserimento manuale.');
                return;
            }

            if ($this->promptFile) {
                $originalFilename = $this->promptFile->getClientOriginalName();
                $promptText = file_get_contents($this->promptFile->getRealPath());
            } else {
                $promptText = $this->prompt?->prompt_text;
                $originalFilename = $this->prompt?->original_filename;
            }
        }

        if ($this->mode === 'text') {
            if (blank($this->promptText)) {
                $this->addError('promptText', 'Incolla il testo del prompt.');
                return;
            }

            $promptText = $this->promptText;
            $originalFilename = null;
        }

        $this->prompt = StudentPrompt::updateOrCreate(
            ['imported_student_id' => $student->id],
            [
                'uploaded_database_id' => $student->uploaded_database_id,
                'source_type' => $sourceType,
                'original_filename' => $originalFilename,
                'prompt_text' => trim($promptText),
                'created_by' => Auth::id(),
            ]
        );

        $this->promptText = $this->prompt->prompt_text;
        $this->saved = true;
    }

    public function render()
    {
        // Recupera lo studente e passa le variabili alla vista che mi hai mandato!
        $student = ImportedStudent::with('prompt')->findOrFail($this->studentId);

        return view('livewire.student-prompt-manager', [
            'student' => $student,
            'hasPrompt' => $student->prompt !== null,
        ]);
    }
}
