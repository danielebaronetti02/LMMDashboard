<div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">

    {{-- HEADER DEL COMPONENTE --}}
    <div class="mb-5 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <div>
            <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                Prompt dello studente
            </h2>

            {{-- Messaggio di avviso dinamico --}}
            @if ($hasPrompt)
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Prompt già associato a questo studente. Puoi modificarlo o sostituirlo.
                </p>
            @else
                <p class="mt-1 text-sm text-yellow-700 dark:text-yellow-400">
                    Nessun prompt associato. Carica un file .txt oppure incolla il prompt manualmente.
                </p>
            @endif
        </div>

        {{-- Badge indicatore di stato in alto a destra --}}
        @if ($hasPrompt)
            <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/50 dark:text-green-300">
                Prompt presente
            </span>
        @else
            <span class="rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300">
                Prompt mancante
            </span>
        @endif
    </div>

    {{-- IL FORM PRINCIPALE --}}
    <form wire:submit="savePrompt" class="space-y-5">

        {{-- SELETTORE MODALITÀ (Radio Buttons) --}}
        <div class="flex flex-wrap gap-3">
            {{--
                wire:model.live="mode" fa capire a Livewire che appena l'utente clicca su questo radio,
                deve aggiornare immediatamente l'interfaccia mostrando i campi corrispondenti.
            --}}
            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700/50">
                <input
                    type="radio"
                    wire:model.live="mode"
                    value="text"
                >
                Incolla testo
            </label>

            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-300 px-3 py-2 text-sm transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700/50">
                <input
                    type="radio"
                    wire:model.live="mode"
                    value="file"
                >
                Carica file .txt
            </label>
        </div>

        {{-- AREA DI INPUT: VISIBILE SOLO SE LA MODALITÀ È "TEXT" --}}
        @if ($mode === 'text')
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    Testo del prompt
                </label>

                <textarea
                    rows="8"
                    wire:model="promptText"
                    placeholder="Incolla qui il prompt associato allo studente..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
                ></textarea>

                @error('promptText')
                    <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- AREA DI INPUT: VISIBILE SOLO SE LA MODALITÀ È "FILE" --}}
        @if ($mode === 'file')
            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    File prompt .txt
                </label>

                <input
                    type="file"
                    wire:model="promptFile"
                    accept=".txt"
                    class="block w-full rounded-lg border border-slate-300 p-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
                >

                {{-- Se c'è già un file salvato in precedenza, mostra il suo nome --}}
                @if ($prompt?->original_filename)
                    <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                        File attuale: <strong class="text-slate-700 dark:text-slate-200">{{ $prompt->original_filename }}</strong>
                    </p>
                @endif

                @error('promptFile')
                    <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
        @endif

        {{-- ANTEPRIMA DEL PROMPT: Visibile sempre, a prescindere dal metodo usato, se c'è un prompt salvato --}}
        @if ($hasPrompt)
            <div class="rounded-lg border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-900">
                <p class="mb-2 text-sm font-semibold text-slate-700 dark:text-slate-200">
                    Anteprima prompt salvato
                </p>

                {{-- max-h-56 overflow-y-auto impedisce che testi molto lunghi allunghino troppo la pagina --}}
                <div class="max-h-56 overflow-y-auto whitespace-pre-wrap text-sm text-slate-700 dark:text-slate-300">
                    {{ $student->prompt->prompt_text }}
                </div>
            </div>
        @endif

        {{-- ZONA PULSANTI E FEEDBACK --}}
        <div class="flex items-center gap-3">
            <button
                type="submit"
                class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 dark:bg-blue-600 dark:hover:bg-blue-500"
            >
                Salva prompt
            </button>

            {{-- Messaggio mostrato dinamicamente alla fine del salvataggio --}}
            @if ($saved)
                <span class="text-sm font-medium text-green-600 dark:text-green-400">
                    Prompt salvato correttamente.
                </span>
            @endif
        </div>
    </form>
</div>
