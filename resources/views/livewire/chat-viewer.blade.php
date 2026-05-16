<?php

use App\Models\ChatEvaluation;
use App\Models\ExportedInteraction;
use App\Models\ImportedChat;
use App\Models\ImportedMessage;
use Illuminate\Support\Facades\Auth;
use Livewire\Volt\Component;

new class extends Component {
    public int $chatId;

    public array $selectedMessages = [];

    public bool $saved = false;

    public ?int $softSkillsScore = null;

    public ?int $hardSkillsScore = null;

    public ?int $promptScore = null;

    public ?string $teacherFeedback = null;

    public bool $evaluationSaved = false;

    public function mount(int $chatId): void
    {
        $this->chatId = $chatId;

        $this->authorizeChatAccess();

        $this->selectedMessages = ExportedInteraction::where('imported_chat_id', $this->chatId)
            ->where('selected_by', Auth::id())
            ->pluck('imported_message_id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        $chat = ImportedChat::with('evaluation')->findOrFail($this->chatId);

        $evaluation = $chat->evaluation;

        if ($evaluation) {
            $this->softSkillsScore = $evaluation->soft_skills_score;
            $this->hardSkillsScore = $evaluation->hard_skills_score;
            $this->promptScore = $evaluation->prompt_score;
            $this->teacherFeedback = $evaluation->teacher_feedback;
        }
    }

    public function toggleSelectAll(): void
    {
        $messageIds = ImportedMessage::where('imported_chat_id', $this->chatId)
            ->orderBy('position')
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        if ($this->allMessagesSelected()) {
            $this->selectedMessages = [];
        } else {
            $this->selectedMessages = $messageIds;
        }

        $this->saved = false;
    }

    public function allMessagesSelected(): bool
    {
        $messageIds = ImportedMessage::where('imported_chat_id', $this->chatId)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        sort($messageIds);

        $selected = array_map('strval', $this->selectedMessages);
        sort($selected);

        return count($messageIds) > 0 && $messageIds === $selected;
    }

    public function saveEvaluation(): void
    {
        $this->authorizeChatAccess();

        $this->validate([
            'softSkillsScore' => ['nullable', 'integer', 'min:0', 'max:30'],
            'hardSkillsScore' => ['nullable', 'integer', 'min:0', 'max:30'],
            'promptScore' => ['nullable', 'integer', 'min:0', 'max:30'],
            'teacherFeedback' => ['nullable', 'string'],
        ]);

        $chat = ImportedChat::with('student')->findOrFail($this->chatId);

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

        $isComplete = filled($evaluation->soft_skills_score)
            && filled($evaluation->hard_skills_score)
            && filled($evaluation->prompt_score)
            && filled($evaluation->teacher_feedback);

        $chat->update([
            'evaluation_status' => $isComplete
                ? 'valutazioni_inserite'
                : 'valutazioni_incomplete',
        ]);

        $this->evaluationSaved = true;
    }

    public function exportSelectedInteractions()
    {
        $this->authorizeChatAccess();

        $validMessageIds = ImportedMessage::where('imported_chat_id', $this->chatId)
            ->whereIn('id', $this->selectedMessages)
            ->pluck('id')
            ->toArray();

        ExportedInteraction::where('imported_chat_id', $this->chatId)
            ->where('selected_by', Auth::id())
            ->whereNotIn('imported_message_id', $validMessageIds)
            ->delete();

        foreach ($validMessageIds as $messageId) {
            ExportedInteraction::firstOrCreate([
                'imported_chat_id' => $this->chatId,
                'imported_message_id' => $messageId,
                'selected_by' => Auth::id(),
            ]);
        }

        $this->selectedMessages = array_map('strval', $validMessageIds);
        $this->saved = true;

        $chat = ImportedChat::with([
            'student',
            'messages' => function ($query) use ($validMessageIds) {
                $query->whereIn('id', $validMessageIds)
                    ->orderBy('position');
            },
        ])->findOrFail($this->chatId);

        $data = [
            'student' => [
                'name' => $chat->student?->name,
                'email' => $chat->student?->email,
            ],

            'chat' => [
                'id' => $chat->id,
                'title' => $chat->title,
                'model_name' => $chat->model_name,
                'evaluation_status' => $chat->evaluation_status,
            ],

            'telemetry' => [
                'total_seconds' => $chat->total_seconds,
                'total_user_interactions' => $chat->total_student_interactions,
                'question_messages_count' => $chat->question_messages_count,
                'non_question_messages_count' => $chat->non_question_messages_count,
                'total_user_tokens' => $chat->total_student_tokens,
                'total_tokens' => $chat->total_tokens,
            ],

            'selected_interactions' => $chat->messages
                ->map(function ($message) {
                    return [
                        'message_id' => $message->id,
                        'role' => $message->role,
                        'content' => $message->content,
                        'sent_at' => $message->sent_at,
                        'token_estimate' => $message->token_estimate,
                        'has_question' => $message->has_question,
                    ];
                })
                ->values(),
        ];

        $safeTitle = str($chat->title ?? 'chat')
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/i', '_')
            ->trim('_');

        $fileName = 'chat_' . $chat->id . '_' . $safeTitle . '_interazioni.json';

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $fileName, [
            'Content-Type' => 'application/json',
        ]);
    }

    private function authorizeChatAccess(): void
    {
        $chat = ImportedChat::with('student.uploadedDatabase')
            ->findOrFail($this->chatId);

        abort_unless(
            $chat->student &&
            $chat->student->uploadedDatabase &&
            $chat->student->uploadedDatabase->user_id === Auth::id(),
            403
        );
    }

    public function with(): array
    {
        $chat = ImportedChat::with([
            'student',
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
            <h1 class="text-3xl font-bold text-neutral-900 dark:text-neutral-100">
                {{ filled($chat->title) ? $chat->title : 'Chat senza titolo' }}
            </h1>

            <p class="mt-2 text-sm text-neutral-500 dark:text-neutral-400">
                Studente:
                <span class="font-semibold text-neutral-700 dark:text-neutral-200">
                    {{ filled($chat->student?->name) ? $chat->student->name : $chat->student?->email }}
                </span>
            </p>

            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                Modello:
                <span class="font-semibold text-neutral-700 dark:text-neutral-200">
                    {{ $chat->model_name ?? '—' }}
                </span>
            </p>

            <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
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
                    <span class="font-semibold text-neutral-500 dark:text-neutral-400">
                        Non valutata
                    </span>
                @endif
            </p>
        </div>

        <a
            href="{{ route('students.chats', $chat->student) }}"
            class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800"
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
        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Tempo totale
            </p>

            <p class="mt-1 text-2xl font-bold text-neutral-900 dark:text-neutral-100">
                {{ $formattedTime }}
            </p>
        </div>

        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Interazioni utente
            </p>

            <p class="mt-1 text-2xl font-bold text-neutral-900 dark:text-neutral-100">
                {{ $chat->total_student_interactions }}
            </p>
        </div>

        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Domande
            </p>

            <p class="mt-1 text-2xl font-bold text-neutral-900 dark:text-neutral-100">
                {{ $chat->question_messages_count }}
            </p>
        </div>

        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Messaggi senza domanda
            </p>

            <p class="mt-1 text-2xl font-bold text-neutral-900 dark:text-neutral-100">
                {{ $chat->non_question_messages_count }}
            </p>
        </div>

        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Token utente stimati
            </p>

            <p class="mt-1 text-2xl font-bold text-neutral-900 dark:text-neutral-100">
                {{ $chat->total_student_tokens }}
            </p>
        </div>

        <div class="rounded-xl border border-neutral-200 bg-white p-4 dark:border-neutral-700 dark:bg-neutral-900">
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Token totali stimati
            </p>

            <p class="mt-1 text-2xl font-bold text-neutral-900 dark:text-neutral-100">
                {{ $chat->total_tokens }}
            </p>
        </div>
    </div>

    {{-- Valutazione docente --}}
    <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
        <div class="mb-5 flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="text-xl font-bold text-neutral-900 dark:text-neutral-100">
                    Valutazione docente
                </h2>

                <p class="mt-1 text-sm text-neutral-500 dark:text-neutral-400">
                    Inserisci le valutazioni in trentesimi e un feedback sulla preparazione dello studente.
                </p>
            </div>

            <div>
                @if ($chat->evaluation_status === 'valutazioni_inserite')
                    <span class="rounded-full bg-green-50 px-3 py-1 text-xs font-semibold text-green-700 dark:bg-green-950 dark:text-green-300">
                        Valutazioni inserite
                    </span>
                @elseif ($chat->evaluation_status === 'valutazioni_incomplete')
                    <span class="rounded-full bg-yellow-50 px-3 py-1 text-xs font-semibold text-yellow-700 dark:bg-yellow-950 dark:text-yellow-300">
                        Valutazioni incomplete
                    </span>
                @else
                    <span class="rounded-full bg-neutral-100 px-3 py-1 text-xs font-semibold text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                        Non valutata
                    </span>
                @endif
            </div>
        </div>

        <form wire:submit="saveEvaluation" class="space-y-5">
            <div class="grid gap-4 md:grid-cols-3">
                <div>
                    <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">
                        Soft skills /30
                    </label>

                    <input
                        type="number"
                        min="0"
                        max="30"
                        wire:model="softSkillsScore"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100"
                    >

                    @error('softSkillsScore')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">
                        Hard skills /30
                    </label>

                    <input
                        type="number"
                        min="0"
                        max="30"
                        wire:model="hardSkillsScore"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100"
                    >

                    @error('hardSkillsScore')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">
                        Prompt /30
                    </label>

                    <input
                        type="number"
                        min="0"
                        max="30"
                        wire:model="promptScore"
                        class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100"
                    >

                    @error('promptScore')
                        <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div>
                <label class="mb-1 block text-sm font-medium text-neutral-700 dark:text-neutral-200">
                    Feedback testuale
                </label>

                <textarea
                    rows="5"
                    wire:model="teacherFeedback"
                    placeholder="Scrivi un feedback sulla qualità della preparazione dello studente..."
                    class="w-full rounded-lg border border-neutral-300 px-3 py-2 text-sm dark:border-neutral-700 dark:bg-neutral-950 dark:text-neutral-100"
                ></textarea>

                @error('teacherFeedback')
                    <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                @enderror
            </div>

            <div class="flex items-center gap-3">
                <button
                    type="submit"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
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

    {{-- Barra esportazione --}}
    <div class="sticky top-4 z-40 rounded-xl border border-neutral-200 bg-white/95 p-4 shadow-sm backdrop-blur dark:border-neutral-700 dark:bg-neutral-900/95">
        <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
                <p class="font-semibold text-neutral-900 dark:text-neutral-100">
                    Interazioni selezionate: {{ count($selectedMessages) }}
                </p>

                <p class="text-sm text-neutral-500 dark:text-neutral-400">
                    Seleziona i messaggi rilevanti. Cliccando sul pulsante verranno salvati su MySQL ed esportati in JSON.
                </p>
            </div>

            <div class="flex flex-wrap gap-2">
                <button
                    type="button"
                    wire:click="toggleSelectAll"
                    class="rounded-lg border border-neutral-300 px-4 py-2 text-sm font-semibold text-neutral-700 transition hover:bg-neutral-100 dark:border-neutral-700 dark:text-neutral-200 dark:hover:bg-neutral-800"
                >
                    {{ $this->allMessagesSelected() ? 'Deseleziona tutto' : 'Seleziona tutto' }}
                </button>

                <button
                    type="button"
                    wire:click="exportSelectedInteractions"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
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
    <div class="rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-900">
        <h2 class="mb-6 text-xl font-bold text-neutral-900 dark:text-neutral-100">
            Conversazione
        </h2>

        <div class="space-y-5">
            @forelse ($messages as $message)
                @php
                    $isUser = $message->role === 'user';
                    $isAssistant = $message->role === 'assistant';
                @endphp

                <div class="flex {{ $isUser ? 'justify-end' : 'justify-start' }}">
                    <div class="flex max-w-[75%] gap-3 {{ $isUser ? 'flex-row-reverse' : 'flex-row' }}">

                        {{-- Checkbox --}}
                        <div class="pt-3">
                            <input
                                type="checkbox"
                                wire:model.live="selectedMessages"
                                value="{{ $message->id }}"
                                class="h-4 w-4 rounded border-neutral-300 text-blue-600 focus:ring-blue-500"
                            >
                        </div>

                        {{-- Bubble --}}
                        <div
                            class="rounded-2xl border px-5 py-4 shadow-sm
                                {{ $isUser
                                    ? 'border-blue-200 bg-blue-600 text-white dark:border-blue-800 dark:bg-blue-700'
                                    : 'border-neutral-200 bg-neutral-100 text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100'
                                }}"
                        >
                            <div class="mb-2 flex items-center justify-between gap-4">
                                <span class="text-xs font-bold uppercase tracking-wide {{ $isUser ? 'text-blue-100' : 'text-neutral-500 dark:text-neutral-400' }}">
                                    {{ $isUser ? 'Studente' : ($isAssistant ? 'AI' : $message->role) }}
                                </span>

                                <span class="text-xs {{ $isUser ? 'text-blue-100' : 'text-neutral-500 dark:text-neutral-400' }}">
                                    {{ $message->sent_at ? \Carbon\Carbon::parse($message->sent_at)->format('d/m/Y H:i') : '' }}
                                </span>
                            </div>

                            <div class="prose prose-sm max-w-none whitespace-pre-wrap break-words dark:prose-invert {{ $isUser ? 'prose-invert' : '' }}">
                                {{ $message->content }}
                            </div>

                            <div class="mt-3 text-xs {{ $isUser ? 'text-blue-100' : 'text-neutral-500 dark:text-neutral-400' }}">
                                Token stimati: {{ $message->token_estimate }}

                                @if ($message->has_question)
                                    · domanda
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-neutral-200 p-8 text-center text-neutral-500 dark:border-neutral-700 dark:text-neutral-400">
                    Nessun messaggio trovato per questa chat.
                </div>
            @endforelse
        </div>
    </div>
</div>
