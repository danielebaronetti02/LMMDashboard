<?php

// Import dei model utilizzati
use App\Models\ChatEvaluation;
use App\Models\ExportedInteraction;
use App\Models\ImportedChat;
use App\Models\ImportedMessage;

// Import autenticazione Laravel
use Illuminate\Support\Facades\Auth;

// Import componente Livewire Volt
use Livewire\Volt\Component;

// Creazione componente anonimo Livewire
new class extends Component {

    // ID della chat corrente
    public int $chatId;

    // Array dei messaggi selezionati
    public array $selectedMessages = [];

    // Flag per mostrare messaggio di salvataggio export
    public bool $saved = false;

    // Valutazioni docente
    public ?int $softSkillsScore = null;
    public ?int $hardSkillsScore = null;
    public ?int $promptScore = null;

    // Feedback testuale docente
    public ?string $teacherFeedback = null;

    // Flag salvataggio valutazione
    public bool $evaluationSaved = false;

    // Metodo eseguito all'apertura della pagina
    public function mount(int $chatId): void
    {
        // Salva ID chat
        $this->chatId = $chatId;

        // Controlla autorizzazione accesso
        $this->authorizeChatAccess();

        // Recupera messaggi già selezionati dal database
        $this->selectedMessages = ExportedInteraction::where('imported_chat_id', $this->chatId)
            ->where('selected_by', Auth::id())
            ->pluck('imported_message_id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        // Carica chat e valutazione
        $chat = ImportedChat::with('evaluation')->findOrFail($this->chatId);

        $evaluation = $chat->evaluation;

        // Se esiste una valutazione, riempie i campi
        if ($evaluation) {
            $this->softSkillsScore = $evaluation->soft_skills_score;
            $this->hardSkillsScore = $evaluation->hard_skills_score;
            $this->promptScore = $evaluation->prompt_score;
            $this->teacherFeedback = $evaluation->teacher_feedback;
        }
    }

    // Seleziona o deseleziona tutti i messaggi
    public function toggleSelectAll(): void
    {
        // Recupera ID messaggi della chat
        $messageIds = ImportedMessage::where('imported_chat_id', $this->chatId)
            ->orderBy('position')
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        // Se tutto selezionato -> deseleziona
        if ($this->allMessagesSelected()) {
            $this->selectedMessages = [];
        } else {
            // Altrimenti seleziona tutto
            $this->selectedMessages = $messageIds;
        }

        // Reset messaggio salvataggio
        $this->saved = false;
    }

    // Controlla se tutti i messaggi sono selezionati
    public function allMessagesSelected(): bool
    {
        $messageIds = ImportedMessage::where('imported_chat_id', $this->chatId)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        sort($messageIds);

        $selected = array_map('strval', $this->selectedMessages);
        sort($selected);

        // Ritorna true se gli array coincidono
        return count($messageIds) > 0 && $messageIds === $selected;
    }

    // Salva valutazione docente
    public function saveEvaluation(): void
    {
        // Verifica autorizzazione
        $this->authorizeChatAccess();

        // Validazione input
        $this->validate([
            'softSkillsScore' => ['nullable', 'integer', 'min:0', 'max:30'],
            'hardSkillsScore' => ['nullable', 'integer', 'min:0', 'max:30'],
            'promptScore' => ['nullable', 'integer', 'min:0', 'max:30'],
            'teacherFeedback' => ['nullable', 'string'],
        ]);

        // Recupera chat
        $chat = ImportedChat::with('student')->findOrFail($this->chatId);

        // Aggiorna o crea valutazione
        $evaluation = ChatEvaluation::updateOrCreate(
            [
                'imported_chat_id' => $chat->id,
            ],
            [
                'imported_student_id' => $chat->imported_student_id,
                'evaluated_by' => Auth::id(),
                'soft_skills_score' => $this->softSkillsScore,
                'hard_skills_score' => $this->hardSkillsScore,
                'prompt_score' => $this->promptScore,
                'teacher_feedback' => $this->teacherFeedback,
            ]
        );

        // Controlla se tutti i campi sono compilati
        $isComplete = filled($evaluation->soft_skills_score)
            && filled($evaluation->hard_skills_score)
            && filled($evaluation->prompt_score)
            && filled($evaluation->teacher_feedback);

        // Aggiorna stato valutazione chat
        $chat->update([
            'evaluation_status' => $isComplete
                ? 'valutazioni_inserite'
                : 'valutazioni_incomplete',
        ]);

        // Mostra messaggio successo
        $this->evaluationSaved = true;
    }

    // Esporta messaggi selezionati in JSON
    public function exportSelectedInteractions()
    {
        // Controllo autorizzazione
        $this->authorizeChatAccess();

        // Recupera solo messaggi validi
        $validMessageIds = ImportedMessage::where('imported_chat_id', $this->chatId)
            ->whereIn('id', $this->selectedMessages)
            ->pluck('id')
            ->toArray();

        // Elimina selezioni rimosse
        ExportedInteraction::where('imported_chat_id', $this->chatId)
            ->where('selected_by', Auth::id())
            ->whereNotIn('imported_message_id', $validMessageIds)
            ->delete();

        // Salva nuove selezioni
        foreach ($validMessageIds as $messageId) {
            ExportedInteraction::firstOrCreate([
                'imported_chat_id' => $this->chatId,
                'imported_message_id' => $messageId,
                'selected_by' => Auth::id(),
            ]);
        }

        // Aggiorna array selezionati
        $this->selectedMessages = array_map('strval', $validMessageIds);

        // Mostra messaggio successo
        $this->saved = true;

        // Recupera chat con messaggi selezionati
        $chat = ImportedChat::with([
            'student',
            'messages' => function ($query) use ($validMessageIds) {
                $query->whereIn('id', $validMessageIds)
                    ->orderBy('position');
            },
        ])->findOrFail($this->chatId);

        // Creazione array JSON
        $data = [
            'student' => [
                'name' => $chat->student?->name,
                'email' => $chat->student?->email,
            ],
        ];

        // Nome file esportato
        $fileName = 'chat_export.json';

        // Download JSON
        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $fileName, [
            'Content-Type' => 'application/json',
        ]);
    }

    // Controllo accesso alla chat
    private function authorizeChatAccess(): void
    {
        $chat = ImportedChat::with('student.uploadedDatabase')
            ->findOrFail($this->chatId);

        // Blocca accesso se non autorizzato
        abort_unless(
            $chat->student &&
            $chat->student->uploadedDatabase &&
            $chat->student->uploadedDatabase->user_id === Auth::id(),
            403
        );
    }

    // Dati passati alla view
    public function with(): array
    {
        $chat = ImportedChat::with([
            'student',
            'evaluation.teacher',
            'messages' => function ($query) {
                $query->orderBy('position');
            },
        ])->findOrFail($this->chatId);

        return [
            'chat' => $chat,
            'messages' => $chat->messages,
        ];
    }
};
?>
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

        <div class="space-y-6"> {{-- Aumentato un po' lo spazio tra i messaggi --}}
            @forelse ($messages as $message)
                @php
                    $isUser = $message->role === 'user';
                    $isAssistant = $message->role === 'assistant';
                @endphp

                <div class="flex {{ $isUser ? 'justify-end' : 'justify-start' }}">
                    <div class="flex max-w-[85%] gap-3 {{ $isUser ? 'flex-row-reverse' : 'flex-row' }}"> {{-- Allargato lo spazio massimo al 85% --}}

                        {{-- Checkbox --}}
                        <div class="pt-3">
                            <input
                                type="checkbox"
                                wire:model.live="selectedMessages"
                                value="{{ $message->id }}"
                                class="h-5 w-5 rounded border-slate-300 text-blue-600 focus:ring-blue-500 dark:border-slate-600 dark:bg-slate-900"
                            > {{-- Checkbox leggermente più grande (h-5 w-5) --}}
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
                                {{-- Aumentato da text-xs a text-sm --}}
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

                            {{-- Aumentato da text-xs a text-sm --}}
                            <div class="mt-4 text-sm {{ $isUser ? 'text-blue-100' : 'text-slate-500 dark:text-slate-400' }}">
                                Token utilizzati: {{ $message->token_estimate }}

                                {{--
                                @if ($message->has_question)
                                    · <span class="font-semibold">domanda</span>
                                @endif
                                --}}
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
