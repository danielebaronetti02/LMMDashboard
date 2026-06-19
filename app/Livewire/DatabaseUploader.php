<?php

namespace App\Livewire;

use App\Models\UploadedDatabase;
use App\Services\WebuiImportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;

class DatabaseUploader extends Component
{
    use WithFileUploads;

    // Costante per evitare "Magic Strings" sparse nel codice
    private const ALLOWED_EXTENSIONS = ['db', 'sqlite', 'sqlite3'];

    public int $sperimentazioneId;

    /** @var \Illuminate\Http\UploadedFile|null */
    public $databaseFile = null;

    public bool $replaceMode = false;

    public function mount(int $sperimentazioneId, bool $replaceMode = false): void
    {
        $this->sperimentazioneId = $sperimentazioneId;
        $this->replaceMode = $replaceMode;
    }

    /**
     * Flusso principale di caricamento.
     * Facile da leggere: Valida -> Salva su disco -> Aggiorna DB -> Importa.
     */
    public function uploadDatabase(WebuiImportService $importService)
    {
        $this->validateFileExtension();

        $extension = strtolower($this->databaseFile->getClientOriginalExtension());
        $originalName = $this->databaseFile->getClientOriginalName();

        $path = $this->storeFileOnDisk($extension);

        try {
            $uploadedDatabase = $this->updateDatabaseRecord($path, $originalName);

            $importService->import($uploadedDatabase);

        } catch (\Throwable $e) {
            Storage::delete($path);
            $this->addError('databaseFile', 'Errore di importazione: ' . $e->getMessage());

            return;
        }

        return redirect()->route('sperimentazioni.show', ['sperimentazione' => $this->sperimentazioneId]);
    }

    // --- METODI PRIVATI DI SUPPORTO (Clean Code) ---

    private function validateFileExtension(): void
    {
        $this->validate([
            'databaseFile' => 'required|file',
        ]);

        $extension = strtolower($this->databaseFile->getClientOriginalExtension());

        if (!in_array($extension, self::ALLOWED_EXTENSIONS)) {
            // In Laravel, questo è il modo più pulito per bloccare l'esecuzione
            // e mandare un errore di validazione personalizzato all'utente
            throw ValidationException::withMessages([
                'databaseFile' => "Formato non valido. Hai caricato un file .{$extension}, ma serve un .db o .sqlite"
            ]);
        }
    }

    private function storeFileOnDisk(string $extension): string
    {
        $fileName = 'database_' . now()->format('Ymd_His') . '.' . $extension;

        return $this->databaseFile->storeAs(
            'webui-databases/' . Auth::id(),
            $fileName
        );
    }

    private function updateDatabaseRecord(string $path, string $originalName): UploadedDatabase
    {
        // Usiamo firstOrNew per mantenere invariato l'ID e preservare le chat/valutazioni collegate
        $uploadedDatabase = UploadedDatabase::firstOrNew([
            'sperimentazione_id' => $this->sperimentazioneId,
        ]);

        // Pulizia del disco: elimina il vecchio file fisico se esisteva
        if ($uploadedDatabase->exists && $uploadedDatabase->stored_path) {
            Storage::delete($uploadedDatabase->stored_path);
        }

        $uploadedDatabase->fill([
            'user_id'       => Auth::id(),
            'original_name' => $originalName,
            'stored_path'   => $path,
            'is_active'     => true,
        ]);

        $uploadedDatabase->save();

        return $uploadedDatabase;
    }

    public function render()
    {
        return view('livewire.database-uploader');
    }
}
