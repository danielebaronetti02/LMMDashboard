<div class="space-y-8">

    {{-- FEEDBACK NOTIFICHE --}}
    @if (session()->has('success_prompt'))
        <div class="rounded-xl bg-indigo-50 p-4 text-sm font-bold text-indigo-800 border border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300">
            ✓ {{ session('success_prompt') }}
        </div>
    @endif

    @if (session()->has('error'))
        <div class="rounded-xl bg-red-50 p-4 text-sm font-bold text-red-800 border border-red-200">
            ⚠️ {{ session('error') }}
        </div>
    @endif

    {{-- ================= SEZIONE A: IL PROMPT SORGENTE ================= --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-700">
            <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-indigo-500" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                </svg>
                Prompt di Sistema dello Studente
            </h2>
            <span class="text-xs font-semibold uppercase tracking-wider {{ empty($student->prompt) ? 'text-amber-500 animate-pulse' : 'text-emerald-600 dark:text-emerald-400 font-extrabold' }}">
                {{ empty($student->prompt) ? 'In attesa di testo' : 'Prompt salvato' }}
            </span>
        </div>

        @if(empty($student->prompt))
            <div>
                <livewire:student-prompt-manager :student-id="$studentId" />
            </div>
        @else
            <div class="rounded-xl bg-slate-50 p-4 font-mono text-xs text-slate-800 border border-slate-200 whitespace-pre-wrap dark:bg-slate-900/50 dark:text-slate-200 dark:border-slate-700 leading-relaxed">
                {{ is_object($student->prompt) ? $student->prompt->prompt_text : $student->prompt }}
            </div>
        @endif
    </div>


    {{-- ================= SEZIONE B: BOX "VALUTA PROMPT" ================= --}}
    @if($showPromptBox)
        <div class="rounded-2xl border-2 border-indigo-400 bg-indigo-50/90 p-6 dark:bg-indigo-950/60 dark:border-indigo-800 shadow-md transition-all">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4">

                <div class="space-y-1 text-center sm:text-left">
                    <div class="flex items-center justify-center sm:justify-start gap-1.5">
                        <h3 class="text-base font-extrabold text-indigo-950 dark:text-indigo-200">
                            ⚡ Assegna il Voto al Prompt di Sistema
                        </h3>

                        {{-- IL TOOLTIP INFOPOINT --}}
                        <div class="group relative flex items-center inline-block">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 text-indigo-500 hover:text-indigo-700 cursor-help transition dark:text-indigo-300" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                            </svg>

                            <div class="absolute bottom-full left-0 sm:left-1/2 z-50 mb-2 sm:-translate-x-1/2 hidden w-72 rounded-xl bg-slate-900 p-3 text-left text-xs font-normal normal-case leading-relaxed text-slate-100 shadow-2xl group-hover:block dark:bg-slate-100 dark:text-slate-900 border border-slate-800 dark:border-slate-200 pointer-events-none">
                                Valuta la qualità del prompt finale prodotto dallo studente, misurando completezza, struttura, chiarezza e correttezza nella sintesi dei requisiti raccolti senza ambiguità, nonché la sua efficacia nel guidare un LLM verso la generazione del componente software desiderato.
                            </div>
                        </div>
                    </div>

                    <p class="text-xs text-indigo-700 dark:text-indigo-300">
                        Digita il punteggio e confermalo per sigillarlo in modo permanente.
                    </p>
                </div>

                <div class="flex items-center gap-3 w-full sm:w-auto justify-end">
                    <div class="flex items-center bg-white dark:bg-slate-900 px-3 py-1.5 rounded-xl border border-indigo-300 dark:border-slate-700 shadow-inner">
                        <input type="number" wire:model="promptScoreInput" min="0" max="30" placeholder="-"
                               class="w-16 border-0 bg-transparent text-center text-2xl font-black text-indigo-600 focus:ring-0 dark:text-indigo-400 p-0">
                        <span class="text-sm font-bold text-slate-300 dark:text-slate-600">/30</span>
                    </div>

                    <button type="button" wire:click="confirmPromptScore"
                            class="rounded-xl bg-indigo-600 px-6 py-3.5 text-xs font-black uppercase tracking-wider text-white shadow-md hover:bg-indigo-700 transition cursor-pointer">
                        ✓ Conferma Definitivamente ↓
                    </button>
                </div>
            </div>
            @error('promptScoreInput') <span class="text-xs font-bold text-red-600 mt-2 block text-right">{{ $message }}</span> @enderror
        </div>
    @endif


    {{-- ================= SEZIONE C: RIEPILOGO GENERALE ================= --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-700 gap-3">
            <div>
                <h2 class="text-xl font-black text-slate-900 dark:text-white flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Riepilogo Generale Complessivo
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Media dinamica in tempo reale delle conversazioni + Voto del prompt.</p>
            </div>

            <div>
                @if($evaluatedChatsCount === $totalChatsCount)
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">
                        ✓ {{ $evaluatedChatsCount }}/{{ $totalChatsCount }} Chat Valutate
                    </span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800 dark:bg-blue-900/50 dark:text-blue-300">
                        ✍️ Valutate {{ $evaluatedChatsCount }} chat su {{ $totalChatsCount }}
                    </span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl bg-slate-50 p-4 text-center border border-slate-200 dark:bg-slate-900/50 dark:border-slate-700 flex flex-col justify-center">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-500">Media Soft Skills</span>
                <span class="mt-1 block text-3xl font-black text-slate-800 dark:text-white">
                    {{ $myGlobal->soft_skills_avg ?? '-' }} <span class="text-sm font-normal text-slate-400">/30</span>
                </span>
            </div>

            <div class="rounded-xl bg-slate-50 p-4 text-center border border-slate-200 dark:bg-slate-900/50 dark:border-slate-700 flex flex-col justify-center">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-500">Media Hard Skills</span>
                <span class="mt-1 block text-3xl font-black text-slate-800 dark:text-white">
                    {{ $myGlobal->hard_skills_avg ?? '-' }} <span class="text-sm font-normal text-slate-400">/30</span>
                </span>
            </div>

            <div class="rounded-xl bg-indigo-50/60 p-4 text-center border border-indigo-100 dark:bg-indigo-950/30 flex flex-col justify-center relative">
                <span class="block text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">Voto Prompt</span>
                <div class="mt-1">
                    @if(!$showPromptBox)
                        <span class="text-3xl font-black text-indigo-700 dark:text-indigo-300">
                            {{ $myGlobal->prompt_score ?? $promptScoreInput }} <span class="text-sm font-normal text-indigo-300">/30</span>
                        </span>
                    @else
                        <span class="inline-block py-1 text-xs font-bold text-amber-600 bg-amber-50 px-3 rounded-md border border-amber-200 animate-pulse dark:bg-amber-950/50 dark:border-amber-800">
                            In attesa di voto ↑
                        </span>
                    @endif
                </div>
            </div>
        </div>

        {{-- FEEDBACK GENERALE AGGREGATO --}}
        @php
            $globalFeedback = trim((string) ($myGlobal->global_combined_feedback ?? ''));
            $globalFeedback = preg_replace('/^[\t ]+/m', '', $globalFeedback);
        @endphp

        <div class="rounded-2xl border border-slate-200 bg-slate-50/80 p-5 dark:border-slate-700 dark:bg-slate-900/40">
            <div class="mb-4 flex items-start justify-between gap-4 border-b border-slate-200 pb-3 dark:border-slate-700">
                <div>
                    <h3 class="flex items-center gap-2 text-base font-black text-slate-900 dark:text-white">
                        <span class="flex h-8 w-8 items-center justify-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                            💬
                        </span>
                        Feedback Generale Aggregato
                    </h3>

                    <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">
                        Sintesi complessiva delle valutazioni raccolte dalle conversazioni dello studente.
                    </p>
                </div>
            </div>

            @if($globalFeedback !== '')
                <div class="max-h-72 overflow-y-auto rounded-xl border border-slate-200 bg-white p-5 text-sm leading-7 text-slate-700 shadow-inner dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-200">
                    <div class="whitespace-pre-line break-words">
                        {!! nl2br(e($globalFeedback)) !!}
                    </div>
                </div>
            @else
                <div class="rounded-xl border border-dashed border-slate-300 bg-white p-6 text-center dark:border-slate-700 dark:bg-slate-950/40">
                    <div class="mx-auto mb-2 flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-400 dark:bg-slate-800">
                        ✍️
                    </div>

                    <p class="text-sm font-bold text-slate-500 dark:text-slate-400">
                        Nessun feedback generale disponibile.
                    </p>

                    <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">
                        Valuta le singole conversazioni per comporre automaticamente l'estratto qui.
                    </p>
                </div>
            @endif
        </div>

        <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-center sm:text-left">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Stato Esportazione:</span>
                @if($evaluatedChatsCount === $totalChatsCount && !$showPromptBox)
                    <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">
                        ✓ Tutti i dati compilati. PDF d'esame completo.
                    </span>
                @else
                    <span class="text-xs font-bold text-amber-600 dark:text-amber-400">
                        ⚠️ Esportazione Parziale (I dati mancanti risulteranno "-" nel PDF)
                    </span>
                @endif
            </div>

            <a href="{{ route('students.evaluation-pdf', ['student' => $studentId]) }}" target="_blank"
               class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-8 text-xs font-black uppercase tracking-wider text-white shadow-lg transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2 dark:bg-blue-500 dark:hover:bg-blue-600 sm:w-auto">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                Stampa scheda PDF
            </a>
        </div>
    </div>


    {{-- ================= SEZIONE D: PANNELLO CONDIVISIONE COLLEGHI (Aggiornato col multi-riga!) ================= --}}
    @if($isOwner && $colleaguesCards->count() > 0)
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-md dark:border-slate-700 dark:bg-slate-800 space-y-4">
            <div class="border-b border-slate-100 pb-3 dark:border-slate-700">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-500" viewBox="0 0 20 20" fill="currentColor">
                        <path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3z" />
                    </svg>
                    Valutazioni degli altri docenti
                </h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($colleaguesCards as $card)
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900/40 shadow-sm space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-200/60 pb-2 dark:border-slate-700">
                            <span class="font-bold text-sm text-indigo-600 dark:text-indigo-400">
                                👨‍🏫 Prof. {{ $card['teacher_name'] }}
                            </span>

                            @if(!$card['has_started'])
                                <span class="text-[10px] bg-slate-200 text-slate-700 font-bold px-2 py-0.5 rounded-full uppercase dark:bg-slate-800 dark:text-slate-400">Non Iniziato ⚪</span>
                            @else
                                <span class="text-[10px] bg-blue-100 text-blue-800 font-black px-2.5 py-0.5 rounded-full uppercase dark:bg-blue-900/50 dark:text-blue-300">In Corso ✍️</span>
                            @endif
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="bg-white dark:bg-slate-800 p-2 rounded-lg border border-slate-200 dark:border-slate-700">
                                <span class="block text-[9px] text-slate-400 uppercase font-bold">Media Soft</span>
                                <span class="font-black text-sm text-slate-800 dark:text-white">{{ $card['soft_avg'] }}</span>
                            </div>
                            <div class="bg-white dark:bg-slate-800 p-2 rounded-lg border border-slate-200 dark:border-slate-700">
                                <span class="block text-[9px] text-slate-400 uppercase font-bold">Media Hard</span>
                                <span class="font-black text-sm text-slate-800 dark:text-white">{{ $card['hard_avg'] }}</span>
                            </div>
                            <div class="bg-indigo-50 dark:bg-indigo-950/30 p-2 rounded-lg border border-indigo-100 dark:border-indigo-900/40">
                                <span class="block text-[9px] text-indigo-500 uppercase font-bold">Prompt</span>
                                <span class="font-black text-sm text-indigo-700 dark:text-indigo-300">{{ $card['prompt_score'] }}</span>
                            </div>
                        </div>

                        {{-- ================= BOX FEEDBACK DEL COLLEGA (Multi-riga Indestructible) ================= --}}
                        @if(!empty(trim($card['feedback'] ?? '')))
                            <div class="mt-3 rounded-xl border border-slate-200 bg-white p-4 shadow-inner dark:border-slate-700 dark:bg-slate-950/40">
                                <div class="mb-2.5 flex items-center gap-2 border-b border-slate-100 pb-2 dark:border-slate-800">
                                    <span class="flex h-6 w-6 items-center justify-center rounded-lg bg-blue-50 text-xs text-blue-600 dark:bg-blue-950 dark:text-blue-300">
                                        💬
                                    </span>
                                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                        Feedback del collega
                                    </span>
                                </div>

                                {{-- Contenitore con divisore automatico tra i vari feedback --}}
                                <div class="space-y-2.5 divide-y divide-slate-100 text-xs leading-relaxed text-slate-600 dark:divide-slate-800 dark:text-slate-300">
                                    {{-- Esplodiamo brutalmente solo per '---' ignorando gli spazi --}}
                                    @foreach(explode('---', $card['feedback']) as $riga)
                                        @if(trim($riga) !== '')
                                            @php
                                                $testoPulito = e(trim($riga));
                                                // 1. Trasforma in grassetto i titoli tra parentesi quadre: [Titolo]
                                                $testoFormattato = preg_replace('/\[(.*?)\]/', '<strong class="font-bold text-slate-900 dark:text-slate-100">[$1]</strong>', $testoPulito);
                                                // 2. Trasforma in grassetto i doppi asterischi Markdown (se presenti): **Titolo**
                                                $testoFormattato = preg_replace('/\*\*(.*?)\*\*/', '<strong class="font-bold text-slate-900 dark:text-slate-100">$1</strong>', $testoFormattato);
                                            @endphp

                                            <p class="pt-2.5 first:pt-0">
                                                {!! $testoFormattato !!}
                                            </p>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="mt-3 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-4 text-center dark:border-slate-700 dark:bg-slate-900/40">
                                <div class="mb-1 text-lg text-slate-300 dark:text-slate-600">
                                    ✍️
                                </div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">
                                    Nessun feedback testuale inserito
                                </p>
                            </div>
                        @endif

                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
