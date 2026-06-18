<x-layouts::app :title="__('Le mie Sperimentazioni')">

    {{-- BOTTONE CAMBIO TEMA (Come sempre) --}}
    <button
        id="theme-toggle"
        type="button"
        onclick="toggleTheme()"
        class="group fixed right-48 top-4 z-50 inline-flex items-center gap-2.5 rounded-full border border-slate-200/80 bg-white/80 px-4 py-2 text-sm font-medium text-slate-600 shadow-sm ring-1 ring-slate-900/5 backdrop-blur-md transition-all duration-300 hover:scale-105 hover:bg-white hover:text-blue-600 hover:shadow-md dark:border-slate-700/50 dark:bg-slate-800/80 dark:text-slate-300 dark:ring-white/5 dark:hover:bg-slate-800 dark:hover:text-blue-400"
    >
        <span id="theme-icon" class="text-base leading-none transition-transform duration-300 group-hover:rotate-12">🌙</span>
        <span id="theme-label" class="tracking-wide">Modalità Notte</span>
    </button>

    <div class="min-h-full w-full px-6 py-4">

        {{-- HEADER E LOGOUT --}}
        <div class="relative mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-slate-100">
                    Sperimentazioni
                </h1>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    Gestisci le tue sperimentazioni o accedi a quelle condivise con te.
                </p>
            </div>

            {{-- Menu Profilo & Logout --}}
            <div class="flex items-center gap-3 border-l border-slate-300 pl-4 dark:border-slate-600">
                <div class="text-right">
                    <p class="text-xs text-slate-500 dark:text-slate-400">Docente</p>
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ auth()->user()->name }}</p>
                </div>
                <details class="relative">
                    <summary class="flex cursor-pointer list-none items-center justify-center rounded-full border border-slate-300 bg-white p-2 shadow-sm transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:hover:bg-slate-700/50">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7 text-slate-700 dark:text-slate-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 20.25a7.5 7.5 0 0115 0" />
                        </svg>
                    </summary>
                    <div class="absolute right-0 z-50 mt-3 w-48 rounded-xl border border-slate-200 bg-white p-2 shadow-lg dark:border-slate-700 dark:bg-slate-800">
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/30">
                                Logout
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        {{-- Banner di successo --}}
        @if(session('success'))
            <div class="mb-6 rounded-lg bg-green-100 p-4 text-sm font-semibold text-green-800 dark:bg-green-900/50 dark:text-green-300">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 items-start gap-8 lg:grid-cols-3">

            {{-- COLONNA SINISTRA: FORM CREAZIONE NUOVA SPERIMENTAZIONE --}}
            <div class="lg:col-span-1">
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <h2 class="mb-4 text-lg font-bold text-slate-900 dark:text-slate-100">Crea nuova Sperimentazione</h2>

                    <form action="{{ route('sperimentazioni.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Titolo</label>
                            <input type="text" name="titolo" required placeholder="Es. Sperimentazione Analisi Requisiti" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100">
                            @error('titolo') <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">Descrizione (Opzionale)</label>
                            <textarea name="descrizione" rows="3" placeholder="Breve descrizione..." class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"></textarea>
                            @error('descrizione') <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>

                        <button type="submit" class="w-full rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 dark:bg-blue-600 dark:hover:bg-blue-500">
                            Crea Sperimentazione
                        </button>
                    </form>
                </div>
            </div>

            {{-- COLONNA DESTRA: LISTA DELLE SPERIMENTAZIONI --}}
            <div class="space-y-8 lg:col-span-2">

                {{-- LE MIE SPERIMENTAZIONI (Qui DEVE esserci il tasto Elimina!) --}}
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <h2 class="mb-4 text-xl font-bold text-slate-900 dark:text-slate-100">Create da Me</h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @forelse ($sperimentazioniCreate as $sperimentazione)
                            <div class="rounded-xl border border-slate-200 p-4 transition hover:border-blue-500 hover:shadow-sm dark:border-slate-700 dark:hover:border-blue-500">
                                <h3 class="font-bold text-slate-900 dark:text-slate-100">{{ $sperimentazione->titolo }}</h3>
                                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 line-clamp-2">
                                    {{ $sperimentazione->descrizione ?? 'Nessuna descrizione.' }}
                                </p>
                                <div class="mt-4 flex items-center justify-between">
                                    <span class="text-xs text-slate-400 dark:text-slate-500">{{ $sperimentazione->created_at->format('d/m/Y') }}</span>

                                    <div class="flex items-center gap-2">
                                        {{-- TASTO ELIMINA CORRETTO --}}
                                        <form action="{{ route('sperimentazioni.destroy', $sperimentazione) }}" method="POST" onsubmit="return confirm('Sei sicuro di voler eliminare definitivamente questa sperimentazione e tutti i dati al suo interno? L\'azione è irreversibile.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-md bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-100 dark:bg-red-900/30 dark:text-red-400 dark:hover:bg-red-500/30">
                                                Elimina
                                            </button>
                                        </form>

                                        {{-- Tasto Apri --}}
                                        <a href="{{ route('sperimentazioni.show', $sperimentazione) }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-slate-700/50 dark:text-slate-300 dark:hover:bg-slate-700">
                                            Apri &rarr;
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="col-span-full py-4 text-center text-sm text-slate-500 dark:text-slate-400">Non hai ancora creato nessuna sperimentazione.</p>
                        @endforelse
                    </div>
                </div>

                {{-- SPERIMENTAZIONI CONDIVISE CON ME (Qui il tasto elimina NON ci deve essere!) --}}
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <h2 class="mb-4 text-xl font-bold text-slate-900 dark:text-slate-100">Condivise con Me</h2>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @forelse ($sperimentazioniCondivise as $sperimentazione)
                            <div class="rounded-xl border border-slate-200 p-4 transition hover:border-purple-500 hover:shadow-sm dark:border-slate-700 dark:hover:border-purple-500">
                                <h3 class="font-bold text-slate-900 dark:text-slate-100">{{ $sperimentazione->titolo }}</h3>
                                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 line-clamp-2">
                                    {{ $sperimentazione->descrizione ?? 'Nessuna descrizione.' }}
                                </p>
                                <div class="mt-4 flex items-center justify-between">
                                    <span class="text-xs text-slate-400 dark:text-slate-500">{{ $sperimentazione->created_at->format('d/m/Y') }}</span>

                                    <div class="flex items-center gap-2">
                                        {{-- Tasto Apri (L'UNICO permesso qui) --}}
                                        <a href="{{ route('sperimentazioni.show', $sperimentazione) }}" class="rounded-md bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-slate-700/50 dark:text-slate-300 dark:hover:bg-slate-700">
                                            Apri &rarr;
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="col-span-full py-4 text-center text-sm text-slate-500 dark:text-slate-400">Nessuna sperimentazione condivisa con te al momento.</p>
                        @endforelse
                    </div>
                </div>

            </div>
        </div>
    </div>
</x-layouts::app>
