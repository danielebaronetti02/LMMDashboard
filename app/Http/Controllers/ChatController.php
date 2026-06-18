<?php

namespace App\Http\Controllers;

use App\Models\ImportedChat;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class ChatController extends Controller
{
    // Creiamo una funzione di appoggio per controllare i permessi in tutto il controller
    private function checkAccess(ImportedChat $chat)
    {
        abort_unless($chat->student && $chat->student->uploadedDatabase, 404, 'Dati incompleti.');

        $database = $chat->student->uploadedDatabase;
        $sperimentazione = \App\Models\Sperimentazione::findOrFail($database->sperimentazione_id);

        $isOwner = $sperimentazione->user_id === Auth::id();
        $isShared = $sperimentazione->sharedWith()->where('users.id', Auth::id())->exists();

        abort_unless($isOwner || $isShared, 403, 'Accesso negato.');
    }

    public function show(ImportedChat $chat)
    {
        $chat->load('student.uploadedDatabase');

        // Controllo Sicurezza Aggiornato
        $this->checkAccess($chat);

        return view('chats.show', [
            'chat' => $chat,
        ]);
    }

    public function downloadEvaluationPdf(ImportedChat $chat)
    {
        // Carica tutte le relazioni per il PDF (incluso evaluations al plurale!)
        $chat->load([
            'student.uploadedDatabase',
            'messages' => function ($query) {
                $query->orderBy('position');
            },
            'evaluations.teacher', // Corretto con la "s"
        ]);

        // Controllo Sicurezza Aggiornato
        $this->checkAccess($chat);

        // Prende la valutazione del docente attualmente loggato
        $evaluation = $chat->evaluations->where('evaluated_by', Auth::id())->first();

        abort_unless(
            $evaluation,
            404,
            'Valutazione non presente per questa chat da parte tua.'
        );

        // Genera il PDF
        $pdf = Pdf::loadView('pdf.chat-evaluation', [
            'chat' => $chat,
            'student' => $chat->student,
            'evaluation' => $evaluation,
            'teacher' => $evaluation->teacher,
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
