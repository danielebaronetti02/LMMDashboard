<div class="space-y-8">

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

    {{-- TOAST NOTIFICATION TEMPORANEA (Stripe Style - Scompare dopo 5.5s) --}}
    @if (session()->has('success_prompt'))
        <div x-data="{ show: true }"
             x-init="setTimeout(() => show = false, 5500)"
             x-show="show"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-4 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 scale-95"
             class="fixed bottom-6 right-6 z-50 flex max-w-sm items-start gap-3 rounded-2xl border border-emerald-200 bg-white p-4 shadow-2xl dark:border-emerald-900/50 dark:bg-slate-900">

            <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-emerald-100 font-black text-emerald-700 dark:bg-emerald-950 dark:text-emerald-400">
                ✓
            </div>

            <div class="flex-1 pt-0.5">
                <p class="text-[11px] font-black uppercase tracking-wider text-emerald-800 dark:text-emerald-300">
                    Valutazione Acquisita
                </p>
                <p class="mt-0.5 text-xs font-medium leading-relaxed text-slate-600 dark:text-slate-300">
                    {!! session('success_prompt') !!}
                </p>
            </div>

            <button @click="show = false" class="cursor-pointer pt-0.5 text-slate-400 transition hover:text-slate-600 dark:hover:text-slate-200">
                ✕
            </button>
        </div>
    @endif

    {{-- SEZIONE A: IL PROMPT SORGENTE --}}
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800 space-y-4">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-700">
            <h2 class="text-lg font-bold text-slate-900 dark:text-white flex items-center gap-2">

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

    {{-- SEZIONE B: VALUTAZIONE PROMPT (Arcipelago) --}}
    @if($showPromptBox)
        <div class="space-y-4 pt-2">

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

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-3 items-stretch">

                <label for="prompt_voto_input" class="group flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition-all hover:border-indigo-400 hover:shadow-md dark:border-slate-700 dark:bg-slate-800/90 cursor-pointer">
                    <div>
                        <span class="block text-[11px] font-black uppercase tracking-wider text-slate-400 dark:text-slate-500">Punteggio</span>
                        <div class="mt-1.5 flex items-center gap-2">
                            <span class="text-lg font-black leading-tight text-slate-800 transition group-hover:text-indigo-600 dark:text-slate-100 dark:group-hover:text-indigo-400">Voto Prompt</span>
                            <span class="rounded-full border border-indigo-100 bg-indigo-50 px-2 py-0.5 text-xs font-black text-indigo-600 dark:border-indigo-900/50 dark:bg-indigo-950/40 dark:text-indigo-300">0-30</span>

                            <div class="group/tip relative inline-flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 cursor-help text-slate-400 transition hover:text-indigo-600 dark:text-slate-500" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" /></svg>
                                <div class="pointer-events-none absolute bottom-full left-0 z-50 mb-2 hidden w-72 rounded-2xl border border-slate-800 bg-slate-900 p-3.5 text-left text-xs font-normal normal-case leading-relaxed text-slate-100 shadow-2xl group-hover/tip:block dark:border-slate-200 dark:bg-slate-100 dark:text-slate-900 sm:left-1/2 sm:-translate-x-1/2">
                                    Valuta la qualità del prompt finale prodotto dallo studente, misurando completezza, struttura, chiarezza e correttezza nella sintesi dei requisiti raccolti senza ambiguità, nonché la sua efficacia nel guidare un LLM verso la generazione del componente software desiderato.
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="my-3 flex items-center justify-center gap-1 rounded-2xl border border-slate-100 bg-slate-50 py-2.5 dark:border-slate-800/80 dark:bg-slate-900/60">
                        <input id="prompt_voto_input" type="number" wire:model="promptScoreInput" min="0" max="30" placeholder="-" @disabled(!$hasPrompt) class="w-14 border-0 bg-transparent p-0 text-center text-3xl font-black text-indigo-600 focus:ring-0 disabled:opacity-30 dark:text-indigo-400">
                        <span class="text-base font-black text-slate-300 dark:text-slate-600">/30</span>
                    </div>

                    <span class="block text-center text-[10px] text-slate-400 dark:text-slate-500">{{ !$hasPrompt ? '🔒 Richiede salvataggio' : 'Formato intero' }}</span>
                </label>

                <div class="flex flex-col justify-between rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-800/90 lg:col-span-2">
                    <div class="flex items-center justify-between mb-2">
                        <label for="prompt_feedback_input" class="text-xs font-bold text-slate-800 dark:text-slate-200 cursor-pointer hover:text-indigo-600 transition">Feedback sul prompt:</label>
                        <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[9px] font-extrabold uppercase tracking-wider text-slate-500 dark:bg-slate-800 dark:text-slate-400">Opzionale</span>
                    </div>
                    <textarea id="prompt_feedback_input" wire:model="promptFeedbackInput" rows="4" @disabled(!$hasPrompt) placeholder="Es: Il prompt risulta estremamente solido, definisce con precisione il contesto..." class="w-full flex-grow resize-none rounded-2xl border border-slate-200 bg-slate-50/50 p-3.5 text-xs leading-relaxed text-slate-900 placeholder:text-slate-400 shadow-inner focus:border-indigo-500 focus:bg-white focus:ring-indigo-500 disabled:opacity-40 dark:border-slate-700 dark:bg-slate-900/60 dark:text-slate-100 dark:placeholder:text-slate-500"></textarea>
                    <div class="mt-2 flex items-center justify-between text-[10px] text-slate-400"><span>Max 1500 caratteri</span><span>Visibile sul verbale PDF</span></div>
                </div>

            </div>

            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 rounded-2xl border border-indigo-100 bg-indigo-50/60 p-4 dark:border-indigo-900/30 dark:bg-indigo-950/20">
                <div class="text-xs">
                    @if(!$hasPrompt)
                        <span class="font-bold text-amber-600 dark:text-amber-400">🔒 Impossibile confermare: salva prima il testo del prompt nel riquadro superiore.</span>
                    @else
                        <span class="text-slate-600 dark:text-slate-400">Verifica i punteggi inseriti prima di sigillare la scheda.</span>
                    @endif
                </div>

                <button type="button" wire:click="confirmPromptScore" @disabled(!$hasPrompt) class="w-full sm:w-auto rounded-xl bg-indigo-600 px-8 py-3 text-xs font-black uppercase tracking-wider text-white shadow-md transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500 dark:bg-indigo-500 dark:hover:bg-indigo-600 dark:disabled:bg-slate-800 dark:disabled:text-slate-600 cursor-pointer">✓ Conferma Voto e Giudizio →</button>
            </div>

            @error('promptScoreInput') <span class="block text-right text-xs font-bold text-red-600">{{ $message }}</span> @enderror
            @error('promptFeedbackInput') <span class="block text-right text-xs font-bold text-red-600">{{ $message }}</span> @enderror

        </div>
    @endif

</div>
