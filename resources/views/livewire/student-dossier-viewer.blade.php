<div class="space-y-8">

    {{-- SEZIONE C: RIEPILOGO GENERALE --}}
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
                        <span class="text-3xl font-black text-indigo-700 dark:text-indigo-300">{{ $myGlobal->prompt_score }} <span class="text-sm font-normal text-indigo-400">/30</span></span>
                    @else
                        <span class="inline-block py-1 text-xs font-bold text-amber-600 bg-amber-50 px-3 rounded-md border border-amber-200 animate-pulse dark:bg-amber-950/50 dark:border-amber-800">In attesa di voto ↑</span>
                    @endif
                </div>

                @if(!empty($myGlobal->prompt_feedback))
                    <div class="mt-3 pt-2.5 border-t border-indigo-200/60 dark:border-indigo-900/40 text-left">
                        <span class="block text-[9px] font-bold uppercase tracking-wider text-indigo-400 mb-0.5">Feedback sul prompt:</span>
                        <p class="text-xs italic text-indigo-950 dark:text-indigo-200 leading-snug">“{{ $myGlobal->prompt_feedback }}”</p>
                    </div>
                @endif
            </div>
        </div>

        {{-- IL NUOVO FEEDBACK AGGREGATO IN STILE MARKDOWN --}}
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

    {{-- SEZIONE D: PANNELLO CONDIVISIONE COLLEGHI (SOLO OWNER) --}}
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
                                <span class="mb-0.5 block text-[10px] font-black uppercase text-indigo-600 dark:text-indigo-400">Feedback sul prompt:</span>
                                <span class="italic text-slate-700 dark:text-slate-200">“{{ $card['prompt_feedback'] }}”</span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>
