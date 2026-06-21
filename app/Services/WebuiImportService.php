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
        @set_time_limit(600);
        @ini_set('memory_limit', '1024M');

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

        $totalStudentInteractions = $studentMessages->count();

        $questionMessagesCount = $studentMessages
            ->filter(fn ($m) => $this->isQuestion($this->cleanMessageContent($m['content'] ?? '') ?? ''))
            ->count();

        $nonQuestionMessagesCount = max(0, $totalStudentInteractions - $questionMessagesCount);

        /*
         |--------------------------------------------------------------------------
         | CALCOLO TOKEN GENERICO
         |--------------------------------------------------------------------------
         | Questo metodo funziona meglio con database OpenWebUI diversi:
         |
         | - webui(1): prompt_tokens spesso contiene anche contesto/prompt di sistema.
         | - webui(2): prompt_tokens può rappresentare l'input reale dell'utente.
         |
         | Non stimiamo i token dal testo: usiamo solo i valori presenti nel DB.
         */
        $tokenData = $this->calculateGenericTokenData($orderedMessages);

        $studentTokenMap = $tokenData['student_token_map'];
        $assistantTokenMap = $tokenData['assistant_token_map'];

        $totalStudentTokens = $tokenData['student_tokens'];
        $totalAssistantTokens = $tokenData['assistant_tokens'];

        /*
         * Totale mostrato in dashboard:
         * token utente ricavati dal DB + token generati dall'assistente.
         *
         * Non usiamo la somma secca di tutti i prompt_tokens, perché nelle chat lunghe
         * conterebbe più volte il contesto.
         */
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

    private function calculateGenericTokenData($orderedMessages): array
    {
        $studentTokenMap = [];
        $assistantTokenMap = [];

        $totalAssistantTokens = 0;
        $totalApiTokens = 0;

        /*
         |--------------------------------------------------------------------------
         | PASSO 1: token diretti sui messaggi user
         |--------------------------------------------------------------------------
         | Se una versione di OpenWebUI salva i token direttamente sul messaggio user,
         | usiamo quelli. Sono la fonte migliore.
         */
        foreach ($orderedMessages as $message) {
            if (($message['role'] ?? '') !== 'user') {
                continue;
            }

            $messageId = $message['id'] ?? null;

            if (! $messageId) {
                continue;
            }

            $directUserTokens = $this->extractDirectUserTokens($message);

            if ($directUserTokens > 0) {
                $studentTokenMap[$messageId] = $directUserTokens;
            }
        }

        /*
         |--------------------------------------------------------------------------
         | PASSO 2: token salvati nei messaggi assistant
         |--------------------------------------------------------------------------
         | In OpenWebUI i valori reali sono quasi sempre dentro assistant.usage:
         |
         | - prompt_tokens / input_tokens
         | - completion_tokens / output_tokens
         | - total_tokens
         */
        $previousPromptTokens = null;
        $previousAssistantCompletionTokens = 0;

        foreach ($orderedMessages as $message) {
            if (($message['role'] ?? '') !== 'assistant') {
                continue;
            }

            $messageId = $message['id'] ?? null;

            if (! $messageId) {
                continue;
            }

            $promptTokens = $this->extractPromptTokens($message);
            $completionTokens = $this->extractCompletionTokens($message);
            $apiTotalTokens = $this->extractTotalTokens($message);

            if ($apiTotalTokens <= 0) {
                $apiTotalTokens = $promptTokens + $completionTokens;
            }

            $assistantTokenMap[$messageId] = $completionTokens;

            $totalAssistantTokens += $completionTokens;
            $totalApiTokens += $apiTotalTokens;

            $parentUserMessageId = $message['parentId'] ?? null;

            if ($parentUserMessageId && empty($studentTokenMap[$parentUserMessageId])) {
                /*
                 |--------------------------------------------------------------------------
                 | Caso A: primo turno
                 |--------------------------------------------------------------------------
                 | In webui(2), il primo prompt_tokens spesso è piccolo e rappresenta
                 | bene il primo input utente.
                 |
                 | In webui(1), invece, può includere prompt di sistema/persona.
                 */
                if ($previousPromptTokens === null) {
                    if ($this->firstPromptCanRepresentUserInput($promptTokens, $completionTokens)) {
                        $studentTokenMap[$parentUserMessageId] = $promptTokens;
                    }
                } else {
                    /*
                     |--------------------------------------------------------------------------
                     | Caso B: DB cumulativo classico
                     |--------------------------------------------------------------------------
                     | token nuovo utente =
                     | prompt corrente - prompt precedente - output assistant precedente
                     */
                    $classicDelta = $promptTokens - $previousPromptTokens - $previousAssistantCompletionTokens;

                    if ($classicDelta > 0) {
                        $studentTokenMap[$parentUserMessageId] = $classicDelta;
                    } else {
                        /*
                         |--------------------------------------------------------------------------
                         | Caso C: fallback per modelli cloud/reasoning
                         |--------------------------------------------------------------------------
                         | Alcuni modelli cloud non reinseriscono tutto l'output precedente
                         | nel prompt successivo, quindi il delta classico può diventare negativo.
                         */
                        $promptGrowth = $promptTokens - $previousPromptTokens;

                        if ($promptGrowth > 0) {
                            $studentTokenMap[$parentUserMessageId] = $promptGrowth;
                        }
                    }
                }
            }

            $previousPromptTokens = $promptTokens;
            $previousAssistantCompletionTokens = $completionTokens;
        }

        $totalStudentTokens = array_sum($studentTokenMap);

        return [
            'student_tokens'      => $totalStudentTokens,
            'assistant_tokens'    => $totalAssistantTokens,
            'api_total_tokens'    => $totalApiTokens,
            'student_token_map'   => $studentTokenMap,
            'assistant_token_map' => $assistantTokenMap,
        ];
    }

    private function firstPromptCanRepresentUserInput(int $promptTokens, int $completionTokens): bool
    {
        if ($promptTokens <= 0) {
            return false;
        }

        /*
         * Primo prompt piccolo: tipico dei DB webui(2) cloud.
         */
        if ($promptTokens <= 180) {
            return true;
        }

        /*
         * Se l'output è molto grande e il prompt è relativamente piccolo,
         * il prompt probabilmente è quasi tutto input utente.
         */
        if ($completionTokens > 0 && $promptTokens <= (int) ceil($completionTokens * 0.10)) {
            return true;
        }

        /*
         * Primo prompt alto: probabilmente contiene anche prompt di sistema,
         * contesto o impostazioni del personaggio/modello.
         */
        return false;
    }

    private function extractDirectUserTokens(array $message): int
    {
        $usage = $this->getUsage($message);

        return (int) (
            $message['tokens']
            ?? $message['token']
            ?? $message['token_estimate']
            ?? $usage['tokens']
            ?? $usage['total_tokens']
            ?? data_get($message, 'info.tokens')
            ?? data_get($message, 'info.token')
            ?? data_get($message, 'info.token_estimate')
            ?? data_get($message, 'info.usage.tokens')
            ?? data_get($message, 'info.usage.total_tokens')
            ?? 0
        );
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

    private function extractTotalTokens(array $message): int
    {
        $usage = $this->getUsage($message);

        return (int) (
            $usage['total_tokens']
            ?? data_get($message, 'info.usage.total_tokens')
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
