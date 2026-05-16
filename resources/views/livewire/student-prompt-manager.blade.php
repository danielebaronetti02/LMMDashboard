<?php

use App\Models\ImportedStudent;
use App\Models\StudentPrompt;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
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
            [
                'imported_student_id' => $student->id,
            ],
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

    public function with(): array
    {
        $student = ImportedStudent::with('prompt')->findOrFail($this->studentId);

        return [
            'student' => $student,
            'hasPrompt' => $student->prompt !== null,
        ];
    }
};

?>

<div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
    <div class="mb-5 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-xl font-bold text-neutral-900 dark:text-neutral-100">
                Prompt dello studente
            </h2>

            @if ($hasPrompt)
                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Prompt già associato a questo studente. Puoi modificarlo o sostituirlo.
                </p>
            @else
                <p class="mt-1 text-sm text-yellow-700 dark:text-yellow-300">
                    Nessun prompt associato. Carica un file .txt oppure incolla il prompt manualmente.
                </p>
            @endif
        </div>

        @if ($hasPrompt)
            <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-950 dark:text-green-300">
                Prompt presente
            </span>
        @else
            <span class="rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-950 dark:text-yellow-300">
                Prompt mancante
            </span>
        @endif
    </div>

    <form wire:submit="savePrompt" class="space-y-5">
        <div class="flex flex-wrap gap-3">
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-neutral-300 px-3 py-2 text-sm dark:border-neutral-700 dark:text-neutral-200">
                <input
                    type="radio"
                    wire:model.live="mode"
                    value="text"
                >
                Incolla testo
            </label>

            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-neutral-300 px-3 py-2 text-sm dark:border-neutral-700 dark:text-neutral-200">
                <input
                    type="radio"
                    wire:model.live="mode"
                    value="file"
                >
                Carica file .txt
            </label>
        </div>

        @if ($mode === 'text')
            <div>
                <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">
                    Testo del prompt
                </label>

                <textarea
                    rows="8"
                    wire:model="promptText"
                    placeholder="Incolla qui il prompt associato allo studente..."
                    class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100"
                ></textarea>

                @error('promptText')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>
        @endif

        @if ($mode === 'file')
            <div>
                <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">
                    File prompt .txt
                </label>

                <input
                    type="file"
                    wire:model="promptFile"
                    accept=".txt"
                    class="block w-full rounded-lg border border-neutral-300 p-2 text-sm dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100"
                >

                @if ($prompt?->original_filename)
                    <p class="mt-2 text-sm text-neutral-500 dark:text-neutral-400">
                        File attuale: <strong>{{ $prompt->original_filename }}</strong>
                    </p>
                @endif

                @error('promptFile')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>
        @endif

        @if ($hasPrompt)
            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-4 dark:border-neutral-700 dark:bg-neutral-950">
                <p class="mb-2 text-sm font-semibold text-neutral-700 dark:text-neutral-200">
                    Anteprima prompt salvato
                </p>

                <div class="max-h-56 overflow-y-auto whitespace-pre-wrap text-sm text-neutral-700 dark:text-neutral-300">
                    {{ $student->prompt->prompt_text }}
                </div>
            </div>
        @endif

        <div class="flex items-center gap-3">
            <button
                type="submit"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
            >
                Salva prompt
            </button>

            @if ($saved)
                <span class="text-sm font-medium text-green-600 dark:text-green-400">
                    Prompt salvato correttamente.
                </span>
            @endif
        </div>
    </form>
</div>
