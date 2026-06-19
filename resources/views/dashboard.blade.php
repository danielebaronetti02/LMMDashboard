<x-layouts::app :title="$sperimentazione->titolo">

    <div x-data="{ isShareModalOpen: false }" class="relative">

        <div class="min-h-full w-full px-6 pb-4">

            {{-- HEADER STICKY: Si "incolla" in alto quando scorri la pagina --}}
            <div class="sticky top-0 z-40 -mx-6 mb-8 flex items-center justify-between border-b border-slate-200 bg-slate-100/90 px-6 py-6 backdrop-blur-md transition-colors dark:border-slate-700/50 dark:bg-slate-900/90">
                <div>
                    <h1 class="text-3xl font-bold text-slate-900 dark:text-slate-100">
                        {{ $sperimentazione->titolo }}
                    </h1>
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                        {{ $sperimentazione->descrizione ?? 'Gestisci i dati di questa sperimentazione.' }}
                    </p>
                </div>

                {{-- GRUPPO BOTTONI ALLINEATI --}}
                <div class="flex items-center gap-4">

                    {{-- 1. BOTTONE CONDIVIDI --}}
                    @if ($sperimentazione->user_id === auth()->id())
                        <button @click="isShareModalOpen = true" type="button" class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                                <path d="M15 8a3 3 0 10-2.977-2.63l-4.94 2.47a3 3 0 100 4.319l4.94 2.47a3 3 0 10.895-1.789l-4.94-2.47a3.027 3.027 0 000-.74l4.94-2.47C13.456 7.68 14.19 8 15 8z" />
                            </svg>
                            Condividi
                        </button>
                    @endif

                    {{-- 2. BOTTONE SOSTITUISCI --}}
                    @if ($hasValidDatabase)
                        <details class="relative">
                            <summary class="cursor-pointer list-none rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 dark:bg-blue-600 dark:hover:bg-blue-500">
                                Sostituisci webui.db
                            </summary>

                            <div class="absolute right-0 z-50 mt-3 w-[520px]">
                                <livewire:database-uploader :sperimentazione-id="$sperimentazione->id" :replace-mode="true" />
                            </div>
                        </details>
                    @endif

                    {{-- 3. BOTTONE TEMA --}}
                    <button
                        id="theme-toggle"
                        type="button"
                        onclick="toggleTheme()"
                        class="group flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700/50"
                    >
                        <span id="theme-icon" class="text-base leading-none transition-transform duration-300 group-hover:rotate-12">🌙</span>
                        <span id="theme-label">Modalità Notte</span>
                    </button>

                    {{-- 4. BOTTONE TORNA INDIETRO --}}
                    <a href="{{ route('dashboard') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700/50">
                        &larr; Torna indietro
                    </a>
                </div>
            </div>

            @if (! $hasValidDatabase)
                <div class="mt-16 flex justify-center">
                    <div class="w-full max-w-2xl">
                        <div class="mb-6 rounded-xl border border-yellow-200 bg-yellow-50 p-5 text-yellow-900 dark:border-yellow-700/50 dark:bg-yellow-900/20 dark:text-yellow-300">
                            <h2 class="text-lg font-bold">Nessun file webui.db presente</h2>
                            <p class="mt-2 text-sm">
                                Per usare la dashboard devi prima caricare il file <strong class="dark:text-yellow-100">webui.db</strong>.
                            </p>
                        </div>

                        <livewire:database-uploader :sperimentazione-id="$sperimentazione->id" />
                    </div>
                </div>
            @else
                <div class="mb-6 grid gap-4 md:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                        <p class="text-sm text-slate-500 dark:text-slate-400">Database attivo</p>
                        <p class="mt-2 font-semibold text-slate-900 dark:text-slate-100">{{ $uploadedDatabase->original_name }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                        <p class="text-sm text-slate-500 dark:text-slate-400">Utenti importati</p>
                        <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-slate-100">{{ $studentsCount }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                        <p class="text-sm text-slate-500 dark:text-slate-400">Ultimo caricamento</p>
                        <p class="mt-2 font-semibold text-slate-900 dark:text-slate-100">{{ $uploadedDatabase->created_at->format('d/m/Y H:i') }}</p>
                    </div>
                </div>

                <livewire:imported-students-table :uploaded-database-id="$uploadedDatabase->id" />
            @endif

        </div>

        @if ($sperimentazione->user_id === auth()->id())
            <div x-show="isShareModalOpen" style="display: none;" class="relative z-50" aria-labelledby="modal-title" role="dialog" aria-modal="true">

                <div x-show="isShareModalOpen"
                     x-transition:enter="ease-out duration-300"
                     x-transition:enter-start="opacity-0"
                     x-transition:enter-end="opacity-100"
                     x-transition:leave="ease-in duration-200"
                     x-transition:leave-start="opacity-100"
                     x-transition:leave-end="opacity-0"
                     class="fixed inset-0 bg-gray-900/75 transition-opacity backdrop-blur-sm"></div>

                <div class="fixed inset-0 z-10 w-screen overflow-y-auto">
                    <div class="flex min-h-full items-end justify-center p-4 text-center sm:items-center sm:p-0">

                        <div x-show="isShareModalOpen"
                             @click.away="isShareModalOpen = false"
                             x-transition:enter="ease-out duration-300"
                             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave="ease-in duration-200"
                             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                             class="relative transform overflow-hidden rounded-xl bg-white text-left shadow-2xl transition-all sm:my-8 sm:w-full sm:max-w-lg dark:bg-slate-800 border border-slate-200 dark:border-slate-700">

                            <div class="px-4 pb-4 pt-5 sm:p-6 sm:pb-4">
                                <h3 class="text-xl font-bold leading-6 text-gray-900 dark:text-white" id="modal-title">
                                    Condividi Sperimentazione
                                </h3>
                                <div class="mt-2">
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        Invita altri docenti o ricercatori ad accedere ai dati.
                                    </p>

                                    <div class="mt-4">
                                        <livewire:share-sperimentazione :sperimentazione-id="$sperimentazione->id" />
                                    </div>
                                </div>
                            </div>

                            <div class="bg-gray-50 px-4 py-3 sm:flex sm:flex-row-reverse sm:px-6 dark:bg-slate-900/50">
                                <button @click="isShareModalOpen = false" type="button" class="mt-3 inline-flex w-full justify-center rounded-lg bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 sm:mt-0 sm:w-auto dark:bg-slate-800 dark:text-gray-300 dark:ring-gray-600 dark:hover:bg-slate-700 transition">
                                    Chiudi Finestra
                                </button>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        @endif

    </div>
</x-layouts::app>
