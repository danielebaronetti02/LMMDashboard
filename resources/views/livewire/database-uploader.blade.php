{{-- Contenitore principale della Card --}}
<div class="mx-auto max-w-xl rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-700 dark:bg-slate-800">

    {{-- Titolo dinamico --}}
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

    {{-- Form di caricamento --}}
    <form wire:submit="uploadDatabase" class="space-y-4">
        <div>
            <input
                type="file"
                wire:model="databaseFile"
                accept=".db,.sqlite,.sqlite3"
                class="block w-full cursor-pointer rounded-lg border border-slate-300 p-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
            >

            {{-- Qui comparirà l'errore in rosso! --}}
            @error('databaseFile')
                <p class="mt-2 text-sm font-bold text-red-500 dark:text-red-400">
                    {{ $message }}
                </p>
            @enderror
        </div>

        {{-- Bottone di invio form (con animazione di blocco durante il caricamento) --}}
        <button
            type="submit"
            class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50 dark:bg-blue-600 dark:hover:bg-blue-500"
            wire:loading.attr="disabled"
            wire:target="uploadDatabase, databaseFile"
        >
            <span wire:loading.remove wire:target="uploadDatabase">
                {{ $replaceMode ? 'Ricarica database' : 'Carica database' }}
            </span>
            <span wire:loading wire:target="uploadDatabase">
                ⏳ Elaborazione in corso...
            </span>
        </button>
    </form>

    {{-- Feedback per il caricamento del file --}}
    <div wire:loading wire:target="databaseFile" class="mt-4 text-sm font-medium text-blue-600 dark:text-blue-400">
        Caricamento file in corso, attendi...
    </div>
</div>
