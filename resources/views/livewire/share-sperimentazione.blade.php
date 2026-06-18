<div>
    {{-- Barra di ricerca --}}
    <div class="relative mb-4">
        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
            <svg class="h-5 w-5 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd" />
            </svg>
        </div>
        {{-- "wire:model.live" aggiorna la tabella istantaneamente mentre scrivi! --}}
        <input wire:model.live.debounce.300ms="search" type="text" class="block w-full rounded-lg border-0 py-2.5 pl-10 text-gray-900 ring-1 ring-inset ring-gray-300 placeholder:text-gray-400 focus:ring-2 focus:ring-inset focus:ring-indigo-600 sm:text-sm sm:leading-6 dark:bg-slate-900 dark:text-white dark:ring-slate-700" placeholder="Cerca docente per nome o email...">
    </div>

    {{-- Tabella Utenti --}}
    <div class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-800">
        <ul role="list" class="divide-y divide-gray-200 dark:divide-slate-700">
            @forelse ($users as $user)
                @php
                    $isShared = in_array($user->id, $sharedUserIds);
                @endphp
                <li class="flex items-center justify-between px-4 py-3 hover:bg-gray-50 dark:hover:bg-slate-700/50 transition">
                    <div class="flex flex-col">
                        <span class="text-sm font-medium text-gray-900 dark:text-white">{{ $user->name }}</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400">{{ $user->email }}</span>
                    </div>

                    {{-- Bottone Aggiungi/Rimuovi --}}
                    <button wire:click="toggleShare({{ $user->id }})"
                            class="rounded-md px-3 py-1.5 text-xs font-semibold shadow-sm transition
                            {{ $isShared
                                ? 'bg-red-50 text-red-600 hover:bg-red-100 ring-1 ring-inset ring-red-600/20 dark:bg-red-900/30 dark:text-red-400 dark:ring-red-500/30'
                                : 'bg-indigo-50 text-indigo-600 hover:bg-indigo-100 ring-1 ring-inset ring-indigo-600/20 dark:bg-indigo-900/30 dark:text-indigo-400 dark:ring-indigo-500/30'
                            }}">
                        {{ $isShared ? 'Rimuovi accesso' : 'Condividi' }}
                    </button>
                </li>
            @empty
                <li class="px-4 py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                    Nessun docente trovato.
                </li>
            @endforelse
        </ul>
    </div>

    {{-- Paginazione di Laravel --}}
    <div class="mt-4">
        {{ $users->links() }}
    </div>
</div>
