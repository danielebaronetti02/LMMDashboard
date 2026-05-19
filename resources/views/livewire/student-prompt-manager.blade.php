<?php

use App\Models\ImportedStudent;
use App\Models\StudentPrompt;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    // Abilita la gestione dell'upload dei file in Livewire
    use WithFileUploads;

    // L'ID dello studente a cui stiamo associando il prompt
    public int $studentId;

    // Il modello del prompt (se ne esiste già uno salvato nel database)
    public ?StudentPrompt $prompt = null;

    // Variabile che contiene il testo incollato manualmente
    public string $promptText = '';

    // Variabile che contiene il file caricato.
    // Regole di validazione: file opzionale, deve essere un .txt, massimo 2MB (2048 KB).
    #[Validate('nullable|file|mimes:txt|max:2048')]
    public $promptFile;

    // Flag per mostrare il messaggio "Salvato con successo"
    public bool $saved = false;

    // Definisce quale interfaccia mostrare all'utente ('text' per incollare, 'file' per caricare)
    public string $mode = 'text';

    /**
     * Viene eseguito al primo caricamento del componente.
     * Cerca lo studente e, se ha già un prompt, pre-compila i campi.
     */
    public function mount(int $studentId): void
    {
        $this->studentId = $studentId;

        // Cerca lo studente e carica anche la relazione 'prompt'
        $student = ImportedStudent::with('prompt')->findOrFail($this->studentId);

        $this->prompt = $student->prompt;

        // Se lo studente ha già un prompt, imposta il testo e la modalità usata originariamente
        if ($this->prompt) {
            $this->promptText = $this->prompt->prompt_text;
            $this->mode = $this->prompt->source_type; // Ripristina 'text' o 'file'
        }
    }

    /**
     * Funzione chiamata quando si clicca su "Salva prompt".
     */
    public function savePrompt(): void
    {
        // 1. Valida i campi di base (il file ha già la sua regola #[Validate] in alto)
        $this->validate([
            'mode' => ['required', 'in:text,file'],
            'promptText' => ['nullable', 'string'],
            'promptFile' => ['nullable', 'file', 'mimes:txt', 'max:2048'],
        ]);

        $student = ImportedStudent::with('uploadedDatabase')->findOrFail($this->studentId);

        $promptText = null;
        $originalFilename = null;
        $sourceType = $this->mode;

        // 2. GESTIONE MODALITÀ FILE
        if ($this->mode === 'file') {
            // Se l'utente non ha caricato un file nuovo e non ce n'era uno vecchio salvato, dà errore
            if (! $this->promptFile && ! $this->prompt) {
                $this->addError('promptFile', 'Carica un file .txt oppure scegli inserimento manuale.');
                return;
            }

            // Se c'è un file appena caricato, ne legge il contenuto e il nome originale
            if ($this->promptFile) {
                $originalFilename = $this->promptFile->getClientOriginalName();
                $promptText = file_get_contents($this->promptFile->getRealPath()); // Estrae il testo dal .txt
            } else {
                // Altrimenti, mantiene i dati del file già salvato in precedenza
                $promptText = $this->prompt?->prompt_text;
                $originalFilename = $this->prompt?->original_filename;
            }
        }

        // 3. GESTIONE MODALITÀ TESTO MANUALE
        if ($this->mode === 'text') {
            // Controlla che il campo non sia vuoto o pieno solo di spazi
            if (blank($this->promptText)) {
                $this->addError('promptText', 'Incolla il testo del prompt.');
                return;
            }

            $promptText = $this->promptText;
            $originalFilename = null; // Nell'inserimento manuale non c'è nome file
        }

        // 4. SALVATAGGIO NEL DATABASE
        // updateOrCreate cerca un record con l'ID studente. Se lo trova lo aggiorna, altrimenti lo crea.
        $this->prompt = StudentPrompt::updateOrCreate(
            [
                'imported_student_id' => $student->id,
            ],
            [
                'uploaded_database_id' => $student->uploaded_database_id,
                'source_type' => $sourceType,
                'original_filename' => $originalFilename,
                'prompt_text' => trim($promptText), // trim() rimuove spazi vuoti inutili all'inizio e alla fine
                'created_by' => Auth::id(),
            ]
        );

        // Aggiorna la vista e mostra il messaggio di successo
        $this->promptText = $this->prompt->prompt_text;
        $this->saved = true;
    }

    /**
     * Passa i dati alla vista HTML.
     */
    public function with(): array
    {
        $student = ImportedStudent::with('prompt')->findOrFail($this->studentId);

        return [
            'student' => $student,
            // Ritorna 'true' se lo studente ha un prompt collegato
            'hasPrompt' => $student->prompt !== null,
        ];
    }
};

?>

<div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">

    {{-- HEADER DEL COMPONENTE --}}
    <div class="mb-5 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                Prompt dello studente
            </h2>

            {{-- Messaggio di avviso dinamico --}}
            @if ($hasPrompt)
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Prompt già associato a questo studente. Puoi modificarlo o sostituirlo.
                </p>
            @else
                <p class="mt-1 text-sm text-yellow-700 dark:text-yellow-400">
                    Nessun prompt associato. Carica un file .txt oppure incolla il prompt manualmente.
                </p>
            @endif
        </div>

        {{-- Badge indicatore di stato in alto a destra --}}
        @if ($hasPrompt)
            <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/50 dark:text-green-300">
                Prompt presente
            </span>
        @else
            <span class="rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300">
                Prompt mancante
            </span>
        @endif
    </div>

    {{-- IL FORM PRINCIPALE --}}
    <form wire:submit="savePrompt" class="space-y-5">

        {{-- SELETTORE MODALITÀ (Radio Buttons) --}}
        <div class="flex flex-wrap gap-3">
            {{--
                wire:model.live="mode" fa capire a Livewire che appena l'utente clicca su questo radio,
                deve aggiornare immediatamente l'interfaccia mostrando i campi corrispondenti.
            --}}
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700/50">
                <input
                    type="radio"
                    wire:model.live="mode"
                    value="text"
                >
                Incolla testo
            </label>

            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700/50">
                <input
                    type="radio"
                    wire:model.live="mode"
                    value="file"
                >
                Carica file .txt
            </label>
        </div>

        {{-- AREA DI INPUT: VISIBILE SOLO SE LA MODALITÀ È "TEXT" --}}
        @if ($mode === 'text')
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    Testo del prompt
                </label>

                <textarea
                    rows="8"
                    wire:model="promptText"
                    placeholder="Incolla qui il prompt associato allo studente..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
                ></textarea>

                @error('promptText')
                    <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- AREA DI INPUT: VISIBILE SOLO SE LA MODALITÀ È "FILE" --}}
        @if ($mode === 'file')
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    File prompt .txt
                </label>

                <input
                    type="file"
                    wire:model="promptFile"
                    accept=".txt"
                    class="block w-full rounded-lg border border-slate-300 p-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
                >

                {{-- Se c'è già un file salvato in precedenza, mostra il suo nome --}}
                @if ($prompt?->original_filename)
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                        File attuale: <strong class="text-slate-700 dark:text-slate-200">{{ $prompt->original_filename }}</strong>
                    </p>
                @endif

                @error('promptFile')
                    <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- ANTEPRIMA DEL PROMPT: Visibile sempre, a prescindere dal metodo usato, se c'è un prompt salvato --}}
        @if ($hasPrompt)
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900">
                <p class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-200">
                    Anteprima prompt salvato
                </p>

                {{-- max-h-56 overflow-y-auto impedisce che testi molto lunghi allunghino troppo la pagina --}}
                <div class="max-h-56 overflow-y-auto whitespace-pre-wrap text-sm text-slate-700 dark:text-slate-300">
                    {{ $student->prompt->prompt_text }}
                </div>
            </div>
        @endif

        {{-- ZONA PULSANTI E FEEDBACK --}}
        <div class="flex items-center gap-3">
            <button
                type="submit"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 dark:bg-blue-600 dark:hover:bg-blue-500"
            >
                Salva prompt
            </button>

            {{-- Messaggio mostrato dinamicamente alla fine del salvataggio --}}
            @if ($saved)
                <span class="text-sm font-medium text-green-600 dark:text-green-400">
                    Prompt salvato correttamente.
                </span>
            @endif
        </div>
    </form>
</div>
