<x-layouts::app :title="__('Pannello Amministratore')">

    <div class="min-h-full w-full px-6 pb-4">

        {{-- HEADER STICKY E LOGOUT (Rimane fisso in alto quando scorri la pagina) --}}
        <div class="sticky top-0 z-40 -mx-6 mb-8 flex flex-col gap-4 border-b border-slate-200 bg-slate-100/90 px-6 py-4 backdrop-blur-md transition-colors sm:flex-row sm:items-center sm:justify-between dark:border-slate-700/50 dark:bg-slate-900/90">

            {{-- TITOLO A SINISTRA --}}
            <div>
                <h1 class="text-3xl font-bold text-slate-900 dark:text-slate-100">
                    Pannello di Amministrazione
                </h1>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    Gestisci le iscrizioni e gli account del sistema.
                </p>
            </div>

            {{-- GRUPPO BOTTONI A DESTRA (In fila grazie a Flexbox e gap-4) --}}
            <div class="flex flex-wrap items-center gap-4">

                {{-- 1. Pulsante Crea Utente --}}
                <a href="{{ route('admin.users.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 dark:bg-blue-600 dark:hover:bg-blue-500">
                    Crea Utente
                </a>

                {{-- 2. Pulsante Cambio Tema --}}
                <button
                    id="theme-toggle"
                    type="button"
                    onclick="toggleTheme()"
                    class="group inline-flex items-center gap-2.5 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700/50"
                >
                    <span id="theme-icon" class="text-base leading-none transition-transform duration-300 group-hover:rotate-12">🌙</span>
                    <span id="theme-label" class="hidden sm:inline">Modalità Notte</span>
                </button>

                {{-- 3. Menu Profilo & Logout (Separato da una barretta verticale) --}}
                <div class="ml-2 flex items-center gap-3 border-l border-slate-300 pl-4 dark:border-slate-600">
                    <div class="hidden text-right md:block">
                        <p class="text-xs font-bold text-red-500 dark:text-red-400">Admin</p>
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
        </div>

        {{-- Banner Messaggi --}}
        @if(session('success'))
            <div class="mb-6 rounded-lg bg-green-100 p-4 text-sm font-semibold text-green-800 dark:bg-green-900/50 dark:text-green-300">
                {{ session('success') }}
            </div>
        @endif

        {{-- TABELLA DOCENTI --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <h2 class="mb-4 text-xl font-bold text-slate-900 dark:text-slate-100">Elenco Docenti</h2>

            <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
                <table class="min-w-full text-left text-sm">
                    <thead class="bg-slate-50 text-xs uppercase text-slate-600 dark:bg-slate-900/50 dark:text-slate-300">
                        <tr>
                            <th class="px-4 py-3">Nome</th>
                            <th class="px-4 py-3">Email</th>
                            <th class="px-4 py-3">Data Iscrizione</th>
                            <th class="px-4 py-3">Stato</th>
                            <th class="px-4 py-3 text-right">Azioni</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                        @forelse ($docenti as $docente)
                            <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-700/50">
                                <td class="px-4 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $docente->name }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $docente->email }}</td>
                                <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $docente->created_at->format('d/m/Y') }}</td>
                                <td class="px-4 py-3">
                                    @if ($docente->is_approved)
                                        <span class="inline-block whitespace-nowrap rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/50 dark:text-green-300">Approvato</span>
                                    @else
                                        <span class="inline-block whitespace-nowrap rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300">In attesa</span>
                                    @endif
                                </td>

                                <td class="px-4 py-3 text-right">
                                    <div class="flex items-center justify-end gap-2">

                                        @if (! $docente->is_approved)
                                            <form action="{{ route('admin.users.approve', $docente) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg bg-green-100 px-3 py-1.5 text-xs font-semibold text-green-700 transition hover:bg-green-200 dark:bg-green-900/50 dark:text-green-300 dark:hover:bg-green-900">Accetta</button>
                                            </form>
                                        @else
                                            <form action="{{ route('admin.users.revoke', $docente) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg bg-yellow-100 px-3 py-1.5 text-xs font-semibold text-yellow-800 transition hover:bg-yellow-200 dark:bg-yellow-900/50 dark:text-yellow-300 dark:hover:bg-yellow-900">Sospendi</button>
                                            </form>
                                        @endif

                                        <form action="{{ route('admin.users.destroy', $docente) }}" method="POST" onsubmit="return confirm('Sei sicuro di voler eliminare definitivamente questo docente?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="rounded-lg bg-red-100 px-3 py-1.5 text-xs font-semibold text-red-700 transition hover:bg-red-200 dark:bg-red-900/50 dark:text-red-300 dark:hover:bg-red-900">Elimina</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">Nessun docente registrato al momento.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>
