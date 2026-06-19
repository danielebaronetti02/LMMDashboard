<?php

namespace App\Livewire;

use App\Models\ChatEvaluation;
use App\Models\ExportedInteraction;
use App\Models\ImportedChat;
use App\Models\ImportedMessage;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ChatManager extends Component
{
    public int $chatId;
    public array $selectedMessages = [];
    public bool $saved = false;
    public bool $evaluationSaved = false;

    public ?int $softSkillsScore = null;
    public ?int $hardSkillsScore = null;
    public ?int $promptScore = null;
    public ?string $teacherFeedback = null;

    public function mount(int $chatId): void
    {
        $this->chatId = $chatId;

        $this->authorizeChatAccess();
        $this->loadInitialData();
    }

    private function loadInitialData(): void
    {
        $this->selectedMessages = ExportedInteraction::where('imported_chat_id', $this->chatId)
            ->where('selected_by', Auth::id())
            ->pluck('imported_message_id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        $evaluation = ChatEvaluation::where('imported_chat_id', $this->chatId)->first();

        if ($evaluation) {
            $this->softSkillsScore = $evaluation->soft_skills_score;
            $this->hardSkillsScore = $evaluation->hard_skills_score;
            $this->promptScore     = $evaluation->prompt_score;
            $this->teacherFeedback = $evaluation->teacher_feedback;
        }
    }

    public function toggleSelectAll(): void
    {
        $messageIds = ImportedMessage::where('imported_chat_id', $this->chatId)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();

        $this->selectedMessages = $this->allMessagesSelected() ? [] : $messageIds;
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
            'promptScore'     => ['nullable', 'integer', 'min:0', 'max:30'],
            'teacherFeedback' => ['nullable', 'string'],
        ]);

        $chat = ImportedChat::findOrFail($this->chatId);

        $evaluation = ChatEvaluation::updateOrCreate(
            ['imported_chat_id' => $chat->id],
            [
                'imported_student_id' => $chat->imported_student_id,
                'evaluated_by'        => Auth::id(),
                'soft_skills_score'   => $this->softSkillsScore,
                'hard_skills_score'   => $this->hardSkillsScore,
                'prompt_score'        => $this->promptScore,
                'teacher_feedback'    => $this->teacherFeedback,
            ]
        );

        $isComplete = filled($evaluation->soft_skills_score)
            && filled($evaluation->hard_skills_score)
            && filled($evaluation->prompt_score)
            && filled($evaluation->teacher_feedback);

        $chat->update([
            'evaluation_status' => $isComplete ? 'valutazioni_inserite' : 'valutazioni_incomplete',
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
                'imported_chat_id'    => $this->chatId,
                'imported_message_id' => $messageId,
                'selected_by'         => Auth::id(),
            ]);
        }

        $this->selectedMessages = array_map('strval', $validMessageIds);
        $this->saved = true;

        $chat = ImportedChat::with('student')->findOrFail($this->chatId);

        $data = [
            'student' => [
                'name'  => $chat->student?->name,
                'email' => $chat->student?->email,
            ],
        ];

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, 'chat_export.json', [
            'Content-Type' => 'application/json',
        ]);
    }

    private function authorizeChatAccess(): void
    {
        $chat = ImportedChat::with('student.uploadedDatabase')->findOrFail($this->chatId);

        // Clean Code: Uso dell'operatore Null-Safe (?->) al posto di continui &&
        abort_unless(
            $chat->student?->uploadedDatabase?->user_id === Auth::id(),
            403
        );
    }

    public function with(): array
    {
        $chat = ImportedChat::with([
            'student',
            'evaluation.teacher',
            'messages' => fn ($query) => $query->orderBy('position'),
        ])->findOrFail($this->chatId);

        return [
            'chat'     => $chat,
            'messages' => $chat->messages,
        ];
    }
}
