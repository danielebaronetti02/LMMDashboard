<div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">

    {{-- HEADER TABELLA E BARRA DI RICERCA --}}
    <div class="mb-6 flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                Utenti importati
            </h2>

            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Elenco degli studenti che hanno chattato con i modelli.
            </p>
        </div>

        <div class="w-full md:w-80">
            {{--
                wire:model.live.debounce.300ms:
                Collega questo campo alla variabile PHP $search.
            --}}
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cerca per nome o email..."
                class="w-full rounded-lg border border-slate-300 px-4 py-2 text-sm outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
            >
        </div>
    </div>

    {{-- LA TABELLA DEI DATI --}}
    <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700">
        <table class="min-w-full table-fixed text-left text-sm">

            {{-- Intestazioni delle colonne con i pulsanti per l'ordinamento --}}
            <thead class="bg-slate-50 text-xs uppercase text-slate-600 dark:bg-slate-900/50 dark:text-slate-300">
                <tr>
                    <th class="w-4/12 px-4 py-3">
                        {{-- Cliccando questo bottone si chiama la funzione sortBy('name') in PHP --}}
                        <button
                            type="button"
                            wire:click="sortBy('name')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600 dark:hover:text-blue-400"
                        >
                            Nome
                            {{-- Mostra una freccia in su o in giù se questa è la colonna attualmente ordinata --}}
                            @if ($sortField === 'name')
                                <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    </th>

                    <th class="w-4/12 px-4 py-3">
                        <button
                            type="button"
                            wire:click="sortBy('email')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600 dark:hover:text-blue-400"
                        >
                            Email
                            @if ($sortField === 'email')
                                <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    </th>

                    <th class="w-2/12 px-4 py-3">
                        <button
                            type="button"
                            wire:click="sortBy('chats_count')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600 dark:hover:text-blue-400"
                        >
                            Numero chat
                            @if ($sortField === 'chats_count')
                                <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    </th>

                    <th class="w-2/12 px-4 py-3">
                        <button
                            type="button"
                            wire:click="sortBy('completed_evaluations_count')"
                            class="flex items-center gap-1 font-semibold hover:text-blue-600 dark:hover:text-blue-400"
                        >
                            Chat valutate
                            @if ($sortField === 'completed_evaluations_count')
                                <span>{{ $sortDirection === 'asc' ? '↑' : '↓' }}</span>
                            @endif
                        </button>
                    </th>
                </tr>
            </thead>

            {{-- Corpo della tabella --}}
            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                {{-- Cicla gli studenti. Se l'array è vuoto salta alla sezione @empty --}}
                @forelse ($students as $student)
                    <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-700/50">

                        {{-- Colonna 1: Nome --}}
                        <td class="truncate px-4 py-3 font-medium">
                            <a
                                href="{{ route('students.chats', $student) }}"
                                class="text-slate-900 transition hover:text-blue-600 hover:underline dark:text-slate-100 dark:hover:text-blue-400"
                            >
                                {{ filled($student->name)
                                    ? $student->name
                                    : (filled($student->anonymous_id)
                                        ? $student->anonymous_id
                                        : (filled($student->email)
                                            ? str($student->email)->before('@')
                                            : '—')) }}
                            </a>
                        </td>

                        {{-- Colonna 2: Email --}}
                        <td class="truncate px-4 py-3">
                            <a
                                href="{{ route('students.chats', $student) }}"
                                class="text-slate-600 transition hover:text-blue-600 hover:underline dark:text-slate-300 dark:hover:text-blue-400"
                            >
                                {{ filled($student->email) ? $student->email : '—' }}
                            </a>
                        </td>

                        {{-- Colonna 3: Badge col Numero Totale di Chat --}}
                        <td class="px-4 py-3">
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-900/50 dark:text-blue-300">
                                {{ $student->chats_count }}
                            </span>
                        </td>

                        {{-- Colonna 4: Badge Rapporto Valutazioni --}}
                        <td class="px-4 py-3">
                            @php
                                $allEvaluated = $student->chats_count > 0
                                    && $student->completed_evaluations_count === $student->chats_count;
                            @endphp

                            <span
                                class="rounded-full px-3 py-1 text-xs font-semibold
                                    {{ $allEvaluated
                                        ? 'bg-green-50 text-green-700 dark:bg-green-900/50 dark:text-green-300'
                                        : 'bg-yellow-50 text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300'
                                    }}"
                            >
                                {{ $student->completed_evaluations_count }}/{{ $student->chats_count }}
                            </span>
                        </td>

                    </tr>
                @empty
                    {{-- Cosa mostrare se la ricerca o il database non restituiscono nessuno studente --}}
                    <tr>
                        <td colspan="4" class="px-4 py-8 text-center text-slate-500 dark:text-slate-400">
                            Nessun utente trovato.
                        </td>
                    </tr>
                @endforelse
            </tbody>

        </table>
    </div>

    {{-- SEZIONE PAGINAZIONE --}}
    <div class="mt-4">
        {{ $students->links() }}
    </div>
</div>
