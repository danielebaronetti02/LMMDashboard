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

        $messages = $chatJson['history']['messages'] ?? [];

        $orderedMessages = collect($messages)
            ->sortBy(fn ($m) => $m['timestamp'] ?? 0)
            ->values();

        $modelName = $chatJson['models'][0] ?? null;

        $firstTimestamp = $orderedMessages->min(fn ($m) => $m['timestamp'] ?? null);
        $lastTimestamp = $orderedMessages->max(fn ($m) => $m['timestamp'] ?? null);

        $studentMessages = $orderedMessages->where('role', 'user');

        // 🔥 TOKEN TOTALI UTENTE (REALE DAL JSON)
        $totalStudentTokens = $studentMessages->sum(function ($message) {
            return $this->extractTokens($message);
        });

        // 🔥 TOKEN TOTALI CHAT (REALE DAL JSON)
        $totalTokens = $orderedMessages->sum(function ($message) {
            return $this->extractTokens($message);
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
            'question_messages_count' => $studentMessages->filter(fn ($m) => str_contains($m['content'] ?? '', '?'))->count(),
            'non_question_messages_count' => $studentMessages->count(),
            'total_student_tokens' => $totalStudentTokens,
            'total_tokens' => $totalTokens,
            'evaluation_status' => 'non_valutata',
        ]);

        foreach ($orderedMessages as $index => $message) {

            $cleanContent = $this->cleanMessageContent($message['content'] ?? null);

            ImportedMessage::create([
                'imported_chat_id' => $importedChat->id,
                'external_message_id' => $message['id'] ?? uniqid('msg_', true),
                'parent_external_message_id' => $message['parentId'] ?? null,
                'role' => $message['role'] ?? 'unknown',
                'content' => $cleanContent,
                'sent_at' => isset($message['timestamp'])
                    ? Carbon::createFromTimestamp($message['timestamp'])
                    : null,
                'position' => $index + 1,

                // ✅ TOKEN REALI DAL JSON
                'token_estimate' => $this->extractTokens($message),

                'has_question' => str_contains($cleanContent ?? '', '?'),
            ]);
        }
    }

    /**
     * FUNZIONE CHE LEGGE I TOKEN DAL JSON
     */
    private function extractTokens(array $message): int
    {
        return $message['tokens']
            ?? $message['token']
            ?? $message['usage']['total_tokens']
            ?? $message['usage']['tokens']
            ?? 0;
    }

    private function cleanMessageContent(?string $content): ?string
    {
        if ($content === null) return null;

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
        if (! empty($user['name'])) return $user['name'];
        if (! empty($user['email'])) return explode('@', $user['email'])[0];
        return $user['id'];
    }
}
