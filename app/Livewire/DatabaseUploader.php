<?php

namespace App\Livewire;

use App\Models\UploadedDatabase;
use App\Services\WebuiImportService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class DatabaseUploader extends Component
{
    use WithFileUploads;

    private const ALLOWED_EXTENSIONS = ['db', 'sqlite', 'sqlite3'];

    /**
     * Dimensione massima in KB.
     * 512000 KB = circa 500 MB.
     */
    private const MAX_UPLOAD_SIZE_KB = 512000;

    public int $sperimentazioneId;

    /** @var \Illuminate\Http\UploadedFile|null */
    public $databaseFile = null;

    public bool $replaceMode = false;

    public function mount(int $sperimentazioneId, bool $replaceMode = false): void
    {
        $this->sperimentazioneId = $sperimentazioneId;
        $this->replaceMode = $replaceMode;
    }

    public function uploadDatabase(WebuiImportService $importService)
    {
        $this->prepareLongRunningRequest();

        $this->validateDatabaseFile();

        $this->ensureCanCreateOrReplaceDatabase();

        $extension = strtolower($this->databaseFile->getClientOriginalExtension());
        $originalName = $this->databaseFile->getClientOriginalName();

        $newPath = $this->storeFileOnDisk($extension);

        $uploadedDatabase = null;
        $wasExisting = false;
        $oldAttributes = [];

        try {
            [
                $uploadedDatabase,
                $wasExisting,
                $oldAttributes
            ] = $this->saveNewDatabaseRecord($newPath, $originalName);

            $importService->import($uploadedDatabase);

            $this->deleteOldFileAfterSuccessfulImport($oldAttributes, $newPath);

            session()->flash('success', 'Database caricato e importato correttamente.');

            return redirect()->route('sperimentazioni.show', [
                'sperimentazione' => $this->sperimentazioneId,
            ]);
        } catch (Throwable $e) {
            Storage::delete($newPath);

            $this->restorePreviousDatabaseRecord(
                $uploadedDatabase,
                $wasExisting,
                $oldAttributes
            );

            report($e);

            $this->addError(
                'databaseFile',
                'Errore di importazione: ' . $e->getMessage()
            );

            return null;
        }
    }

    private function prepareLongRunningRequest(): void
    {
        @set_time_limit(600);
        @ini_set('memory_limit', '1024M');
    }

    private function validateDatabaseFile(): void
    {
        $this->validate([
            'databaseFile' => 'required|file|max:' . self::MAX_UPLOAD_SIZE_KB,
        ], [
            'databaseFile.required' => 'Devi caricare un file database.',
            'databaseFile.file'     => 'Il file caricato non è valido.',
            'databaseFile.max'      => 'Il database è troppo grande. Dimensione massima consentita: 500 MB.',
        ]);

        $extension = strtolower($this->databaseFile->getClientOriginalExtension());

        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            throw ValidationException::withMessages([
                'databaseFile' => "Formato non valido. Hai caricato un file .{$extension}, ma serve un file .db, .sqlite o .sqlite3.",
            ]);
        }

        $this->validateSQLiteSignature();
    }

    private function validateSQLiteSignature(): void
    {
        $realPath = $this->databaseFile->getRealPath();

        if (! $realPath || ! file_exists($realPath)) {
            throw ValidationException::withMessages([
                'databaseFile' => 'File temporaneo non trovato. Riprova il caricamento.',
            ]);
        }

        $handle = fopen($realPath, 'rb');

        if ($handle === false) {
            throw ValidationException::withMessages([
                'databaseFile' => 'Impossibile leggere il file caricato.',
            ]);
        }

        $header = fread($handle, 16);
        fclose($handle);

        if ($header !== "SQLite format 3\0") {
            throw ValidationException::withMessages([
                'databaseFile' => 'Il file caricato non sembra essere un database SQLite valido.',
            ]);
        }
    }

    private function ensureCanCreateOrReplaceDatabase(): void
    {
        $alreadyExists = UploadedDatabase::where(
            'sperimentazione_id',
            $this->sperimentazioneId
        )->exists();

        if ($alreadyExists && ! $this->replaceMode) {
            throw ValidationException::withMessages([
                'databaseFile' => 'Esiste già un database per questa sperimentazione. Usa la modalità sostituzione per caricarne uno nuovo.',
            ]);
        }
    }

    private function storeFileOnDisk(string $extension): string
    {
        $fileName = 'database_'
            . now()->format('Ymd_His')
            . '_'
            . Str::random(8)
            . '.'
            . $extension;

        return $this->databaseFile->storeAs(
            'webui-databases/' . Auth::id(),
            $fileName
        );
    }

    private function saveNewDatabaseRecord(string $newPath, string $originalName): array
    {
        $uploadedDatabase = UploadedDatabase::firstOrNew([
            'sperimentazione_id' => $this->sperimentazioneId,
        ]);

        $wasExisting = $uploadedDatabase->exists;

        $oldAttributes = $wasExisting
            ? [
                'user_id'       => $uploadedDatabase->user_id,
                'original_name' => $uploadedDatabase->original_name,
                'stored_path'   => $uploadedDatabase->stored_path,
                'is_active'     => $uploadedDatabase->is_active,
            ]
            : [];

        $uploadedDatabase->forceFill([
            'user_id'       => Auth::id(),
            'original_name' => $originalName,
            'stored_path'   => $newPath,
            'is_active'     => true,
        ]);

        $uploadedDatabase->save();

        return [$uploadedDatabase, $wasExisting, $oldAttributes];
    }

    private function deleteOldFileAfterSuccessfulImport(array $oldAttributes, string $newPath): void
    {
        $oldPath = $oldAttributes['stored_path'] ?? null;

        if ($oldPath && $oldPath !== $newPath) {
            Storage::delete($oldPath);
        }
    }

    private function restorePreviousDatabaseRecord(
        ?UploadedDatabase $uploadedDatabase,
        bool $wasExisting,
        array $oldAttributes
    ): void {
        if (! $uploadedDatabase) {
            return;
        }

        if ($wasExisting) {
            $uploadedDatabase->forceFill($oldAttributes);
            $uploadedDatabase->save();

            return;
        }

        $uploadedDatabase->delete();
    }

    public function render()
    {
        return view('livewire.database-uploader');
    }
}
