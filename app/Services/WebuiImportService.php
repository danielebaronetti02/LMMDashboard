<?php

namespace App\Services;

use App\Models\ImportedChat;
use App\Models\ImportedMessage;
use App\Models\ImportedStudent;
use App\Models\UploadedDatabase;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PDO;
use PDOException;

class WebuiImportService
{
    public function import(UploadedDatabase $uploadedDatabase): void
    {
        $path = Storage::path($uploadedDatabase->stored_path);

        if (! file_exists($path)) {
            throw new \RuntimeException('File non trovato.');
        }

        try {
            $pdo = new PDO('sqlite:' . $path);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (PDOException) {
            throw new \RuntimeException('Il file caricato non è un database SQLite valido.');
        }

        $this->validateCompatibility($pdo);

        DB::transaction(function () use ($pdo, $uploadedDatabase) {
            $this->importStudentsAndChats($pdo, $uploadedDatabase);
        });
    }

    private function validateCompatibility(PDO $pdo): void
    {
        $requiredTables = ['user', 'chat'];

        foreach ($requiredTables as $table) {
            if (! $this->tableExists($pdo, $table)) {
                throw new \RuntimeException("Database non compatibile: tabella '{$table}' mancante.");
            }
        }
    }

    private function tableExists(PDO $pdo, string $table): bool
    {
        $statement = $pdo->prepare("
            SELECT name
            FROM sqlite_master
            WHERE type = 'table'
            AND name = :table
            LIMIT 1
        ");

        $statement->execute(['table' => $table]);

        return $statement->fetchColumn() !== false;
    }

    private function importStudentsAndChats(PDO $pdo, UploadedDatabase $uploadedDatabase): void
    {
        $users = $pdo->query("
            SELECT id, name, email, role
            FROM user
            WHERE role = 'user'
        ")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($users as $user) {
            $student = ImportedStudent::updateOrCreate(
                [
                    'uploaded_database_id' => $uploadedDatabase->id,
                    'external_user_id'     => $user['id'],
                ],
                [
                    'anonymous_id' => $this->makeAnonymousId($user),
                    'name'         => $user['name'] ?? null,
                    'email'        => $user['email'] ?? null,
                ]
            );

            $chatStatement = $pdo->prepare("
                SELECT id, title, created_at, updated_at, chat
                FROM chat
                WHERE user_id = :user_id
                ORDER BY created_at ASC
            ");

            $chatStatement->execute(['user_id' => $user['id']]);

            $chats = $chatStatement->fetchAll(PDO::FETCH_ASSOC);

            foreach ($chats as $chatRow) {
                $this->importChat($uploadedDatabase, $student, $chatRow);
            }
        }
    }

    private function importChat(
        UploadedDatabase $uploadedDatabase,
        ImportedStudent $student,
        array $chatRow
    ): void {
        $chatJson = json_decode($chatRow['chat'] ?? '{}', true);

        if (! is_array($chatJson)) {
            $chatJson = [];
        }

        $messages = $chatJson['history']['messages'] ?? [];

        $orderedMessages = collect($messages)
            ->sortBy(fn ($m) => $m['timestamp'] ?? 0)
            ->values();

        $modelName = $chatJson['models'][0] ?? null;

        $firstTimestamp = $orderedMessages
            ->pluck('timestamp')
            ->filter(fn ($timestamp) => $timestamp !== null)
            ->min();

        $lastTimestamp = $orderedMessages
            ->pluck('timestamp')
            ->filter(fn ($timestamp) => $timestamp !== null)
            ->max();

        $studentMessages = $orderedMessages
            ->filter(fn ($m) => ($m['role'] ?? '') === 'user')
            ->values();

        $assistantMessages = $orderedMessages
            ->filter(fn ($m) => ($m['role'] ?? '') === 'assistant')
            ->values();

        $totalStudentInteractions = $studentMessages->count();

        $questionMessagesCount = $studentMessages
            ->filter(fn ($m) => $this->isQuestion($this->cleanMessageContent($m['content'] ?? '') ?? ''))
            ->count();

        $nonQuestionMessagesCount = max(0, $totalStudentInteractions - $questionMessagesCount);

        /*
         |--------------------------------------------------------------------------
         | Token presi dal database OpenWebUI
         |--------------------------------------------------------------------------
         | Nei messaggi assistant OpenWebUI salva usage:
         | - input_tokens / prompt_tokens
         | - output_tokens / completion_tokens
         | - total_tokens
         |
         | NON bisogna sommare prompt_tokens come token utente,
         | perché contiene prompt di sistema + cronologia + contesto.
         */

        $assistantTokenMap = $this->calculateAssistantTokenMap($orderedMessages);
        $studentTokenMap = $this->calculateStudentTokenMapFromPromptDeltas($orderedMessages);

        $totalAssistantTokens = array_sum($assistantTokenMap);
        $totalStudentTokens = array_sum($studentTokenMap);

        $totalConversationTokens = $totalStudentTokens + $totalAssistantTokens;

        $importedChat = ImportedChat::firstOrNew([
            'uploaded_database_id' => $uploadedDatabase->id,
            'external_chat_id'     => $chatRow['id'],
        ]);

        $isBrandNewChat = ! $importedChat->exists;

        $importedChat->fill([
            'imported_student_id'         => $student->id,
            'title'                       => $chatRow['title'] ?? null,
            'model_name'                  => $modelName,
            'started_at'                  => $firstTimestamp ? Carbon::createFromTimestamp($firstTimestamp) : null,
            'ended_at'                    => $lastTimestamp ? Carbon::createFromTimestamp($lastTimestamp) : null,
            'total_seconds'               => $firstTimestamp && $lastTimestamp ? $lastTimestamp - $firstTimestamp : 0,

            'total_student_interactions'  => $totalStudentInteractions,
            'question_messages_count'     => $questionMessagesCount,
            'non_question_messages_count' => $nonQuestionMessagesCount,

            'total_student_tokens'        => $totalStudentTokens,
            'total_tokens'                => $totalConversationTokens,
        ]);

        if ($isBrandNewChat) {
            $importedChat->evaluation_status = 'non_valutata';
        }

        $importedChat->save();

        $messagesBatch = [];
        $now = now()->format('Y-m-d H:i:s');

        foreach ($orderedMessages as $index => $message) {
            $cleanContent = $this->cleanMessageContent($message['content'] ?? null);
            $messageExternalId = $message['id'] ?? 'msg_index_' . $index;
            $role = $message['role'] ?? 'unknown';

            if ($role === 'assistant') {
                $msgTokenCount = $assistantTokenMap[$messageExternalId] ?? $this->extractCompletionTokens($message);
            } elseif ($role === 'user') {
                $msgTokenCount = $studentTokenMap[$messageExternalId] ?? 0;
            } else {
                $msgTokenCount = 0;
            }

            $sentAt = isset($message['timestamp'])
                ? Carbon::createFromTimestamp($message['timestamp'])->format('Y-m-d H:i:s')
                : null;

            $messagesBatch[] = [
                'imported_chat_id'           => $importedChat->id,
                'external_message_id'        => $messageExternalId,
                'parent_external_message_id' => $message['parentId'] ?? null,
                'role'                       => $role,
                'content'                    => $cleanContent,
                'sent_at'                    => $sentAt,
                'position'                   => $index + 1,
                'token_estimate'             => $msgTokenCount,
                'has_question'               => $role === 'user' && $this->isQuestion($cleanContent ?? ''),
                'created_at'                 => $now,
                'updated_at'                 => $now,
            ];
        }

        if (empty($messagesBatch)) {
            return;
        }

        if ($isBrandNewChat) {
            foreach (array_chunk($messagesBatch, 500) as $chunk) {
                ImportedMessage::insert($chunk);
            }
        } else {
            foreach ($messagesBatch as $item) {
                ImportedMessage::updateOrCreate(
                    [
                        'imported_chat_id'    => $item['imported_chat_id'],
                        'external_message_id' => $item['external_message_id'],
                    ],
                    $item
                );
            }
        }
    }

    private function calculateAssistantTokenMap($orderedMessages): array
    {
        $tokenMap = [];

        foreach ($orderedMessages as $message) {
            if (($message['role'] ?? '') !== 'assistant') {
                continue;
            }

            $messageId = $message['id'] ?? null;

            if (! $messageId) {
                continue;
            }

            $tokenMap[$messageId] = $this->extractCompletionTokens($message);
        }

        return $tokenMap;
    }

    private function calculateStudentTokenMapFromPromptDeltas($orderedMessages): array
    {
        $tokenMap = [];

        $previousPromptTokens = null;
        $previousAssistantOutputTokens = 0;

        foreach ($orderedMessages as $message) {
            if (($message['role'] ?? '') !== 'assistant') {
                continue;
            }

            $currentPromptTokens = $this->extractPromptTokens($message);
            $currentAssistantOutputTokens = $this->extractCompletionTokens($message);

            /*
             |--------------------------------------------------------------------------
             | Calcolo token studente
             |--------------------------------------------------------------------------
             | Il prompt del messaggio assistant corrente contiene:
             | - prompt precedente
             | - risposta assistant precedente
             | - nuovo messaggio user
             |
             | Quindi:
             | token user ≈ input_attuale - input_precedente - output_assistant_precedente
             |
             | Non usiamo una stima dal testo: usiamo solo i valori token salvati nel DB.
             */

            if ($previousPromptTokens !== null) {
                $studentTokens = max(
                    0,
                    $currentPromptTokens - $previousPromptTokens - $previousAssistantOutputTokens
                );

                $parentUserMessageId = $message['parentId'] ?? null;

                if ($parentUserMessageId) {
                    $tokenMap[$parentUserMessageId] = ($tokenMap[$parentUserMessageId] ?? 0) + $studentTokens;
                }
            }

            $previousPromptTokens = $currentPromptTokens;
            $previousAssistantOutputTokens = $currentAssistantOutputTokens;
        }

        return $tokenMap;
    }

    private function extractPromptTokens(array $message): int
    {
        $usage = $this->getUsage($message);

        return (int) (
            $usage['input_tokens']
            ?? $usage['prompt_tokens']
            ?? $usage['prompt_eval_count']
            ?? data_get($message, 'info.usage.input_tokens')
            ?? data_get($message, 'info.usage.prompt_tokens')
            ?? data_get($message, 'info.prompt_eval_count')
            ?? 0
        );
    }

    private function extractCompletionTokens(array $message): int
    {
        $usage = $this->getUsage($message);

        return (int) (
            $usage['output_tokens']
            ?? $usage['completion_tokens']
            ?? $usage['eval_count']
            ?? data_get($message, 'info.usage.output_tokens')
            ?? data_get($message, 'info.usage.completion_tokens')
            ?? data_get($message, 'info.eval_count')
            ?? 0
        );
    }

    private function getUsage(array $message): array
    {
        $usage = $message['usage'] ?? data_get($message, 'info.usage');

        if (is_string($usage)) {
            $decoded = json_decode($usage, true);

            return is_array($decoded) ? $decoded : [];
        }

        return is_array($usage) ? $usage : [];
    }

    private function isQuestion(?string $content): bool
    {
        $content = trim((string) $content);

        if ($content === '') {
            return false;
        }

        return str_contains($content, '?');
    }

    private function cleanMessageContent(?string $content): ?string
    {
        if ($content === null) {
            return null;
        }

        $content = preg_replace(
            '/<details\s+type=["\']reasoning["\'][^>]*>.*?<\/details>/is',
            '',
            $content
        );

        $content = strip_tags($content);
        $content = preg_replace("/\n{3,}/", "\n\n", $content);

        return trim($content);
    }

    private function makeAnonymousId(array $user): string
    {
        if (! empty($user['name'])) {
            return $user['name'];
        }

        if (! empty($user['email'])) {
            return explode('@', $user['email'])[0];
        }

        return $user['id'];
    }
}
