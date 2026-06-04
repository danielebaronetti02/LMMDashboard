<?php

namespace App\Livewire;

use App\Models\ChatEvaluation;
use App\Models\ExportedInteraction;
use App\Models\ImportedChat;
use App\Models\ImportedMessage;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ChatViewer extends Component
{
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

        // --- CORREZIONE: Creazione array JSON completo ---
        $data = [
            'student' => [
                'name' => $chat->student?->name,
                'email' => $chat->student?->email,
            ],
            'chat_info' => [
                'title' => $chat->title,
                'model' => $chat->model_name,
            ],
            // Mappiamo i messaggi per estrarre i dati utili in modo pulito
            'selected_messages' => $chat->messages->map(function ($message) {
                return [
                    'role' => $message->role,
                    'content' => $message->content,
                    'sent_at' => $message->sent_at,
                    'tokens' => $message->token_estimate,
                ];
            })->toArray(),
        ];

        // Nome file esportato dinamico (es: export_chat_15.json)
        $fileName = 'export_chat_' . $chat->id . '.json';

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

    // Collega i dati alla vista
    public function render()
    {
        $chat = ImportedChat::with([
            'student',
            'evaluation.teacher',
            'messages' => function ($query) {
                $query->orderBy('position');
            },
        ])->findOrFail($this->chatId);

        return view('livewire.chat-viewer', [
            'chat' => $chat,
            'messages' => $chat->messages,
        ]);
    }
}
