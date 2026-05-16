<?php

use App\Models\UploadedDatabase;
use App\Models\ImportedStudent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

$uploadedDatabase = UploadedDatabase::where('user_id', Auth::id())
    ->where('is_active', true)
    ->latest()
    ->first();

$databaseFileExists = $uploadedDatabase
    ? Storage::exists($uploadedDatabase->stored_path)
    : false;

$hasValidDatabase = $uploadedDatabase && $databaseFileExists;

$studentsCount = $hasValidDatabase
    ? ImportedStudent::where('uploaded_database_id', $uploadedDatabase->id)->count()
    : 0;

?>

<x-layouts::app :title="__('Dashboard')">
    <div class="min-h-full w-full px-6 py-4">

        {{-- Header --}}
        <div class="relative mb-8 flex items-center justify-center">

            {{-- Pulsante upload/ricarica SEMPRE presente --}}
            <div class="absolute left-0 top-0">
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700">
                        {{ $hasValidDatabase ? 'Ricarica webui.db' : 'Carica webui.db' }}
                    </summary>

                    <div class="absolute left-0 z-50 mt-3 w-[520px]">
                        <livewire:database-uploader :replace-mode="$hasValidDatabase" />
                    </div>
                </details>
            </div>

            {{-- Titolo centrale --}}
            <h1 class="text-3xl font-bold text-neutral-900 dark:text-neutral-100">
                Dashboard utenti
            </h1>

            {{-- Utente loggato + profilo --}}
            <div class="absolute right-0 top-0 flex items-center gap-3">
                <div class="text-right">
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Utente loggato
                    </p>

                    <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">
                        {{ auth()->user()->name }}
                    </p>
                </div>

                <details class="relative">
                    <summary class="flex cursor-pointer list-none items-center justify-center rounded-full border border-neutral-300 bg-white p-2 shadow-sm transition hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-900 dark:hover:bg-neutral-800">
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-7 w-7 text-neutral-700 dark:text-neutral-200"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.8"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 20.25a7.5 7.5 0 0115 0" />
                        </svg>
                    </summary>

                    <div class="absolute right-0 z-50 mt-3 w-56 rounded-xl border border-neutral-200 bg-white p-3 shadow-lg dark:border-neutral-700 dark:bg-neutral-900">
                        <div class="mb-3 border-b border-neutral-200 pb-3 dark:border-neutral-700">
                            <p class="text-sm font-semibold text-neutral-900 dark:text-neutral-100">
                                {{ auth()->user()->name }}
                            </p>

                            <p class="truncate text-xs text-neutral-500 dark:text-neutral-400">
                                {{ auth()->user()->email }}
                            </p>
                        </div>

                        <div class="block cursor-not-allowed rounded-lg px-3 py-2 text-sm text-neutral-400 dark:text-neutral-500">
                            Impostazioni
                        </div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <button
                                type="submit"
                                class="mt-1 w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 transition hover:bg-red-50 dark:hover:bg-red-950/30"
                            >
                                Logout
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        {{-- Caso: database NON presente --}}
        @if (! $hasValidDatabase)
            <div class="mt-16 flex justify-center">
                <div class="w-full max-w-2xl">
                    <div class="mb-6 rounded-xl border border-yellow-200 bg-yellow-50 p-5 text-yellow-900 dark:border-yellow-800 dark:bg-yellow-950/40 dark:text-yellow-200">
                        <h2 class="text-lg font-bold">
                            Nessun file webui.db presente
                        </h2>

                        <p class="mt-2 text-sm">
                            Per usare la dashboard devi prima caricare il file <strong>webui.db</strong>.
                            Senza questo file non è possibile visualizzare utenti, chat e conversazioni.
                        </p>
                    </div>

                    <livewire:database-uploader />
                </div>
            </div>
        @else

            {{-- Statistiche principali --}}
            <div class="mb-6 grid gap-4 md:grid-cols-3">
                <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">
                        Database attivo
                    </p>

                    <p class="mt-2 font-semibold text-neutral-900 dark:text-neutral-100">
                        {{ $uploadedDatabase->original_name }}
                    </p>
                </div>

                <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">
                        Utenti importati
                    </p>

                    <p class="mt-2 text-3xl font-bold text-neutral-900 dark:text-neutral-100">
                        {{ $studentsCount }}
                    </p>
                </div>

                <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
                    <p class="text-sm text-neutral-500 dark:text-neutral-400">
                        Ultimo caricamento
                    </p>

                    <p class="mt-2 font-semibold text-neutral-900 dark:text-neutral-100">
                        {{ $uploadedDatabase->created_at->format('d/m/Y H:i') }}
                    </p>
                </div>
            </div>

            {{-- Tabella utenti --}}
            <livewire:imported-students-table :uploaded-database-id="$uploadedDatabase->id" />

        @endif

    </div>
</x-layouts::app>
