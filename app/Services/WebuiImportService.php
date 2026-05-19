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
            $this->clearPreviousImport($uploadedDatabase);
            $this->importStudentsAndChats($pdo, $uploadedDatabase);
        });
    }

    private function validateCompatibility(PDO $pdo): void
    {
        $requiredTables = [
            'user',
            'chat',
        ];

        foreach ($requiredTables as $table) {
            if (! $this->tableExists($pdo, $table)) {
                throw new \RuntimeException("Database non compatibile: tabella '{$table}' mancante.");
            }
        }

        $this->assertColumnsExist($pdo, 'user', [
            'id',
            'name',
            'email',
            'role',
        ]);

        $this->assertColumnsExist($pdo, 'chat', [
            'id',
            'user_id',
            'title',
            'created_at',
            'updated_at',
            'chat',
        ]);

        $usersCount = (int) $pdo->query("
            SELECT COUNT(*)
            FROM user
            WHERE role = 'user'
        ")->fetchColumn();

        if ($usersCount === 0) {
            throw new \RuntimeException('Database non compatibile: non sono presenti utenti con ruolo user.');
        }

        $chatRows = $pdo->query("
            SELECT chat
            FROM chat
            WHERE chat IS NOT NULL
            LIMIT 5
        ")->fetchAll(PDO::FETCH_ASSOC);

        if (count($chatRows) === 0) {
            throw new \RuntimeException('Database non compatibile: non sono presenti chat leggibili.');
        }

        $hasValidChatJson = false;

        foreach ($chatRows as $row) {
            $decoded = json_decode($row['chat'] ?? '', true);

            if (
                is_array($decoded) &&
                isset($decoded['history']) &&
                isset($decoded['history']['messages']) &&
                is_array($decoded['history']['messages'])
            ) {
                $hasValidChatJson = true;
                break;
            }
        }

        if (! $hasValidChatJson) {
            throw new \RuntimeException('Database non compatibile: il campo chat non contiene la struttura JSON attesa.');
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

        $statement->execute([
            'table' => $table,
        ]);

        return $statement->fetchColumn() !== false;
    }

    private function assertColumnsExist(PDO $pdo, string $table, array $requiredColumns): void
    {
        $columns = $pdo->query("PRAGMA table_info({$table})")
            ->fetchAll(PDO::FETCH_ASSOC);

        $existingColumns = array_column($columns, 'name');

        foreach ($requiredColumns as $column) {
            if (! in_array($column, $existingColumns, true)) {
                throw new \RuntimeException("Database non compatibile: nella tabella '{$table}' manca la colonna '{$column}'.");
            }
        }
    }

    private function clearPreviousImport(UploadedDatabase $uploadedDatabase): void
    {
        ImportedStudent::where('uploaded_database_id', $uploadedDatabase->id)->delete();
    }

    private function importStudentsAndChats(PDO $pdo, UploadedDatabase $uploadedDatabase): void
    {
        $users = $pdo->query("
            SELECT id, name, email, role
            FROM user
            WHERE role = 'user'
        ")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($users as $user) {
            $student = ImportedStudent::create([
                'uploaded_database_id' => $uploadedDatabase->id,
                'external_user_id' => $user['id'],
                'anonymous_id' => $this->makeAnonymousId($user),
                'name' => $user['name'] ?? null,
                'email' => $user['email'] ?? null,
            ]);

            $chatStatement = $pdo->prepare("
                SELECT id, title, created_at, updated_at, chat
                FROM chat
                WHERE user_id = :user_id
                ORDER BY created_at ASC
            ");

            $chatStatement->execute([
                'user_id' => $user['id'],
            ]);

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

        $messages = $chatJson['history']['messages'] ?? [];

        $orderedMessages = collect($messages)
            ->sortBy(fn ($message) => $message['timestamp'] ?? 0)
            ->values();

        $modelName = $chatJson['models'][0] ?? null;

        $firstTimestamp = $orderedMessages->min(fn ($message) => $message['timestamp'] ?? null);
        $lastTimestamp = $orderedMessages->max(fn ($message) => $message['timestamp'] ?? null);

        $studentMessages = $orderedMessages->where('role', 'user');

        $questionMessagesCount = $studentMessages
            ->filter(function ($message) {
                $cleanContent = $this->cleanMessageContent($message['content'] ?? null);

                return str_contains($cleanContent ?? '', '?');
            })
            ->count();

        $nonQuestionMessagesCount = $studentMessages->count() - $questionMessagesCount;

        $totalStudentTokens = $studentMessages
            ->sum(function ($message) {
                $cleanContent = $this->cleanMessageContent($message['content'] ?? null);

                return $this->estimateTokens($cleanContent ?? '');
            });

        $totalTokens = $orderedMessages
            ->sum(function ($message) {
                $cleanContent = $this->cleanMessageContent($message['content'] ?? null);

                return $this->estimateTokens($cleanContent ?? '');
            });

        $importedChat = ImportedChat::create([
            'uploaded_database_id' => $uploadedDatabase->id,
            'imported_student_id' => $student->id,
            'external_chat_id' => $chatRow['id'],
            'title' => $chatRow['title'] ?? null,
            'model_name' => $modelName,
            'started_at' => $firstTimestamp ? Carbon::createFromTimestamp($firstTimestamp) : null,
            'ended_at' => $lastTimestamp ? Carbon::createFromTimestamp($lastTimestamp) : null,
            'total_seconds' => $firstTimestamp && $lastTimestamp ? $lastTimestamp - $firstTimestamp : 0,
            'total_student_interactions' => $studentMessages->count(),
            'question_messages_count' => $questionMessagesCount,
            'non_question_messages_count' => $nonQuestionMessagesCount,
            'total_student_tokens' => $totalStudentTokens,
            'total_tokens' => $totalTokens,
            'evaluation_status' => 'non_valutata',
        ]);

        foreach ($orderedMessages as $index => $message) {
            $cleanContent = $this->cleanMessageContent($message['content'] ?? null);

            ImportedMessage::create([
                'imported_chat_id' => $importedChat->id,
                'external_message_id' => $message['id'] ?? uniqid('message_', true),
                'parent_external_message_id' => $message['parentId'] ?? null,
                'role' => $message['role'] ?? 'unknown',
                'content' => $cleanContent,
                'sent_at' => isset($message['timestamp'])
                    ? Carbon::createFromTimestamp($message['timestamp'])
                    : null,
                'position' => $index + 1,
                'token_estimate' => $this->estimateTokens($cleanContent ?? ''),
                'has_question' => str_contains($cleanContent ?? '', '?'),
            ]);
        }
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

    private function estimateTokens(string $text): int
    {
        $cleanText = trim(strip_tags($text));

        if ($cleanText === '') {
            return 0;
        }

        $words = str_word_count($cleanText);

        return (int) ceil($words * 1.3);
    }
}
