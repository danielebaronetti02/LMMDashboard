<div class="space-y-8">

    {{-- ASSICURAZIONE VITA PER IL DARK MODE SULLE TEXTAREA E INPUT NUMERICI --}}
    <style>
        html.dark textarea, body.dark textarea, .dark textarea,
        html.dark input[type="number"], body.dark input[type="number"], .dark input[type="number"] {
            background-color: #0f172a !important; color: #f8fafc !important; border-color: #334155 !important;
        }
    </style>

@php
    $promptText = trim((string) (is_object($student->prompt) ? ($student->prompt->prompt_text ?? '') : ($student->prompt ?? '')));
    $hasPrompt = ($promptText !== '');
@endphp

    {{-- FEEDBACK DI SALVATAGGIO GLOBALE --}}
    @if (session()->has('success_prompt'))
        <div class="rounded-xl bg-indigo-50 p-4 text-sm font-bold text-indigo-800 border border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-300 shadow-sm">
            ✓ {{ session('success_prompt') }}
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
            <span class="text-xs font-semibold uppercase tracking-wider {{ !$hasPrompt ? 'text-slate-400 dark:text-slate-500' : 'text-emerald-600 dark:text-emerald-400 font-extrabold' }}">
                {{ !$hasPrompt ? 'In attesa di testo' : '✓ Prompt acquisito' }}
            </span>
        </div>

        @if(!$hasPrompt)
            <div class="pt-1">
                <livewire:student-prompt-manager :student-id="$studentId" />
            </div>
        @else
            <div class="rounded-xl border border-slate-300 bg-slate-50 p-4 font-mono text-xs text-slate-900 whitespace-pre-wrap dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100 leading-relaxed shadow-inner">
                {{ $promptText }}
            </div>
        @endif
    </div>


    {{-- ================= SEZIONE B: VALUTAZIONE PROMPT (Layout "Arcipelago") ================= --}}
    @if($showPromptBox)
        <div class="space-y-4 pt-2">

            {{-- HEADER DI SEZIONE STACCATO DALLE CARD --}}
            <div class="flex items-center justify-between px-1 border-b border-slate-200/60 pb-2 dark:border-slate-800">
                <div class="flex items-center gap-2">
                    <h3 class="text-base font-black uppercase tracking-wider text-slate-800 dark:text-slate-200">
                        ⚡ Valutazione Qualitativa e Numerica del Prompt
                    </h3>
                </div>
                <span class="text-xs font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">
                    Step 2 di 2
                </span>
            </div>

            {{-- GRIGLIA DELLE DUE ISOLE AFFIANCATE (Proporzione 1 a 2) --}}
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3 items-stretch">

                {{-- ISOLA 1: IL VOTO NUMERICO (1 colonna su 3) --}}
                <label for="prompt_voto_input" class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition-all hover:border-indigo-400 hover:shadow-md dark:border-slate-700 dark:bg-slate-800/90 cursor-pointer">

                    <div>
                        <span class="block text-[11px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">
                            Punteggio
                        </span>

                        {{-- SCRITTA VOTO + INFOPOINT --}}
                        <div class="mt-1.5 flex items-center gap-2">
                            <span class="text-lg font-black leading-tight text-slate-800 transition group-hover:text-indigo-600 dark:text-slate-100 dark:group-hover:text-indigo-400">
                                Voto Prompt
                            </span>

                            <span class="rounded-full border border-indigo-100 bg-indigo-50 px-2 py-0.5 text-xs font-black text-indigo-600 dark:border-indigo-900/50 dark:bg-indigo-950/40 dark:text-indigo-300">
                                0-30
                            </span>

                            <div class="group/tip relative inline-flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 cursor-help text-slate-400 transition hover:text-indigo-600 dark:text-slate-500" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                </svg>

                                <div class="pointer-events-none absolute bottom-full left-0 z-50 mb-2 hidden w-72 rounded-2xl border border-slate-800 bg-slate-900 p-3.5 text-left text-xs font-normal normal-case leading-relaxed text-slate-100 shadow-2xl group-hover/tip:block dark:border-slate-200 dark:bg-slate-100 dark:text-slate-900 sm:left-1/2 sm:-translate-x-1/2">
                                    Valuta la qualità del prompt finale prodotto dallo studente, misurando completezza, struttura, chiarezza e correttezza nella sintesi dei requisiti raccolti senza ambiguità, nonché la sua efficacia nel guidare un LLM verso la generazione del componente software desiderato.
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- BOX NUMERO --}}
                    <div class="my-3 flex items-center justify-center gap-1 rounded-2xl border border-slate-100 bg-slate-50 py-2.5 dark:border-slate-800/80 dark:bg-slate-900/60">
                        <input id="prompt_voto_input"
                               type="number"
                               wire:model="promptScoreInput"
                               min="0"
                               max="30"
                               placeholder="-"
                               @disabled(!$hasPrompt)
                               class="w-14 border-0 bg-transparent p-0 text-center text-3xl font-black text-indigo-600 focus:ring-0 disabled:opacity-30 dark:text-indigo-400">

                        <span class="text-base font-black text-slate-300 dark:text-slate-600">
                            /30
                        </span>
                    </div>

                    <span class="block text-center text-[10px] text-slate-400 dark:text-slate-500">
                        {{ !$hasPrompt ? '🔒 Richiede salvataggio' : 'Formato intero' }}
                    </span>
                </label>


                {{-- ISOLA 2: IL GIUDIZIO TESTUALE (2 colonne su 3) --}}
                <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800/90 lg:col-span-2">
                    <div class="flex items-center justify-between mb-2">
                        <label for="prompt_feedback_input" class="text-xs font-bold text-slate-800 dark:text-slate-200 cursor-pointer hover:text-indigo-600 transition">
                            Giudizio e note sulla stesura del prompt:
                        </label>
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                            Opzionale
                        </span>
                    </div>

                    {{-- TEXTAREA GIGANTE (rows="4") --}}
                    <textarea id="prompt_feedback_input" wire:model="promptFeedbackInput" rows="4" @disabled(!$hasPrompt)
                              placeholder="Es: Il prompt risulta estremamente solido, definisce con precisione il contesto e la struttura di output..."
                              class="w-full flex-grow resize-none rounded-2xl border border-slate-200 bg-slate-50/50 p-3.5 text-xs leading-relaxed text-slate-900 placeholder:text-slate-400 shadow-inner focus:border-indigo-500 focus:bg-white focus:ring-indigo-500 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100 dark:placeholder:text-slate-500"></textarea>

                    <div class="mt-2 flex items-center justify-between text-[10px] text-slate-400">
                        <span>Max 1500 caratteri</span>
                        <span>Visibile sul verbale PDF d'esame</span>
                    </div>
                </div>

            </div>

            {{-- LA BANCHINA INFERIORE (Striscia di Conferma separata) --}}
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 dark:border-indigo-900/30 dark:bg-indigo-950/20">
                <div class="text-xs">
                    @if(!$hasPrompt)
                        <span class="font-bold text-amber-600 dark:text-amber-400">
                            🔒 Impossibile confermare: salva prima il testo del prompt nel riquadro superiore.
                        </span>
                    @else
                        <span class="text-slate-600 dark:text-slate-400">
                            Verifica i punteggi inseriti prima di sigillare la scheda.
                        </span>
                    @endif
                </div>

                <button type="button" wire:click="confirmPromptScore" @disabled(!$hasPrompt)
                        class="w-full sm:w-auto rounded-xl bg-indigo-600 px-8 py-3 text-xs font-black uppercase tracking-wider text-white shadow-md transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500 dark:bg-indigo-500 dark:hover:bg-indigo-600 dark:disabled:bg-slate-800 dark:disabled:text-slate-600 cursor-pointer">
                    ✓ Conferma Voto e Giudizio →
                </button>
            </div>

            {{-- ERRORI DI VALIDAZIONE --}}
            @error('promptScoreInput') <span class="block text-right text-xs font-bold text-red-600">{{ $message }}</span> @enderror
            @error('promptFeedbackInput') <span class="block text-right text-xs font-bold text-red-600">{{ $message }}</span> @enderror

        </div>
    @endif


    {{-- ================= SEZIONE C: RIEPILOGO GENERALE ================= --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xl dark:border-slate-700 dark:bg-slate-800 space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-slate-100 pb-4 dark:border-slate-700 gap-3">
            <div>
                <h2 class="text-xl font-black text-slate-900 dark:text-white flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-blue-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg> Riepilogo Generale Complessivo
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Media dinamica in tempo reale delle conversazioni + Voto del prompt.</p>
            </div>
            <div>
                @if($evaluatedChatsCount === $totalChatsCount)
                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-1 text-xs font-black text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300">✓ {{ $evaluatedChatsCount }}/{{ $totalChatsCount }} Chat Valutate</span>
                @else
                    <span class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-3 py-1 text-xs font-bold text-blue-800 dark:bg-blue-900/50 dark:text-blue-300">✍️ Valutate {{ $evaluatedChatsCount }} chat su {{ $totalChatsCount }}</span>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl bg-slate-50 p-4 text-center border border-slate-200 dark:bg-slate-900/50 dark:border-slate-700 flex flex-col justify-center">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-500">Media Soft Skills</span>
                <span class="mt-1 block text-3xl font-black text-slate-800 dark:text-white">{{ $myGlobal->soft_skills_avg ?? '-' }} <span class="text-sm font-normal text-slate-400">/30</span></span>
            </div>
            <div class="rounded-xl bg-slate-50 p-4 text-center border border-slate-200 dark:bg-slate-900/50 dark:border-slate-700 flex flex-col justify-center">
                <span class="block text-xs font-bold uppercase tracking-wider text-slate-500">Media Hard Skills</span>
                <span class="mt-1 block text-3xl font-black text-slate-800 dark:text-white">{{ $myGlobal->hard_skills_avg ?? '-' }} <span class="text-sm font-normal text-slate-400">/30</span></span>
            </div>

            <div class="rounded-xl bg-indigo-50/60 p-4 text-center border border-indigo-100 dark:bg-indigo-950/30 flex flex-col justify-center relative">
                <span class="block text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">Voto Prompt</span>
                <div class="mt-1">
                    @if(!$showPromptBox)
                        <span class="text-3xl font-black text-indigo-700 dark:text-indigo-300">
                            {{ $myGlobal->prompt_score ?? $promptScoreInput }} <span class="text-sm font-normal text-indigo-400">/30</span>
                        </span>
                    @else
                        <span class="inline-block py-1 text-xs font-bold text-amber-600 bg-amber-50 px-3 rounded-md border border-amber-200 animate-pulse dark:bg-amber-950/50 dark:border-amber-800">In attesa di voto ↑</span>
                    @endif
                </div>

                @if(!empty($myGlobal->prompt_feedback))
                    <div class="mt-3 pt-2.5 border-t border-indigo-200/60 dark:border-indigo-900/40 text-left">
                        <span class="block text-[9px] font-bold uppercase tracking-wider text-indigo-400 mb-0.5">Giudizio:</span>
                        <p class="text-xs italic text-indigo-950 dark:text-indigo-200 leading-snug">“{{ $myGlobal->prompt_feedback }}”</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- ================= FEEDBACK GENERALE AGGREGATO (Grafica allineata ai colleghi) ================= --}}
        @php
            $globalFeedback = trim((string) ($myGlobal->global_combined_feedback ?? ''));
            $globalFeedback = preg_replace('/^[\t ]+/m', '', $globalFeedback);
        @endphp

        @if($globalFeedback !== '')
            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 shadow-inner dark:border-slate-700/80 dark:bg-slate-900/50">
                <div class="mb-3.5 flex items-center gap-2.5 border-b border-slate-200/70 pb-3 dark:border-slate-800">
                    <span class="flex h-7 w-7 items-center justify-center rounded-xl bg-blue-100 text-xs text-blue-700 dark:bg-blue-950 dark:text-blue-300">💬</span>
                    <div>
                        <h3 class="text-xs font-black uppercase tracking-wider text-slate-800 dark:text-slate-200">Feedback Generale Aggregato</h3>
                        <span class="block text-[11px] font-medium text-slate-500 dark:text-slate-400">Sintesi complessiva delle valutazioni raccolte dalle conversazioni dello studente.</span>
                    </div>
                </div>

                <div class="max-h-72 overflow-y-auto space-y-3 divide-y divide-slate-200 pr-2 text-sm leading-relaxed text-slate-700 dark:divide-slate-800 dark:text-slate-200">
                    @foreach(explode('---', $globalFeedback) as $riga)
                        @if(trim($riga) !== '')
                            <p class="pt-3 first:pt-0">
                                {!! nl2br(preg_replace('/\*\*(.*?)\*\*/', '<strong class="font-bold text-slate-950 dark:text-white">$1</strong>', preg_replace('/\[(.*?)\]/', '<strong class="font-bold text-slate-950 dark:text-white">[$1]</strong>', e(trim($riga))))) !!}
                            </p>
                        @endif
                    @endforeach
                </div>
            </div>
        @else
            <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/50 p-8 text-center dark:border-slate-700 dark:bg-slate-900/40">
                <div class="mx-auto mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-white text-xl text-slate-300 shadow-sm dark:bg-slate-800 dark:text-slate-600">✍️</div>
                <p class="text-xs font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">Nessun feedback generale disponibile</p>
                <p class="mt-0.5 text-xs text-slate-400 dark:text-slate-600">Valuta le singole conversazioni per comporre automaticamente l'estratto qui.</p>
            </div>
        @endif

        <div class="pt-4 border-t border-slate-100 dark:border-slate-700 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="text-center sm:text-left">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Stato Esportazione:</span>
                @if($evaluatedChatsCount === $totalChatsCount && !$showPromptBox)
                    <span class="text-xs font-black text-emerald-600 dark:text-emerald-400">✓ Tutti i dati compilati. PDF d'esame completo.</span>
                @else
                    <span class="text-xs font-bold text-amber-600 dark:text-amber-400">⚠️ Esportazione Parziale (I dati mancanti risulteranno "-" nel PDF)</span>
                @endif
            </div>

            <a href="{{ route('students.evaluation-pdf', ['student' => $studentId]) }}" target="_blank"
               class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-8 text-xs font-black uppercase tracking-wider text-white shadow-lg transition hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-blue-400 focus:ring-offset-2 dark:bg-blue-500 dark:hover:bg-blue-600 sm:w-auto">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg> Stampa scheda PDF
            </a>
        </div>
    </div>


    {{-- ================= SEZIONE D: PANNELLO CONDIVISIONE COLLEGHI ================= --}}
    @if($isOwner && $colleaguesCards->count() > 0)
        <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-md dark:border-slate-700 dark:bg-slate-800 space-y-4">
            <div class="border-b border-slate-100 pb-3 dark:border-slate-700">
                <h3 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-500" viewBox="0 0 20 20" fill="currentColor"><path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3z" /></svg> Valutazioni degli altri docenti
                </h3>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach($colleaguesCards as $card)
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900/40 shadow-sm space-y-3">
                        <div class="flex items-center justify-between border-b border-slate-200/60 pb-2 dark:border-slate-700">
                            <span class="font-bold text-sm text-indigo-600 dark:text-indigo-400">Docente {{ $card['teacher_name'] }}</span>
                            @if(!$card['has_started'])
                                <span class="text-[10px] bg-slate-200 text-slate-700 font-bold px-2 py-0.5 rounded-full uppercase dark:bg-slate-800 dark:text-slate-400">Non Iniziato ⚪</span>
                            @else
                                <span class="text-[10px] bg-blue-100 text-blue-800 font-black px-2.5 py-0.5 rounded-full uppercase dark:bg-blue-900/50 dark:text-blue-300">In Corso ✍️</span>
                            @endif
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="bg-white dark:bg-slate-800 p-2 rounded-lg border border-slate-200 dark:border-slate-700"><span class="block text-[9px] text-slate-400 uppercase font-bold">Media Soft</span><span class="font-black text-sm text-slate-800 dark:text-white">{{ $card['soft_avg'] }}</span></div>
                            <div class="bg-white dark:bg-slate-800 p-2 rounded-lg border border-slate-200 dark:border-slate-700"><span class="block text-[9px] text-slate-400 uppercase font-bold">Media Hard</span><span class="font-black text-sm text-slate-800 dark:text-white">{{ $card['hard_avg'] }}</span></div>
                            <div class="bg-indigo-50 dark:bg-indigo-950/30 p-2 rounded-lg border border-indigo-100 dark:border-indigo-900/40"><span class="block text-[9px] text-indigo-500 uppercase font-bold">Prompt</span><span class="font-black text-sm text-indigo-700 dark:text-indigo-300">{{ $card['prompt_score'] }}</span></div>
                        </div>

                        @if(!empty(trim($card['feedback'] ?? '')))
                            <div class="mt-3 rounded-xl border border-slate-200 bg-white p-4 shadow-inner dark:border-slate-700 dark:bg-slate-950/40">
                                <div class="mb-2.5 flex items-center gap-2 border-b border-slate-100 pb-2 dark:border-slate-800"><span class="flex h-6 w-6 items-center justify-center rounded-lg bg-blue-50 text-xs text-blue-600 dark:bg-blue-950 dark:text-blue-300">💬</span><span class="text-[10px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">Feedback del collega</span></div>
                                <div class="space-y-2.5 divide-y divide-slate-100 text-xs leading-relaxed text-slate-600 dark:divide-slate-800 dark:text-slate-300">
                                    @foreach(explode('---', $card['feedback']) as $riga)
                                        @if(trim($riga) !== '')
                                            <p class="pt-2.5 first:pt-0">{!! preg_replace('/\*\*(.*?)\*\*/', '<strong class="font-bold text-slate-900 dark:text-slate-100">$1</strong>', preg_replace('/\[(.*?)\]/', '<strong class="font-bold text-slate-900 dark:text-slate-100">[$1]</strong>', e(trim($riga)))) !!}</p>
                                        @endif
                                    @endforeach
                                </div>
                            </div>
                        @else
                            <div class="mt-3 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-4 text-center dark:border-slate-700 dark:bg-slate-900/40"><div class="mb-1 text-lg text-slate-300 dark:text-slate-600">✍️</div><p class="text-[10px] font-bold uppercase tracking-wider text-slate-400 dark:text-slate-500">Nessun feedback conversazioni inserito</p></div>
                        @endif

                        @if(!empty(trim($card['prompt_feedback'] ?? '')))
                            <div class="mt-2 rounded-xl border border-indigo-100 bg-indigo-50/50 p-3 text-left text-xs dark:border-indigo-900/30 dark:bg-indigo-950/20">
                                <span class="mb-0.5 block text-[10px] font-black uppercase text-indigo-600 dark:text-indigo-400">Nota al Prompt:</span>
                                <span class="italic text-slate-700 dark:text-slate-200">“{{ $card['prompt_feedback'] }}”</span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
