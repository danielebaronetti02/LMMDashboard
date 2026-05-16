<?php

use App\Models\UploadedDatabase;
use App\Services\WebuiImportService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Validate;
use Livewire\Volt\Component;
use Livewire\WithFileUploads;

new class extends Component {
    use WithFileUploads;

    #[Validate('required|file|mimes:db,sqlite,sqlite3|max:51200')]
    public $databaseFile;

    public bool $replaceMode = false;

    public function mount(bool $replaceMode = false): void
    {
        $this->replaceMode = $replaceMode;
    }

    public function uploadDatabase(WebuiImportService $importService): void
    {
        $this->validate();

        $originalName = $this->databaseFile->getClientOriginalName();

        if ($originalName !== 'webui.db') {
            $this->addError('databaseFile', 'Il file deve chiamarsi esattamente webui.db.');
            return;
        }

        UploadedDatabase::where('user_id', Auth::id())
            ->where('is_active', true)
            ->update(['is_active' => false]);

        $path = $this->databaseFile->storeAs(
            'webui-databases/' . Auth::id(),
            'webui_' . now()->format('Ymd_His') . '.db'
        );

        $uploadedDatabase = UploadedDatabase::create([
            'user_id' => Auth::id(),
            'original_name' => $originalName,
            'stored_path' => $path,
            'is_active' => true,
        ]);

        $importService->import($uploadedDatabase);

        $this->redirectRoute('dashboard', navigate: true);
    }
};

?>

<div class="mx-auto max-w-xl rounded-xl border border-neutral-200 bg-white p-8 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
    <h2 class="mb-4 text-2xl font-bold text-neutral-900 dark:text-neutral-100">
        {{ $replaceMode ? 'Ricarica webui.db' : 'Carica webui.db' }}
    </h2>

    <p class="mb-6 text-sm text-neutral-600 dark:text-neutral-300">
        {{ $replaceMode
            ? 'Carica una versione aggiornata del file webui.db. Il nuovo file diventerà quello attivo e i dati verranno reimportati.'
            : 'Per iniziare devi caricare il file webui.db da cui estrarre utenti, chat e conversazioni.'
        }}
    </p>

    <form wire:submit="uploadDatabase" class="space-y-4">
        <div>
            <input
                type="file"
                wire:model="databaseFile"
                accept=".db,.sqlite,.sqlite3"
                class="block w-full rounded-lg border border-neutral-300 p-2 text-sm dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100"
            >

            @error('databaseFile')
                <p class="mt-2 text-sm text-red-500">
                    {{ $message }}
                </p>
            @enderror
        </div>

        <button
            type="submit"
            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
        >
            {{ $replaceMode ? 'Ricarica database' : 'Carica database' }}
        </button>
    </form>

    <div wire:loading wire:target="databaseFile" class="mt-4 text-sm text-neutral-500">
        Caricamento file...
    </div>

    <div wire:loading wire:target="uploadDatabase" class="mt-4 text-sm text-neutral-500">
        Importazione dati in MySQL...
    </div>
</div>
