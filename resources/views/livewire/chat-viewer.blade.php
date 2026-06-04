<div class="space-y-6">

    {{-- Header --}}
    <div class="flex items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl font-bold text-slate-900 dark:text-slate-100">
                {{ filled($chat->title) ? $chat->title : 'Chat senza titolo' }}
            </h1>

            <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                Studente:
                <span class="font-semibold text-slate-700 dark:text-slate-200">
                    {{ filled($chat->student?->name) ? $chat->student->name : $chat->student?->email }}
                </span>
            </p>

            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Modello:
                <span class="font-semibold text-slate-700 dark:text-slate-200">
                    {{ $chat->model_name ?? '—' }}
                </span>
            </p>

            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Stato valutazione:

                @if ($chat->evaluation_status === 'valutazioni_inserite')
                    <span class="font-semibold text-green-600 dark:text-green-400">
                        Valutazioni inserite
                    </span>
                @elseif ($chat->evaluation_status === 'valutazioni_incomplete')
                    <span class="font-semibold text-yellow-600 dark:text-yellow-400">
                        Valutazioni incomplete
                    </span>
                @else
                    <span class="font-semibold text-slate-500 dark:text-slate-400">
                        Non valutata
                    </span>
                @endif
            </p>
        </div>

        <a
            href="{{ route('students.chats', $chat->student) }}"
            class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700/50"
        >
            Torna alle chat
        </a>
    </div>

    {{-- Dati telemetrici chat --}}
    @php
        $minutes = floor($chat->total_seconds / 60);
        $seconds = $chat->total_seconds % 60;
        $formattedTime = $minutes . 'm ' . $seconds . 's';
    @endphp

    <div class="grid gap-4 md:grid-cols-3 xl:grid-cols-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <p class="text-xs text-slate-500 dark:text-slate-400">Tempo totale</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ $formattedTime }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <p class="text-xs text-slate-500 dark:text-slate-400">Interazioni utente</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ $chat->total_student_interactions }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <p class="text-xs text-slate-500 dark:text-slate-400">Domande</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ $chat->question_messages_count }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <p class="text-xs text-slate-500 dark:text-slate-400">Messaggi senza domanda</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ $chat->non_question_messages_count }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <p class="text-xs text-slate-500 dark:text-slate-400">Token utente utilizzati</p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ $chat->total_student_tokens }}
            </p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-700 dark:bg-slate-800">
            <p class="text-xs text-slate-500 dark:text-slate-400">Token totali utilizzati
            </p>
            <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100">
                {{ $chat->total_tokens }}
            </p>
        </div>
    </div>

    {{-- Barra esportazione --}}
    <div class="sticky top-4 z-40 rounded-xl border border-slate-200 bg-white/95 p-4 shadow-sm backdrop-blur dark:border-slate-700 dark:bg-slate-800/95">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="font-semibold text-slate-900 dark:text-slate-100">
                    Interazioni selezionate: {{ count($selectedMessages) }}
                </p>

                <p class="text-sm text-slate-500 dark:text-slate-400">
                    Seleziona i messaggi rilevanti. Cliccando sul pulsante verranno salvati su MySQL ed esportati in JSON.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    wire:click="toggleSelectAll"
                    class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700/50"
                >
                    {{ $this->allMessagesSelected() ? 'Deseleziona tutto' : 'Seleziona tutto' }}
                </button>

                <button
                    type="button"
                    wire:click="exportSelectedInteractions"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 dark:bg-blue-600 dark:hover:bg-blue-500"
                >
                    Esporta selezionate in JSON
                </button>
            </div>
        </div>

        @if ($saved)
            <p class="mt-3 text-sm font-medium text-green-600 dark:text-green-400">
                Interazioni salvate ed esportate correttamente.
            </p>
        @endif
    </div>

    {{-- Conversazione --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
        <h2 class="mb-6 text-xl font-bold text-slate-900 dark:text-slate-100">
            Conversazione
        </h2>

        <div class="space-y-6">
            @forelse ($messages as $message)
                @php
                    $isUser = $message->role === 'user';
                    $isAssistant = $message->role === 'assistant';
                @endphp

                <div class="flex {{ $isUser ? 'justify-end' : 'justify-start' }}">
                    <div class="flex max-w-[85%] gap-3 {{ $isUser ? 'flex-row-reverse' : 'flex-row' }}">

                        {{-- Checkbox --}}
                        <div class="pt-3">
                            <input
                                type="checkbox"
                                wire:model.live="selectedMessages"
                                value="{{ $message->id }}"
                                class="h-5 w-5 rounded border-slate-300 text-blue-600 focus:ring-blue-500 dark:border-slate-600 dark:bg-slate-900"
                            >
                        </div>

                        {{-- Bubble --}}
                        <div
                            class="rounded-2xl border px-6 py-5 shadow-sm
                                {{ $isUser
                                    ? 'border-blue-200 bg-blue-600 text-white dark:border-blue-800/50 dark:bg-blue-600'
                                    : 'border-slate-200 bg-slate-50 text-slate-900 dark:border-slate-700 dark:bg-slate-900/50 dark:text-slate-100'
                                }}"
                        >
                            <div class="mb-3 flex items-center justify-between gap-4">
                                <span class="text-sm font-bold uppercase tracking-wide {{ $isUser ? 'text-blue-100' : 'text-slate-500 dark:text-slate-400' }}">
                                    {{ $isUser ? ($chat->student->name ?? 'Studente') : ($isAssistant ? 'AI' : $message->role) }}
                                </span>

                                <span class="text-sm {{ $isUser ? 'text-blue-100' : 'text-slate-500 dark:text-slate-400' }}">
                                    {{ $message->sent_at ? \Carbon\Carbon::parse($message->sent_at)->format('d/m/Y H:i') : '' }}
                                </span>
                            </div>


                            <div class="prose prose-lg max-w-none dark:prose-invert prose-headings:font-bold prose-p:leading-7 prose-li:leading-7 {{ $isUser ? 'prose-invert' : '' }}">
                                {!! \Illuminate\Support\Str::markdown($message->content) !!}
                            </div>

                            <div class="mt-4 text-sm {{ $isUser ? 'text-blue-100' : 'text-slate-500 dark:text-slate-400' }}">
                                Token utilizzati: {{ $message->token_estimate }}
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 p-8 text-center text-slate-500 dark:border-slate-700 dark:text-slate-400">
                    Nessun messaggio trovato per questa chat.
                </div>
            @endforelse
        </div>
    </div>

    {{-- Valutazione docente --}}
    <div class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-800">
        <div class="mb-5 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                    Valutazione docente
                </h2>

                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Inserisci le valutazioni in trentesimi e un feedback sulla preparazione dell'utente.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($chat->evaluation_status === 'valutazioni_inserite')
                    <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-900/50 dark:text-green-300">
                        Valutazioni inserite
                    </span>
                @elseif ($chat->evaluation_status === 'valutazioni_incomplete')
                    <span class="rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-900/50 dark:text-yellow-300">
                        Valutazioni incomplete
                    </span>
                @else
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-700/50 dark:text-slate-300">
                        Non valutata
                    </span>
                @endif

                @if ($chat->evaluation)
                    <a
                        href="{{ route('chats.evaluation-pdf', $chat) }}"
                        class="rounded-lg bg-red-600 px-3 py-2 text-xs font-semibold text-white transition hover:bg-red-700 dark:bg-red-600 dark:hover:bg-red-500"
                    >
                        Esporta valutazione PDF
                    </a>
                @endif
            </div>
        </div>

        <form wire:submit="saveEvaluation" class="space-y-5">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        Soft skills /30
                    </label>

                    <input
                        type="number"
                        min="0"
                        max="30"
                        wire:model="softSkillsScore"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
                    >

                    @error('softSkillsScore')
                        <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        Hard skills /30
                    </label>

                    <input
                        type="number"
                        min="0"
                        max="30"
                        wire:model="hardSkillsScore"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
                    >

                    @error('hardSkillsScore')
                        <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                        Prompt /30
                    </label>

                    <input
                        type="number"
                        min="0"
                        max="30"
                        wire:model="promptScore"
                        class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
                    >

                    @error('promptScore')
                        <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-slate-700 dark:text-slate-200">
                    Feedback testuale
                </label>

                <textarea
                    rows="5"
                    wire:model="teacherFeedback"
                    placeholder="Scrivi un feedback sulla qualità della preparazione dell'utente..."
                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100"
                ></textarea>

                @error('teacherFeedback')
                    <p class="mt-1 text-sm text-red-500 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 dark:bg-blue-600 dark:hover:bg-blue-500"
                >
                    Salva valutazione
                </button>

                @if ($evaluationSaved)
                    <span class="text-sm font-medium text-green-600 dark:text-green-400">
                        Valutazione salvata correttamente.
                    </span>
                @endif
            </div>
        </form>
    </div>
</div>
