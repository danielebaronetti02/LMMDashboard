<div class="rounded-xl border border-slate-200 bg-white p-8 shadow-sm dark:border-slate-700 dark:bg-slate-800">

    {{-- Header della Card --}}
    <div class="text-center">
        <h3 class="text-xl font-bold text-slate-900 dark:text-slate-100">
            {{ $replaceMode ? 'Sostituisci il Database' : 'Carica il Database' }}
        </h3>
        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
            Trascina o seleziona il file <code class="rounded bg-slate-100 px-1 py-0.5 text-slate-700 dark:bg-slate-900 dark:text-slate-300">webui.db</code> scaricato da OpenWebUI.
        </p>
    </div>

    <form wire:submit="uploadDatabase" class="mt-8">

        {{-- Area Drag & Drop --}}
        <div class="relative flex w-full flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 py-12 transition-colors hover:bg-slate-100 dark:border-slate-600 dark:bg-slate-900/50 dark:hover:bg-slate-900/80">

            <input
                type="file"
                wire:model="databaseFile"
                accept=".db,.sqlite,.sqlite3"
                class="absolute inset-0 z-50 h-full w-full cursor-pointer opacity-0"
            >

            <div class="flex flex-col items-center space-y-3 text-center" wire:ignore>
                <div class="rounded-full bg-blue-100 p-3 text-blue-600 dark:bg-blue-900/50 dark:text-blue-400">
                    <svg class="h-8 w-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16.5V9.75m0 0l3 3m-3-3l-3 3M6.75 19.5a4.5 4.5 0 01-1.41-8.775 5.25 5.25 0 0110.233-2.33 3 3 0 013.758 3.848A3.742 3.742 0 0115 19.5H6.75z" />
                    </svg>
                </div>
                <div>
                    <span class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                        Clicca per sfogliare
                    </span>
                    <span class="text-sm text-slate-500 dark:text-slate-400">
                        oppure trascina il file qui
                    </span>
                </div>
                <span class="text-xs text-slate-400 dark:text-slate-500">
                    Estensioni supportate: .db, .sqlite (Max 50MB)
                </span>
            </div>
        </div>


        {{-- ================= IL "TRUCCO D'ILLUSIONISMO" (Appare SOLO mentre rilasci il file) ================= --}}
        <div wire:loading wire:target="databaseFile" class="mt-4 w-full rounded-xl border border-indigo-200 bg-indigo-50/80 p-3.5 text-center shadow-inner dark:border-indigo-900/50 dark:bg-indigo-950/40">
            <div class="inline-flex items-center justify-center gap-2 text-xs font-bold text-indigo-700 dark:text-indigo-300">
                <svg class="h-4 w-4 animate-spin text-indigo-600 dark:text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <span>Acquisizione e Handshake crittografico del binario SQLite in corso...</span>
            </div>
        </div>


        {{-- Preview visiva del file selezionato --}}
        @if ($databaseFile)
            <div class="mt-4 flex items-center justify-between rounded-lg border border-indigo-200 bg-indigo-50 px-4 py-3 dark:border-indigo-900/50 dark:bg-indigo-900/20">
                <div class="flex items-center gap-3 truncate">
                    <svg class="h-6 w-6 shrink-0 text-indigo-600 dark:text-indigo-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z" />
                    </svg>
                    <span class="truncate text-sm font-medium text-indigo-900 dark:text-indigo-200">
                        {{ $databaseFile->getClientOriginalName() }}
                    </span>
                </div>
            </div>
        @endif

        {{-- Gestione degli errori di validazione --}}
        @error('databaseFile')
            <div class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-600 dark:bg-red-900/20 dark:text-red-400">
                {{ $message }}
            </div>
        @enderror

        {{-- Pulsante Submit con stato di caricamento --}}
        <div class="mt-6 flex justify-center">
            <button
                type="submit"
                class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-70 dark:bg-blue-600 dark:hover:bg-blue-500 sm:w-auto"
                wire:loading.attr="disabled"
            >
                <span wire:loading.remove wire:target="uploadDatabase">
                    {{ $replaceMode ? 'Sostituisci Database' : 'Carica ed Estrai Dati' }}
                </span>

                <span wire:loading wire:target="uploadDatabase" class="inline-flex items-center gap-2">
                    <svg class="h-4 w-4 animate-spin text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Elaborazione in corso...
                </span>
            </button>
        </div>
    </form>
</div>
