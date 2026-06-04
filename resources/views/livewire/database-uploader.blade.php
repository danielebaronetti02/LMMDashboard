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
