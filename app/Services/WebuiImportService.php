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

class WebuiImportService
{
    public function import(UploadedDatabase $uploadedDatabase): void
    {
        $path = Storage::path($uploadedDatabase->stored_path);

        if (! file_exists($path)) {
            throw new \RuntimeException('File webui.db non trovato.');
        }

        $pdo = new PDO('sqlite:' . $path);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        DB::transaction(function () use ($pdo, $uploadedDatabase) {
            $this->clearPreviousImport($uploadedDatabase);
            $this->importStudentsAndChats($pdo, $uploadedDatabase);
        });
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

        /*
         * Rimuove blocchi salvati da Open WebUI tipo:
         * <details type="reasoning" ...>
         *   ...
         * </details>
         */
        $content = preg_replace(
            '/<details\s+type=["\']reasoning["\'][^>]*>.*?<\/details>/is',
            '',
            $content
        );

        /*
         * Rimuove anche eventuali altri tag HTML rimasti.
         * Esempio: <summary>, <br>, ecc.
         */
        $content = strip_tags($content);

        /*
         * Normalizza spazi e righe vuote eccessive.
         */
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
