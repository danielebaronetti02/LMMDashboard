<?php

namespace App\Livewire;

use App\Models\ImportedStudent;
use App\Models\StudentPrompt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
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
    public mixed $promptFile = null;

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

    /**
     * CLEAN CODE: Flusso principale ultra-leggibile.
     * Valida -> Estrae i dati base al "mode" -> Salva nel DB.
     */
    public function savePrompt(): void
    {
        $this->validateBaseInputs();

        $student = ImportedStudent::findOrFail($this->studentId);

        // Estraiamo il testo e il nome file in base alla modalità selezionata
        $promptData = $this->extractPromptData();

        $this->prompt = StudentPrompt::updateOrCreate(
            ['imported_student_id' => $student->id],
            [
                'uploaded_database_id' => $student->uploaded_database_id,
                'source_type'          => $this->mode,
                'original_filename'    => $promptData['filename'],
                'prompt_text'          => trim($promptData['text']),
                'created_by'           => Auth::id(),
            ]
        );

        $this->promptText = $this->prompt->prompt_text;
        $this->saved = true;
    }

    public function render()
    {
        return view('livewire.student-prompt-manager', [
            'student'   => ImportedStudent::findOrFail($this->studentId),
            'hasPrompt' => $this->prompt !== null,
        ]);
    }

    // --- METODI PRIVATI DI SUPPORTO (SRP & Fail-Fast) ---

    private function validateBaseInputs(): void
    {
        $this->validate([
            'mode'       => ['required', 'in:text,file'],
            'promptText' => ['nullable', 'string'],
            'promptFile' => ['nullable', 'file', 'mimes:txt', 'max:2048'],
        ]);
    }

    /**
     * Smista la logica di estrazione in base alla modalità corrente
     */
    private function extractPromptData(): array
    {
        if ($this->mode === 'file') {
            return $this->processFileMode();
        }

        return $this->processTextMode();
    }

    private function processFileMode(): array
    {
        // Se non c'è un nuovo file caricato e non c'è nemmeno un prompt salvato in precedenza
        if (! $this->promptFile && ! $this->prompt) {
            throw ValidationException::withMessages([
                'promptFile' => 'Carica un file .txt oppure scegli l\'inserimento manuale.'
            ]);
        }

        // Se l'utente ha appena caricato un file nuovo
        if ($this->promptFile) {
            return [
                'filename' => $this->promptFile->getClientOriginalName(),
                'text'     => file_get_contents($this->promptFile->getRealPath()),
            ];
        }

        // Se l'utente ha salvato senza cambiare il file precedente
        return [
            'filename' => $this->prompt?->original_filename,
            'text'     => $this->prompt?->prompt_text,
        ];
    }

    private function processTextMode(): array
    {
        if (blank($this->promptText)) {
            throw ValidationException::withMessages([
                'promptText' => 'Incolla il testo del prompt.'
            ]);
        }

        return [
            'filename' => null,
            'text'     => $this->promptText,
        ];
    }
}
