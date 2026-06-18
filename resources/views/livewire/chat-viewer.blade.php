<div class="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">

    {{-- MESSAGGI DI SUCCESSO / ERRORE --}}
    @if (session()->has('success'))
        <div class="mb-6 rounded-lg bg-green-50 p-4 text-sm text-green-800 border border-green-200 dark:bg-green-900/30 dark:text-green-300 dark:border-green-800">
            {{ session('success') }}
        </div>
    @endif
    @if (session()->has('error'))
        <div class="mb-6 rounded-lg bg-red-50 p-4 text-sm text-red-800 border border-red-200 dark:bg-red-900/30 dark:text-red-300 dark:border-red-800">
            {{ session('error') }}
        </div>
    @endif

    {{-- INTESTAZIONE CHAT --}}
    <div class="mb-8 flex flex-col items-start justify-between gap-4 md:flex-row md:items-center rounded-xl bg-white p-6 shadow-sm border border-slate-200 dark:bg-slate-800 dark:border-slate-700">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">
                {{ $chat->title ?? 'Chat senza titolo' }}
            </h1>
            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                Studente: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $chat->student->name ?? 'Anonimo' }}</span>
                &bull; Modello: <span class="font-semibold text-slate-700 dark:text-slate-300">{{ $chat->model_name }}</span>
            </p>
        </div>

        <div class="flex gap-3">
            <a href="{{ route('sperimentazioni.show', $chat->student->uploadedDatabase->sperimentazione_id) }}" class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700 transition">
                &larr; Torna Indietro
            </a>
            <button wire:click="exportSelectedInteractions" class="inline-flex items-center rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 transition shadow-sm">
                Esporta Selezionati (JSON)
            </button>
        </div>
    </div>

    {{-- BARRA SELEZIONE MESSAGGI --}}
    <div class="mb-6 flex items-center justify-between rounded-lg border border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-slate-700 dark:bg-slate-800">
        <span class="text-sm font-medium text-slate-700 dark:text-slate-300">
            Spunta i messaggi per esportarli in JSON
        </span>
        <button wire:click="toggleSelectAll" class="text-sm text-indigo-600 hover:text-indigo-800 font-bold uppercase tracking-wider dark:text-indigo-400 dark:hover:text-indigo-300 transition">
            {{ $this->allMessagesSelected() ? 'Deseleziona Tutto' : 'Seleziona Tutto' }}
        </button>
    </div>

    {{-- AREA CHAT (Stile Messaggistica) --}}
    <div class="mb-12 space-y-6 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:p-6 shadow-inner dark:border-slate-700 dark:bg-slate-900/50">
        @foreach($messages as $message)
            @php
                $isUser = $message->role === 'user';
            @endphp

            {{-- Contenitore che spinge a destra o a sinistra --}}
            <div class="flex {{ $isUser ? 'justify-end' : 'justify-start' }}">

                {{-- Bolla del messaggio --}}
                <div class="relative w-full max-w-3xl rounded-2xl px-5 py-4 shadow-sm border
                            {{ $isUser
                                ? 'bg-blue-50 border-blue-200 rounded-tr-sm dark:bg-blue-900/40 dark:border-blue-800'
                                : 'bg-white border-slate-200 rounded-tl-sm dark:bg-slate-800 dark:border-slate-600' }}">

                    {{-- Intestazione bolla (Checkbox + Mittente + Ora) --}}
                    <div class="mb-3 flex items-center justify-between border-b pb-2 {{ $isUser ? 'border-blue-200/50 dark:border-blue-700/50' : 'border-slate-100 dark:border-slate-700' }}">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" wire:model="selectedMessages" value="{{ $message->id }}" class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-600 dark:border-slate-600 dark:bg-slate-700">
                            <span class="text-xs font-bold uppercase tracking-wider {{ $isUser ? 'text-blue-700 dark:text-blue-300' : 'text-slate-600 dark:text-slate-300' }}">
                                {{ $isUser ? 'Studente' : 'LLM' }}
                            </span>
                        </div>
                        <span class="text-xs text-slate-400 dark:text-slate-500">
                            {{ $message->sent_at ? \Carbon\Carbon::parse($message->sent_at)->format('H:i:s') : '' }}
                        </span>
                    </div>

                    {{-- Testo del messaggio --}}
                    <div class="prose prose-sm max-w-none text-slate-800 dark:prose-invert dark:text-slate-200">
                        {!! nl2br(e($message->content)) !!}
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- SEZIONE VALUTAZIONI (IN BASSO) --}}
    <div class="grid grid-cols-1 gap-8 md:grid-cols-2">

        {{-- 1. LA TUA VALUTAZIONE --}}
        <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-md dark:border-slate-700 dark:bg-slate-800">
            <div class="mb-6 border-b border-slate-100 pb-4 dark:border-slate-700">
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">
                    La tua Valutazione
                </h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Modifica i punteggi e salva per aggiornare.</p>
            </div>

            <form wire:submit="saveEvaluation" class="space-y-5">
                {{-- I TRE VOTI CON I TOOLTIP E ALLINEAMENTO CORRETTO --}}
                <div class="grid grid-cols-3 gap-3 sm:gap-4">

                    {{-- SOFT SKILLS --}}
                    <div class="flex flex-col justify-end h-full">
                        <div class="relative flex items-center gap-1 mb-2" x-data="{ showInfo: false }">
                            <label class="block text-[10px] xl:text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 whitespace-nowrap">Soft Skills (0-30)</label>

                            <button type="button"
                                    @mouseenter="showInfo = true"
                                    @mouseleave="showInfo = false"
                                    @focus="showInfo = true"
                                    @blur="showInfo = false"
                                    class="text-slate-400 hover:text-indigo-500 transition focus:outline-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>

                            <div x-show="showInfo" x-transition style="display: none;"
                                 class="absolute bottom-full left-0 mb-2 w-48 rounded-lg bg-slate-800 p-2 text-xs font-normal normal-case tracking-normal text-white shadow-xl dark:bg-slate-600 z-10 pointer-events-none">
                                Valuta l'empatia, la chiarezza comunicativa, l'ascolto attivo e la capacità di gestire le emozioni o le ambiguità dello stakeholder.
                                <div class="absolute left-4 top-full -mt-1 h-2 w-2 rotate-45 bg-slate-800 dark:bg-slate-600"></div>
                            </div>
                        </div>

                        <input type="number" wire:model="softSkillsScore" min="0" max="30"{{ $evaluationSaved ? 'disabled' : '' }}
                               class="w-full rounded-lg border border-slate-300 px-2 py-2 text-center text-lg font-bold transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:disabled:bg-slate-800 dark:disabled:text-slate-500">
                        @error('softSkillsScore') <span class="mt-1 text-[10px] text-red-500">{{ $message }}</span> @enderror
                    </div>

                    {{-- HARD SKILLS --}}
                    <div class="flex flex-col justify-end h-full">
                        <div class="relative flex items-center gap-1 mb-2" x-data="{ showInfo: false }">
                            <label class="block text-[10px] xl:text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 whitespace-nowrap">Hard Skills (0-30)</label>

                            <button type="button"
                                    @mouseenter="showInfo = true"
                                    @mouseleave="showInfo = false"
                                    @focus="showInfo = true"
                                    @blur="showInfo = false"
                                    class="text-slate-400 hover:text-indigo-500 transition focus:outline-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>

                            <div x-show="showInfo" x-transition style="display: none;"
                                 class="absolute bottom-full left-0 mb-2 w-48 rounded-lg bg-slate-800 p-2 text-xs font-normal normal-case tracking-normal text-white shadow-xl dark:bg-slate-600 z-10 pointer-events-none">
                                Valuta la competenza tecnica, l'estrazione corretta dei requisiti funzionali/non funzionali e la validità delle soluzioni architetturali proposte.
                                <div class="absolute left-4 top-full -mt-1 h-2 w-2 rotate-45 bg-slate-800 dark:bg-slate-600"></div>
                            </div>
                        </div>

                        <input type="number" wire:model="hardSkillsScore" min="0" max="30" {{ $evaluationSaved ? 'disabled' : '' }}
                               class="w-full rounded-lg border border-slate-300 px-2 py-2 text-center text-lg font-bold transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:disabled:bg-slate-800 dark:disabled:text-slate-500">
                        @error('hardSkillsScore') <span class="mt-1 text-[10px] text-red-500">{{ $message }}</span> @enderror
                    </div>

                    {{-- PROMPT --}}
                    <div class="flex flex-col justify-end h-full">
                        <div class="relative flex items-center gap-1 mb-2" x-data="{ showInfo: false }">
                            <label class="block text-[10px] xl:text-xs font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400 whitespace-nowrap">Prompt (0-30)</label>

                            <button type="button"
                                    @mouseenter="showInfo = true"
                                    @mouseleave="showInfo = false"
                                    @focus="showInfo = true"
                                    @blur="showInfo = false"
                                    class="text-slate-400 hover:text-indigo-500 transition focus:outline-none">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </button>

                            <div x-show="showInfo" x-transition style="display: none;"
                                 class="absolute bottom-full right-0 md:left-0 mb-2 w-48 rounded-lg bg-slate-800 p-2 text-xs font-normal normal-case tracking-normal text-white shadow-xl dark:bg-slate-600 z-10 pointer-events-none">
                                Valuta l'efficacia, la precisione e la strutturazione tecnica dei prompt utilizzati dallo studente per guidare il modello linguistico.
                                <div class="absolute right-4 md:left-4 top-full -mt-1 h-2 w-2 rotate-45 bg-slate-800 dark:bg-slate-600"></div>
                            </div>
                        </div>

                        <input type="number" wire:model="promptScore" min="0" max="30" {{ $evaluationSaved ? 'disabled' : '' }}
                               class="w-full rounded-lg border border-slate-300 px-2 py-2 text-center text-lg font-bold transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:disabled:bg-slate-800 dark:disabled:text-slate-500">
                        @error('promptScore') <span class="mt-1 text-[10px] text-red-500">{{ $message }}</span> @enderror
                    </div>
                </div>

                {{-- FEEDBACK TESTUALE DOCENTE --}}
                <div>
                    <label class="mb-1 block text-sm font-bold text-slate-700 dark:text-slate-300">Feedback / Note</label>
                    <textarea wire:model="teacherFeedback" rows="4" {{ $evaluationSaved ? 'disabled' : '' }}
                              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 disabled:bg-slate-100 disabled:text-slate-400 disabled:cursor-not-allowed dark:border-slate-600 dark:bg-slate-900 dark:text-white dark:disabled:bg-slate-800 dark:disabled:text-slate-500"></textarea>
                    @error('teacherFeedback') <span class="text-xs text-red-500">{{ $message }}</span> @enderror
                </div>

                {{-- TASTI DI SALVATAGGIO E SCARICAMENTO PDF --}}
                <div class="pt-2 flex flex-col gap-3">
                    @if(!$evaluationSaved)
                        <button type="submit" class="w-full rounded-lg bg-green-600 px-4 py-3 text-sm font-bold uppercase tracking-wider text-white shadow-sm transition hover:bg-green-700 dark:bg-green-500 dark:hover:bg-green-600">
                            Salva Valutazione Definitiva
                        </button>
                    @else
                        <div class="rounded-lg bg-slate-50 p-3 text-center text-sm font-medium text-slate-600 border border-slate-200 dark:bg-slate-800/50 dark:text-slate-400 dark:border-slate-700">
                            <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto mb-1 h-5 w-5 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5 9V7a5 5 0 0110 0v2a2 2 0 012 2v5a2 2 0 01-2 2H5a2 2 0 01-2-2v-5a2 2 0 012-2zm8-2v2H7V7a3 3 0 016 0z" clip-rule="evenodd" />
                            </svg>
                            Valutazione salvata in modo definitivo. Non è più possibile modificarla.
                        </div>

                        <a href="{{ route('chats.evaluation-pdf', $chat->id) }}" class="flex w-full items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-3 text-sm font-bold uppercase tracking-wider text-white shadow-sm transition hover:bg-red-700">
                            Scarica PDF Valutazione
                        </a>
                    @endif

                    <div x-data="{ show: false }"
                         x-on:evaluation-saved.window="show = true; setTimeout(() => show = false, 3000)"
                         x-show="show"
                         x-transition
                         style="display: none;"
                         class="rounded-lg bg-green-100 p-3 text-center text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300">
                        Bozza salvata! Compila tutto per renderla definitiva.
                    </div>
                </div>
            </form>
        </div>

        {{-- 2. VALUTAZIONI COLLEGHI (Mostrate SOLO all'Owner) --}}
        @if($isOwner)
        <div>
            @if($otherEvaluations->count() > 0)
                <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-md dark:border-slate-700 dark:bg-slate-800">
                    <div class="mb-6 border-b border-slate-100 pb-4 dark:border-slate-700">
                        <h2 class="text-xl font-bold text-slate-900 dark:text-white">
                            Valutazioni dei Colleghi
                        </h2>
                    </div>

                    <div class="space-y-4">
                        @foreach($otherEvaluations as $otherEval)
                            <div class="rounded-lg border border-slate-100 bg-slate-50 p-4 shadow-sm dark:border-slate-600 dark:bg-slate-700/50">
                                <p class="mb-3 font-bold text-indigo-600 dark:text-indigo-400 flex items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                                    </svg>
                                    {{ data_get($otherEval, 'teacher.name', 'Collega') }}
                                </p>

                                <div class="grid grid-cols-3 gap-2 text-center text-sm">
                                    <div class="rounded-md bg-white p-2 shadow-sm border border-slate-100 dark:bg-slate-800 dark:border-slate-600">
                                        <span class="block text-[10px] uppercase tracking-wider text-slate-500">Soft</span>
                                        <span class="font-bold text-slate-900 dark:text-slate-100">{{ data_get($otherEval, 'soft_skills_score', '-') }}/30</span>
                                    </div>
                                    <div class="rounded-md bg-white p-2 shadow-sm border border-slate-100 dark:bg-slate-800 dark:border-slate-600">
                                        <span class="block text-[10px] uppercase tracking-wider text-slate-500">Hard</span>
                                        <span class="font-bold text-slate-900 dark:text-slate-100">{{ data_get($otherEval, 'hard_skills_score', '-') }}/30</span>
                                    </div>
                                    <div class="rounded-md bg-white p-2 shadow-sm border border-slate-100 dark:bg-slate-800 dark:border-slate-600">
                                        <span class="block text-[10px] uppercase tracking-wider text-slate-500">Prompt</span>
                                        <span class="font-bold text-slate-900 dark:text-slate-100">{{ data_get($otherEval, 'prompt_score', '-') }}/30</span>
                                    </div>
                                </div>

                                @if(data_get($otherEval, 'teacher_feedback'))
                                    <div class="mt-4 border-t border-slate-200 pt-3 text-sm text-slate-700 dark:border-slate-600 dark:text-slate-300">
                                        <span class="font-bold text-slate-900 dark:text-slate-200">Feedback:</span><br>
                                        {{ data_get($otherEval, 'teacher_feedback') }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center dark:border-slate-700 dark:bg-slate-800/50">
                    <svg xmlns="http://www.w3.org/2000/svg" class="mx-auto h-12 w-12 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <h3 class="mt-4 text-sm font-bold text-slate-900 dark:text-white">Nessuna valutazione esterna</h3>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Gli altri docenti non hanno ancora valutato questa chat.</p>
                </div>
            @endif
        </div>
        @endif

    </div>
</div>
