<?php

namespace App\Http\Controllers;

use App\Models\ImportedStudent;
use Illuminate\Support\Facades\Auth;

class StudentController extends Controller
{
    public function chats(ImportedStudent $student)
    {
        // CONTROLLO DI SICUREZZA
        // 1. Carichiamo le relazioni necessarie
        $student->load('uploadedDatabase');
        $database = $student->uploadedDatabase;

        // 2. Troviamo la sperimentazione collegata
        $sperimentazione = \App\Models\Sperimentazione::findOrFail($database->sperimentazione_id);

        // 3. Controlliamo i permessi (Proprietario o Invitato)
        $isOwner = $sperimentazione->user_id === \Illuminate\Support\Facades\Auth::id();
        $isShared = $sperimentazione->sharedWith()->where('users.id', \Illuminate\Support\Facades\Auth::id())->exists();

        // 4. Se non è nessuno dei due, blocca l'accesso
        abort_unless(
            $isOwner || $isShared,
            403,
            'Accesso negato: non hai il permesso di visualizzare le chat di questo studente.'
        );

        // Carica il prompt e le chat ordinate dalla più recente
        $student->load([
            'prompt',
            'chats' => function ($query) {
                $query->orderByDesc('started_at');
            },
        ]);

        return view('students.chats', [
            'student' => $student,
        ]);
    }
}
