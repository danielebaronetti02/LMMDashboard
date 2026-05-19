<?php

use App\Models\UploadedDatabase;
use App\Models\ImportedStudent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

// 1. RECUPERO DEL DATABASE
// Cerca l'ultimo database caricato e "attivo" dall'utente attualmente loggato.
$uploadedDatabase = UploadedDatabase::where('user_id', Auth::id())
    ->where('is_active', true)
    ->latest() // Prende il più recente
    ->first(); // Restituisce un singolo record (o null se non c'è)

// 2. CONTROLLO ESISTENZA FISICA
// Verifica se il file .db esiste fisicamente sul server (nella cartella storage).
// Previene errori nel caso in cui il record esista nel DB ma il file sia stato cancellato per sbaglio.
$databaseFileExists = $uploadedDatabase
    ? Storage::exists($uploadedDatabase->stored_path)
    : false;

// 3. STATO DI VALIDITÀ
// Il database è "valido" solo se esiste il record E il file fisico sul disco.
$hasValidDatabase = $uploadedDatabase && $databaseFileExists;

// 4. CONTEGGIO STUDENTI
// Se c'è un database valido, conta quanti studenti sono stati importati per quel database.
// Altrimenti imposta il conteggio a 0.
$studentsCount = $hasValidDatabase
    ? ImportedStudent::where('uploaded_database_id', $uploadedDatabase->id)->count()
    : 0;

?>

{{-- Richiama il layout principale (app.blade.php) e imposta il titolo della pagina --}}
<x-layouts::app :title="__('Dashboard')">

    {{--
        BOTTONE CAMBIO TEMA (MODALITÀ NOTTE/GIORNO)
        Ha un design "Glassmorphism" (sfondo traslucido e sfocatura) per rimanere
        sempre visibile ma non invasivo mentre si scorre la pagina.
    --}}
    <button
        id="theme-toggle"
        type="button"
        onclick="toggleTheme()"
        class="group fixed right-48 top-4 z-50 inline-flex items-center gap-2.5 rounded-full border border-slate-200/80 bg-white/80 px-4 py-2 text-sm font-medium text-slate-600 shadow-sm ring-1 ring-slate-900/5 backdrop-blur-md transition-all duration-300 hover:scale-105 hover:bg-white hover:text-blue-600 hover:shadow-md dark:border-slate-700/50 dark:bg-slate-800/80 dark:text-slate-300 dark:ring-white/5 dark:hover:bg-slate-800 dark:hover:text-blue-400"
    >
        <span id="theme-icon" class="text-base leading-none transition-transform duration-300 group-hover:rotate-12">🌙</span>
        <span id="theme-label" class="tracking-wide">Modalità Notte</span>
    </button>

    {{-- Contenitore principale della pagina con margini laterali (px-6) --}}
    <div class="min-h-full w-full px-6 py-4">

        {{-- === HEADER DELLA DASHBOARD === --}}
        <div class="relative mb-8 flex items-center justify-center">

            {{-- 1. Zona Sinistra: Pulsante per ricaricare il database --}}
            <div class="absolute left-0 top-0">
                {{-- Usa il tag <details> nativo HTML per creare un menu a tendina senza Javascript aggiuntivo --}}
                <details class="relative">
                    <summary class="cursor-pointer list-none rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-700 dark:bg-blue-600 dark:hover:bg-blue-500">
                        {{ $hasValidDatabase ? 'Ricarica webui.db' : 'Carica webui.db' }}
                    </summary>

                    {{-- Quando si clicca, compare il componente Livewire di upload --}}
                    <div class="absolute left-0 z-50 mt-3 w-[520px]">
                        <livewire:database-uploader :replace-mode="$hasValidDatabase" />
                    </div>
                </details>
            </div>

            {{-- 2. Zona Centrale: Titolo --}}
            <h1 class="text-3xl font-bold text-slate-900 dark:text-slate-100">
                Dashboard utenti
            </h1>

            {{-- 3. Zona Destra: Info utente loggato e Menu Profilo --}}
            <div class="absolute right-0 top-0 flex items-center gap-3">

                {{-- Nome dell'utente --}}
                <div class="text-right">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Utente loggato
                    </p>
                    <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                        {{ auth()->user()->name }}
                    </p>
                </div>

                {{-- Menu a tendina profilo (Avatar) --}}
                <details class="relative">
                    <summary class="flex cursor-pointer list-none items-center justify-center rounded-full border border-slate-300 bg-white p-2 shadow-sm transition hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:hover:bg-slate-700/50">
                        {{-- Icona dell'utente generica in SVG --}}
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-7 w-7 text-slate-700 dark:text-slate-200"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                            stroke-width="1.8"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 20.25a7.5 7.5 0 0115 0" />
                        </svg>
                    </summary>

                    {{-- Contenuto del menu a tendina --}}
                    <div class="absolute right-0 z-50 mt-3 w-56 rounded-xl border border-slate-200 bg-white p-3 shadow-lg dark:border-slate-700 dark:bg-slate-800">
                        <div class="mb-3 border-b border-slate-200 pb-3 dark:border-slate-700">
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                {{ auth()->user()->name }}
                            </p>
                            <p class="truncate text-xs text-slate-500 dark:text-slate-400">
                                {{ auth()->user()->email }}
                            </p>
                        </div>

                        <div class="block cursor-not-allowed rounded-lg px-3 py-2 text-sm text-slate-400 dark:text-slate-500">
                            Impostazioni
                        </div>

                        {{-- Tasto per uscire (Logout) --}}
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="mt-1 w-full rounded-lg px-3 py-2 text-left text-sm text-red-600 transition hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/30"
                            >
                                Logout
                            </button>
                        </form>
                    </div>
                </details>
            </div>
        </div>

        {{-- === CONTENUTO DINAMICO === --}}

        {{-- SCENARIO A: L'utente non ha ancora caricato il database --}}
        @if (! $hasValidDatabase)
            <div class="mt-16 flex justify-center">
                <div class="w-full max-w-2xl">

                    {{-- Banner di avviso giallo --}}
                    <div class="mb-6 rounded-xl border border-yellow-200 bg-yellow-50 p-5 text-yellow-900 dark:border-yellow-700/50 dark:bg-yellow-900/20 dark:text-yellow-300">
                        <h2 class="text-lg font-bold">
                            Nessun file webui.db presente
                        </h2>

                        <p class="mt-2 text-sm">
                            Per usare la dashboard devi prima caricare il file <strong class="dark:text-yellow-100">webui.db</strong>.
                            Senza questo file non è possibile visualizzare utenti, chat e conversazioni.
                        </p>
                    </div>

                    {{-- Mostra il box per caricare il file direttamente al centro pagina --}}
                    <livewire:database-uploader />
                </div>
            </div>

        {{-- SCENARIO B: Il database esiste ed è valido --}}
        @else

            {{-- Griglia superiore con le 3 statistiche principali --}}
            <div class="mb-6 grid gap-4 md:grid-cols-3">
                {{-- Nome del file caricato --}}
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        Database attivo
                    </p>
                    <p class="mt-2 font-semibold text-slate-900 dark:text-slate-100">
                        {{ $uploadedDatabase->original_name }}
                    </p>
                </div>

                {{-- Numero totale degli studenti estratti dal file --}}
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        Utenti importati
                    </p>
                    <p class="mt-2 text-3xl font-bold text-slate-900 dark:text-slate-100">
                        {{ $studentsCount }}
                    </p>
                </div>

                {{-- Data e ora in cui l'utente ha caricato il database attuale --}}
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        Ultimo caricamento
                    </p>
                    <p class="mt-2 font-semibold text-slate-900 dark:text-slate-100">
                        {{ $uploadedDatabase->created_at->format('d/m/Y H:i') }}
                    </p>
                </div>
            </div>

            {{-- Include il componente Livewire che stampa e gestisce la tabella degli studenti --}}
            <livewire:imported-students-table :uploaded-database-id="$uploadedDatabase->id" />

        @endif

    </div>
</x-layouts::app>
