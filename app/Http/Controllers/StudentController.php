<?php

namespace App\Http\Controllers;

use App\Models\ImportedStudent;
use Illuminate\Support\Facades\Auth;

class StudentController extends Controller
{
    public function chats(ImportedStudent $student)
    {
        // CONTROLLO DI SICUREZZA
        // Lo studente deve appartenere a un database caricato dall'utente attualmente loggato.
        abort_unless(
            $student->uploadedDatabase &&
            $student->uploadedDatabase->user_id === Auth::id(),
            403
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
