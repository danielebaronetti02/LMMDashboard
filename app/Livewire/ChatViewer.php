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
    public int $chatId;
    public array $selectedMessages = [];

    public bool $saved = false;
    public bool $evaluationSaved = false;
    public bool $isOwner = false;

    // NOTE: Il promptScore è stato rimosso da qui perché ora è globale sullo studente!
    public ?int $softSkillsScore = null;
    public ?int $hardSkillsScore = null;
    public ?string $teacherFeedback = null;

    public function mount(int $chatId): void
    {
        $this->chatId = $chatId;

        $this->authorizeChatAccess();
        $this->loadSelectedMessages();
        $this->loadEvaluationData();
    }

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
            $this->teacherFeedback = $evaluation->teacher_feedback;

            // La singola chat è considerata completa se ha Soft, Hard e il Feedback della chat stessa
            $this->evaluationSaved = $this->isEvaluationComplete();
        }
    }

    private function getChatMessageIds(): array
    {
        return ImportedMessage::where('imported_chat_id', $this->chatId)
            ->pluck('id')
            ->map(fn ($id) => (string) $id)
            ->toArray();
    }

    private function isEvaluationComplete(): bool
    {
        // Rimosso il controllo sul Prompt: la chat si chiude anche senza prompt
        return filled($this->softSkillsScore)
            && filled($this->hardSkillsScore)
            && filled($this->teacherFeedback);
    }

    public function toggleSelectAll(): void
    {
        $messageIds = $this->getChatMessageIds();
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

        if ($this->evaluationSaved) {
            session()->flash('error', 'La valutazione per questa conversazione è già stata completata.');
            return;
        }

        // Convalidiamo SOLO Soft Skills, Hard Skills e il Feedback specifico di QUESTA chat
        $this->validate([
            'softSkillsScore' => ['required', 'integer', 'min:0', 'max:30'],
            'hardSkillsScore' => ['required', 'integer', 'min:0', 'max:30'],
            'teacherFeedback' => ['required', 'string'],
        ], [
            'softSkillsScore.required' => 'Assegna un punteggio per le Soft Skills.',
            'softSkillsScore.integer'  => 'Il voto Soft Skills deve essere un numero intero.',
            'softSkillsScore.min'      => 'Il voto minimo consentito per le Soft Skills è 0.',
            'softSkillsScore.max'      => 'Il voto Soft Skills non può superare 30.',

            'hardSkillsScore.required' => 'Assegna un punteggio per le Hard Skills.',
            'hardSkillsScore.integer'  => 'Il voto Hard Skills deve essere un numero intero.',
            'hardSkillsScore.min'      => 'Il voto minimo consentito per le Hard Skills è 0.',
            'hardSkillsScore.max'      => 'Il voto Hard Skills non può superare 30.',

            'teacherFeedback.required' => 'Scrivi una nota o un feedback per questa specifica conversazione.',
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
                'teacher_feedback'    => $this->teacherFeedback,
                // L'inserimento del prompt_score da qui è stato rimosso permanentemente!
            ]
        );

        $isComplete = $this->isEvaluationComplete();

        $chat->update(['evaluation_status' => $isComplete ? 'valutata' : 'bozza']);

        $this->evaluationSaved = $isComplete;

        session()->flash('success', 'Valutazione della conversazione registrata con successo.');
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
                'name'  => $chat->student?->display_name,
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

        abort_unless($chat->student?->uploadedDatabase, 404, 'Dati della conversazione incompleti.');

        $database = $chat->student->uploadedDatabase;
        $sperimentazione = \App\Models\Sperimentazione::findOrFail($database->sperimentazione_id);

        $this->isOwner = $sperimentazione->user_id === Auth::id();
        $isShared = $sperimentazione->sharedWith()->where('users.id', Auth::id())->exists();

        abort_unless(
            $this->isOwner || $isShared,
            403,
            'Accesso negato: non hai il permesso di visualizzare questa conversazione.'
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
            ->get();

        return view('livewire.chat-viewer', [
            'chat'             => $chat,
            'messages'         => $chat->messages,
            'otherEvaluations' => $otherEvaluations,
        ]);
    }
}
