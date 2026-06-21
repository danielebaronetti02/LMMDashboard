<div x-data="{ step: 1 }" x-show="$wire.showTutorial" @open-tutorial.window="step = 1" class="relative z-50" style="display: none;" x-transition>

    {{-- Sfondo Scuro di Copertura --}}
    <div class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm transition-opacity"></div>

    {{-- Posizionamento della Modale --}}
    <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
        <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">

            {{-- Contenitore Principale della Modale --}}
            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-xl dark:bg-slate-800 border border-slate-200 dark:border-slate-700">

                {{-- Pulsante per Saltare il Tutorial (In alto a destra) --}}
                <div class="absolute right-0 top-0 pr-4 pt-4">
                    <button type="button" wire:click="finishTutorial" class="rounded-md bg-white text-slate-400 hover:text-slate-500 focus:outline-none dark:bg-slate-800 dark:text-slate-500 dark:hover:text-slate-400">
                        <span class="sr-only">Salta</span>
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="p-6 sm:p-8">
                    {{-- PASSO 1: BENVENUTO --}}
                    <div x-show="step === 1" class="text-center space-y-4">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z" />
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white">Benvenuto nella Guida! 🚀</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                            Questo rapido tutorial ti mostrerà i <strong>passaggi pratici</strong> per utilizzare la piattaforma: come caricare i dati, come valutare le conversazioni degli studenti e come scaricare i risultati. Scorri le prossime slide per scoprire come iniziare subito.
                        </p>
                    </div>

                    {{-- PASSO 2: LE SPERIMENTAZIONI --}}
                    <div x-show="step === 2" class="text-center space-y-4" style="display: none;">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/50 text-blue-600 dark:text-blue-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white">1. Crea e Carica i Dati 📂</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">
                            Dalla Dashboard principale, clicca sul pulsante <strong>"Nuova Sperimentazione"</strong>. Ti verrà chiesto di caricare il file <code class="bg-slate-100 dark:bg-slate-700 px-1 rounded">webui.db</code> di OpenWebUI: il sistema estrarrà in automatico studenti e chat.<br><br>
                            Vuoi l'aiuto dei colleghi? Entra nella sperimentazione, clicca sul tasto <strong>"Condividi"</strong> e seleziona i docenti da invitare.
                        </p>
                    </div>

                    {{-- PASSO 3: LA VALUTAZIONE DELLE CHAT --}}
                    <div x-show="step === 3" class="text-center space-y-4" style="display: none;">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-100 dark:bg-emerald-900/50 text-emerald-600 dark:text-emerald-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white">2. Valuta le Chat ✍️</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed text-left">
                            Clicca sul nome di uno studente e apri una sua conversazione. <br>
                            &bull; <strong>Il Prompt:</strong> Se non è presente, inseriscilo usando l'apposito pannello per avere il contesto.<br>
                            &bull; <strong>I Voti:</strong> Usa il box a destra per valutare da 0 a 30. <em>Passa il mouse sull'icona (i) per leggere i criteri di valutazione</em>.<br>
                            &bull; Il sistema salva automaticamente la "Bozza" mentre scrivi. Quando sei sicuro, premi <strong>Salva Valutazione Definitiva</strong>.
                        </p>
                    </div>

                    {{-- PASSO 4: OUTPUT ED ESPORTAZIONE --}}
                    <div x-show="step === 4" class="text-center space-y-4" style="display: none;">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-amber-100 dark:bg-amber-900/50 text-amber-600 dark:text-amber-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                        </div>
                        <h3 class="text-2xl font-bold text-slate-900 dark:text-white">3. Esporta e Scarica 📊</h3>
                        <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed text-center">
                            Vuoi isolare specifici passaggi del dialogo? Metti la <strong>spunta (checkbox)</strong> accanto alle unità di dialogo rilevanti nella chat e clicca su <strong>Esporta Selezionati (JSON)</strong> per salvarle.<br><br>
                            Inoltre, dopo aver salvato la valutazione definitiva, si attiverà il tasto rosso <strong>Scarica PDF Valutazione</strong> per ottenere la valutazione definitiva impaginata, pronta per la stampa o l'archiviazione.
                        </p>
                    </div>
                </div>

                {{-- Barra di Navigazione Inferiore (Pulsanti e Indicatori) --}}
                <div class="bg-slate-50 dark:bg-slate-800/50 px-6 py-4 flex items-center justify-between border-t border-slate-100 dark:border-slate-700">

                    {{-- Indicatori a Pallino --}}
                    <div class="flex space-x-1">
                        <template x-for="i in [1, 2, 3, 4]">
                            <span class="h-2 w-2 rounded-full transition-all duration-300"
                                  :class="step === i ? 'bg-indigo-600 w-4 dark:bg-indigo-500' : 'bg-slate-300 dark:bg-slate-600'"></span>
                        </template>
                    </div>

                    {{-- Pulsanti Azione --}}
                    <div class="flex gap-2">
                        <button type="button" x-show="step > 1" @click="step--" style="display: none;"
                                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 transition">
                            Indietro
                        </button>

                        <button type="button" x-show="step < 4" @click="step++"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 transition shadow-sm">
                            Avanti
                        </button>

                        <button type="button" x-show="step === 4" wire:click="finishTutorial" style="display: none;"
                                class="rounded-lg bg-green-600 px-4 py-2 text-xs font-semibold text-white hover:bg-green-700 dark:bg-green-500 dark:hover:bg-green-600 transition shadow-sm">
                            Inizia Subito!
                        </button>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>  
