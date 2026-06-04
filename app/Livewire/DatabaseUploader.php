<?php

namespace App\Livewire;

use App\Models\UploadedDatabase;
use App\Services\WebuiImportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

class DatabaseUploader extends Component
{
    // Abilita la gestione dell'upload dei file in Livewire
    use WithFileUploads;

    // Definisce la variabile che conterrà il file caricato.
    #[Validate('required|file|mimes:db,sqlite,sqlite3|max:51200')]
    public $databaseFile;

    // Booleano che indica se stiamo ricaricando un DB (true) o inserendolo per la prima volta (false)
    public bool $replaceMode = false;

    /**
     * Il metodo mount() viene eseguito al caricamento del componente.
     */
    public function mount(bool $replaceMode = false): void
    {
        $this->replaceMode = $replaceMode;
    }

    /**
     * Metodo principale eseguito quando l'utente clicca su "Carica database".
     */
    public function uploadDatabase(WebuiImportService $importService): void
    {
        // 1. Controlla che il file rispetti le regole definite in alto
        $this->validate();

        // 2. Salva il nome originale del file
        $originalName = $this->databaseFile->getClientOriginalName();

        // 3. Salva fisicamente il file sul server
        $path = $this->databaseFile->storeAs(
            'webui-databases/' . Auth::id(),
            'database_' . now()->format('Ymd_His') . '.' . $this->databaseFile->getClientOriginalExtension()
        );

        // 4. Blocco Try-Catch: proviamo a importare i dati.
        try {
            // Registra il nuovo database nel nostro sistema (inizialmente inattivo)
            $uploadedDatabase = UploadedDatabase::create([
                'user_id' => Auth::id(),
                'original_name' => $originalName,
                'stored_path' => $path,
                'is_active' => false,
            ]);

            // Lancia il servizio che legge fisicamente le tabelle SQLite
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
            // SE C'È UN ERRORE: Elimina il file fisico dal server e il record dal DB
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

        // 5. Se tutto è andato bene, ricarica la dashboard
        $this->redirectRoute('dashboard', navigate: true);
    }

    /**
     * Collega esplicitamente questa classe alla sua vista HTML
     */
    public function render()
    {
        return view('livewire.database-uploader');
    }
}
