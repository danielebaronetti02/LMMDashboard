<?php

use App\Models\UploadedDatabase;
use App\Services\WebuiImportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    // Abilita la gestione dell'upload dei file in Livewire
    use WithFileUploads;

    // Definisce la variabile che conterrà il file caricato.
    // L'attributo #[Validate] applica le regole: obbligatorio, deve essere un file,
    // formati ammessi (db, sqlite, sqlite3), dimensione massima 50MB (51200 KB).
    #[Validate('required|file|mimes:db,sqlite,sqlite3|max:51200')]
    public $databaseFile;

    // Booleano che indica se stiamo ricaricando un DB (true) o inserendolo per la prima volta (false)
    public bool $replaceMode = false;

    /**
     * Il metodo mount() viene eseguito al caricamento del componente.
     * Riceve il parametro per capire se siamo in modalità "sostituzione".
     */
    public function mount(bool $replaceMode = false): void
    {
        $this->replaceMode = $replaceMode;
    }

    /**
     * Metodo principale eseguito quando l'utente clicca su "Carica database".
     * Riceve in automatico il servizio WebuiImportService che si occuperà di leggere i dati.
     */
    public function uploadDatabase(WebuiImportService $importService): void
    {
        // 1. Controlla che il file rispetti le regole definite in alto (peso, estensione, ecc.)
        $this->validate();

        // 2. Salva il nome originale del file per mostrarlo poi nella dashboard
        $originalName = $this->databaseFile->getClientOriginalName();

        // 3. Salva fisicamente il file sul server (nella cartella storage/app/webui-databases/{ID_UTENTE})
        // Genera un nome univoco basato su data e ora (es: database_20240520_153012.db) per evitare sovrascritture.
        $path = $this->databaseFile->storeAs(
            'webui-databases/' . Auth::id(),
            'database_' . now()->format('Ymd_His') . '.' . $this->databaseFile->getClientOriginalExtension()
        );

        // 4. Blocco Try-Catch: proviamo a importare i dati. Se qualcosa va storto, annulliamo tutto.
        try {
            // Registra il nuovo database nel nostro sistema (inizialmente inattivo)
            $uploadedDatabase = UploadedDatabase::create([
                'user_id' => Auth::id(),
                'original_name' => $originalName,
                'stored_path' => $path,
                'is_active' => false,
            ]);

            // Lancia il servizio che legge fisicamente le tabelle SQLite e importa studenti/chat
            $importService->import($uploadedDatabase);

            // Se l'importazione va a buon fine, disattiva tutti i vecchi database di questo utente...
            UploadedDatabase::where('user_id', Auth::id())
                ->where('id', '!=', $uploadedDatabase->id)
                ->where('is_active', true)
                ->update(['is_active' => false]);

            // ...e attiva quello appena caricato.
            $uploadedDatabase->update([
                'is_active' => true,
            ]);

        } catch (\Throwable $e) {
            // SE C'È UN ERRORE (es. file corrotto o formato tabelle non valido):
            // Elimina il file fisico dal server e il record dal DB per non lasciare "spazzatura"
            if (isset($uploadedDatabase)) {
                Storage::delete($uploadedDatabase->stored_path);
                $uploadedDatabase->delete();
            } else {
                Storage::delete($path);
            }

            // Mostra l'errore sotto al campo di caricamento
            $this->addError('databaseFile', $e->getMessage());

            return; // Interrompe l'esecuzione
        }

        // 5. Se tutto è andato bene, ricarica la dashboard per mostrare i nuovi dati
        $this->redirectRoute('dashboard', navigate: true);
    }
};

?>

{{-- Contenitore principale della Card (con stili chiari/scuri coordinati in slate) --}}
<div class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-700 dark:bg-slate-800">

    {{-- Titolo dinamico: cambia in base alla modalità (Carica vs Ricarica) --}}
    <h2 class="mb-4 text-2xl font-bold text-slate-900 dark:text-slate-100">
        {{ $replaceMode ? 'Ricarica database' : 'Carica database' }}
    </h2>

    {{-- Sottotitolo descrittivo --}}
    <p class="mb-6 text-sm text-slate-600 dark:text-slate-300">
        {{ $replaceMode
            ? 'Carica una versione aggiornata del database. Il sistema controllerà automaticamente se il file è compatibile.'
            : 'Per iniziare devi caricare un database SQLite compatibile con la struttura richiesta.'
        }}
    </p>

    {{-- Form di caricamento: wire:submit collega questo form alla funzione PHP "uploadDatabase" --}}
    <form wire:submit="uploadDatabase" class="space-y-4">
        <div>
            {{-- Input del file. wire:model="databaseFile" sincronizza istantaneamente il file selezionato con la variabile PHP --}}
            <input
                type="file"
                wire:model="databaseFile"
                accept=".db,.sqlite,.sqlite3"
                class="block w-full rounded-lg border border-slate-300 p-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
            >

            {{-- Messaggio di errore: compare solo se la validazione fallisce o se l'importazione va in errore --}}
            @error('databaseFile')
                <p class="mt-2 text-sm text-red-500 dark:text-red-400">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Bottone di invio form --}}
        <button
            type="submit"
            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 dark:bg-blue-600 dark:hover:bg-blue-500"
        >
            {{ $replaceMode ? 'Ricarica database' : 'Carica database' }}
        </button>
    </form>

    {{--
        STATI DI CARICAMENTO (Feedback visivo per l'utente)
        wire:loading mostra questi div SOLO mentre Livewire sta lavorando in background.
    --}}

    {{-- Mostrato mentre il file sta fisicamente viaggiando dal PC dell'utente al server --}}
    <div wire:loading wire:target="databaseFile" class="mt-4 text-sm text-slate-500 dark:text-slate-400">
        Caricamento file...
    </div>

    {{-- Mostrato mentre il server sta leggendo le tabelle SQLite ed eseguendo l'importazione --}}
    <div wire:loading wire:target="uploadDatabase" class="mt-4 text-sm text-slate-500 dark:text-slate-400">
        Controllo compatibilità e importazione dati...
    </div>
</div>
