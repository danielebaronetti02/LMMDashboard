<?php

namespace App\Livewire;

use App\Models\ChatEvaluation;
use App\Models\ExportedInteraction;
use App\Models\ImportedChat;
use App\Models\ImportedMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Component;

class ChatViewer extends Component
{
    // ID della chat corrente
    public int $chatId;

    // Array dei messaggi selezionati
    public array $selectedMessages = [];

    // Flag di stato
    public bool $saved = false;
    public bool $evaluationSaved = false;
    public bool $isOwner = false;

    // Valutazioni docente
    public ?int $softSkillsScore = null;
    public ?int $hardSkillsScore = null;
    public ?int $promptScore = null;
    public ?string $teacherFeedback = null;

    public function mount(int $chatId): void
    {
        $this->chatId = $chatId;

        $this->authorizeChatAccess();
        $this->loadSelectedMessages();
        $this->loadEvaluationData();
    }

    // --- METODI PRIVATI DI INIZIALIZZAZIONE (Clean Code) ---

    private function loadSelectedMessages(): void
    {
        $this->selectedMessages = ExportedInteraction::where('imported_chat_id', $this->chatId)
            ->where('selected_by', Auth::id())
            ->pluck('imported_message_id')
            ->map(fn ($id) => (string) $id)
            ->toArray();
    }

    private function loadEvaluationData(): void
    {
        $evaluation = ChatEvaluation::where('imported_chat_id', $this->chatId)
            ->where('evaluated_by', Auth::id())
            ->first();

        if ($evaluation) {
            $this->softSkillsScore = $evaluation->soft_skills_score;
            $this->hardSkillsScore = $evaluation->hard_skills_score;
            $this->promptScore     = $evaluation->prompt_score;
            $this->teacherFeedback = $evaluation->teacher_feedback;

            // Se tutti i campi sono pieni, consideriamo la valutazione "salvata/completa"
            $this->evaluationSaved = $this->isEvaluationComplete();
        }
    }

    private function getChatMessageIds(): array
    {
        // Unica query condivisa tra seleziona tutti e verifica selezione
        return ImportedMessage::where('imported_chat_id', $this->chatId)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();
    }

    private function isEvaluationComplete(): bool
    {
        return filled($this->softSkillsScore)
            && filled($this->hardSkillsScore)
            && filled($this->promptScore)
            && filled($this->teacherFeedback);
    }

    // --- AZIONI DELL'INTERFACCIA ---

    public function toggleSelectAll(): void
    {
        $messageIds = $this->getChatMessageIds();

        // Operatore ternario pulito: se tutto è selezionato, svuota; altrimenti seleziona tutto.
        $this->selectedMessages = $this->allMessagesSelected() ? [] : $messageIds;
        $this->saved = false;
    }

    public function allMessagesSelected(): bool
    {
        $messageIds = $this->getChatMessageIds();

        sort($messageIds);
        $selected = array_map('strval', $this->selectedMessages);
        sort($selected);

        return count($messageIds) > 0 && $messageIds === $selected;
    }

    public function saveEvaluation(): void
    {
        $this->authorizeChatAccess();

        // Lucchetto di sicurezza
        if ($this->evaluationSaved) {
            session()->flash('error', 'La valutazione definitiva è già stata inserita e non può essere modificata.');
            return;
        }

        $this->validate([
            'softSkillsScore' => ['nullable', 'integer', 'min:0', 'max:30'],
            'hardSkillsScore' => ['nullable', 'integer', 'min:0', 'max:30'],
            'promptScore'     => ['nullable', 'integer', 'min:0', 'max:30'],
            'teacherFeedback' => ['nullable', 'string'],
        ]);

        $chat = ImportedChat::findOrFail($this->chatId);

        ChatEvaluation::updateOrCreate(
            [
                'imported_chat_id' => $chat->id,
                'evaluated_by'     => Auth::id(),
            ],
            [
                'imported_student_id' => $chat->imported_student_id,
                'soft_skills_score'   => $this->softSkillsScore,
                'hard_skills_score'   => $this->hardSkillsScore,
                'prompt_score'        => $this->promptScore,
                'teacher_feedback'    => $this->teacherFeedback,
            ]
        );

        $isComplete = $this->isEvaluationComplete();

        // Aggiorna lo stato sul database per questa chat
        $chat->update(['evaluation_status' => $isComplete ? 'valutata' : 'bozza']);
        $this->evaluationSaved = $isComplete;

        if ($isComplete) {
            session()->flash('success', 'Valutazione salvata!');
        } else {
            $this->dispatch('evaluation-saved');
        }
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

        $chat = ImportedChat::with([
            'student',
            'messages' => fn ($query) => $query->whereIn('id', $validMessageIds)->orderBy('position'),
        ])->findOrFail($this->chatId);

        $data = [
            'student' => [
                'name'  => $chat->student?->display_name, // Usiamo l'accessor per JSON più pulito!
                'email' => $chat->student?->email,
            ],
            'chat_info' => [
                'title' => $chat->title,
                'model' => $chat->model_name,
            ],
            'selected_messages' => $chat->messages->map(fn ($msg) => [
                'role'    => $msg->role,
                'content' => $msg->content,
                'sent_at' => $msg->sent_at,
                'tokens'  => $msg->token_estimate,
            ])->toArray(),
        ];

        return response()->streamDownload(function () use ($data) {
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, "export_chat_{$chat->id}.json", [
            'Content-Type' => 'application/json',
        ]);
    }

    private function authorizeChatAccess(): void
    {
        $chat = ImportedChat::with('student.uploadedDatabase')->findOrFail($this->chatId);

        abort_unless($chat->student?->uploadedDatabase, 404, 'Dati della chat incompleti.');

        $database = $chat->student->uploadedDatabase;
        $sperimentazione = \App\Models\Sperimentazione::findOrFail($database->sperimentazione_id);

        $this->isOwner = $sperimentazione->user_id === Auth::id();
        $isShared = $sperimentazione->sharedWith()->where('users.id', Auth::id())->exists();

        abort_unless(
            $this->isOwner || $isShared,
            403,
            'Accesso negato: non hai il permesso di visualizzare questa chat.'
        );
    }

    public function render()
    {
        $chat = ImportedChat::with([
            'student',
            'messages' => fn ($query) => $query->orderBy('position'),
        ])->findOrFail($this->chatId);

        $otherEvaluations = \App\Models\ChatEvaluation::with('teacher')
            ->where('imported_chat_id', $this->chatId)
            ->where('evaluated_by', '!=', Auth::id())
            ->whereNotNull('soft_skills_score')
            ->whereNotNull('hard_skills_score')
            ->whereNotNull('prompt_score')
            ->get();

        return view('livewire.chat-viewer', [
            'chat'             => $chat,
            'messages'         => $chat->messages,
            'otherEvaluations' => $otherEvaluations,
        ]);
    }
}
