<?php

namespace App\Http\Controllers;

use App\Models\ImportedChat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    public function show(ImportedChat $chat)
    {
        $chat->load('student.uploadedDatabase');

        // Sicurezza: puoi leggere questa chat solo se hai caricato tu il database
        abort_unless(
            $chat->student &&
            $chat->student->uploadedDatabase &&
            $chat->student->uploadedDatabase->user_id === Auth::id(),
            403
        );

        return view('chats.show', [
            'chat' => $chat,
        ]);
    }

    public function downloadEvaluationPdf(ImportedChat $chat)
    {
        // Carica tutte le relazioni per il PDF
        $chat->load([
            'student.uploadedDatabase',
            'messages' => function ($query) {
                $query->orderBy('position');
            },
            'evaluation.teacher',
        ]);

        abort_unless(
            $chat->student &&
            $chat->student->uploadedDatabase &&
            $chat->student->uploadedDatabase->user_id === Auth::id(),
            403
        );

        abort_unless(
            $chat->evaluation,
            404,
            'Valutazione non presente per questa chat.'
        );

        // Genera il PDF dalla vista che abbiamo sistemato prima
        $pdf = Pdf::loadView('pdf.chat-evaluation', [
            'chat' => $chat,
            'student' => $chat->student,
            'evaluation' => $chat->evaluation,
            'teacher' => $chat->evaluation->teacher,
        ]);

        // Pulizia nome file
        $safeTitle = str($chat->title ?? 'chat')
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/i', '_')
            ->trim('_');

        $fileName = 'valutazione_chat_' . $chat->id . '_' . $safeTitle . '.pdf';

        return $pdf->download($fileName);
    }
}
