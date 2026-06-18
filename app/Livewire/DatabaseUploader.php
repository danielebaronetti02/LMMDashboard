<?php

namespace App\Livewire;

use App\Models\UploadedDatabase;
use App\Services\WebuiImportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\WithFileUploads;

class DatabaseUploader extends Component
{
    use WithFileUploads;

    // Aggiunto "int" per definire il tipo di dato
    public int $sperimentazioneId;

    /** @var \Illuminate\Http\UploadedFile|null */
    public $databaseFile = null;

    // Aggiunto "bool" (booleano, vero/falso)
    public bool $replaceMode = false;

    // Aggiunti "int" e "bool" ai parametri del costruttore
    public function mount(int $sperimentazioneId, bool $replaceMode = false): void
    {
        $this->sperimentazioneId = $sperimentazioneId;
        $this->replaceMode = $replaceMode;
    }

    public function uploadDatabase(WebuiImportService $importService)
    {
        // 1. Controlla solo che ci sia effettivamente un file
        $this->validate([
            'databaseFile' => 'required|file',
        ]);

        // 2. Controllo MANUALE e infallibile dell'estensione
        $extension = strtolower($this->databaseFile->getClientOriginalExtension());
        if (!in_array($extension, ['db', 'sqlite', 'sqlite3'])) {
            $this->addError('databaseFile', 'Formato non valido. Hai caricato un file .' . $extension . ', ma serve un .db o .sqlite');
            return;
        }

        $originalName = $this->databaseFile->getClientOriginalName();

        // 3. Salvataggio del nuovo file fisico
        $path = $this->databaseFile->storeAs(
            'webui-databases/' . Auth::id(),
            'database_' . now()->format('Ymd_His') . '.' . $extension
        );

        try {
            // FIX CRITICO: Non usiamo più "create()". Usiamo "firstOrNew()" per riciclare l'ID esistente!
            // In questo modo, le chat rimangono attaccate al vecchio ID e non perdono le valutazioni.
            $uploadedDatabase = UploadedDatabase::firstOrNew([
                'sperimentazione_id' => $this->sperimentazioneId,
            ]);

            // Se esisteva già un vecchio file sqlite, lo cancelliamo dal disco per non sprecare spazio server
            if ($uploadedDatabase->exists && $uploadedDatabase->stored_path) {
                Storage::delete($uploadedDatabase->stored_path);
            }

            // Aggiorniamo i dati della riga mantenendo intatto l'ID
            $uploadedDatabase->fill([
                'user_id' => Auth::id(),
                'original_name' => $originalName,
                'stored_path' => $path,
                'is_active' => true,
            ]);

            $uploadedDatabase->save();

            // Lanciamo il nostro ImportService (che ora troverà le chat vecchie perché l'ID coincide!)
            $importService->import($uploadedDatabase);

        } catch (\Throwable $e) {
            // Se qualcosa va storto, cancelliamo il file appena caricato per non lasciare spazzatura
            Storage::delete($path);

            $this->addError('databaseFile', 'Errore di importazione: ' . $e->getMessage());
            return;
        }

        return redirect()->route('sperimentazioni.show', ['sperimentazione' => $this->sperimentazioneId]);
    }

    public function render()
    {
        return view('livewire.database-uploader');
    }
}
