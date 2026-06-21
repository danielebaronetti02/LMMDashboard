<?php

namespace App\Http\Controllers;

use App\Models\ImportedStudent;
use App\Models\StudentEvaluation;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

class StudentController extends Controller
{
    // ================= BUTTAFUORI DI SICUREZZA (Condiviso) =================
    private function checkAccess(ImportedStudent $student): void
    {
        $student->load('uploadedDatabase');
        abort_unless($student->uploadedDatabase, 404, 'Dati studente incompleti.');

        $sperimentazione = \App\Models\Sperimentazione::findOrFail($student->uploadedDatabase->sperimentazione_id);

        $isOwner = $sperimentazione->user_id === Auth::id();
        $isShared = $sperimentazione->sharedWith()->where('users.id', Auth::id())->exists();

        abort_unless(
            $isOwner || $isShared,
            403,
            'Accesso negato: non hai il permesso di visualizzare questo studente.'
        );
    }

    // 1. PAGINA LISTA CHAT STUDENTE
    // 1. PAGINA LISTA CHAT STUDENTE
    public function chats(ImportedStudent $student)
    {
        $this->checkAccess($student);

        // Precarichiamo anche uploadedDatabase per sapere a quale Sperimentazione appartiene!
        $student->load([
            'uploadedDatabase',
            'prompt',
            'chats' => function ($query) {
                $query->orderByDesc('started_at');
            },
        ]);

        $sperimentazioneId = $student->uploadedDatabase->sperimentazione_id;

        return view('students.chats', [
            'student'           => $student,
            'sperimentazioneId' => $sperimentazioneId, // <--- ORA LA VISTA SA CHI È!
        ]);
    }


    // 2. GENERAZIONE DEL PDF
    public function downloadGlobalEvaluationPdf(ImportedStudent $student)
    {
        $this->checkAccess($student);

        $student->load(['chats.evaluations']);

        // Prende la valutazione attuale o crea un "guscio" vuoto pronto per la stampa
        $globalEval = StudentEvaluation::with('teacher')
            ->where('imported_student_id', $student->id)
            ->where('evaluated_by', Auth::id())
            ->firstOrCreate([
                'imported_student_id' => $student->id,
                'evaluated_by'        => Auth::id(),
            ]);

        $pdf = Pdf::loadView('pdf.student-global-evaluation', [
            'student'    => $student,
            'globalEval' => $globalEval,
            'chats'      => $student->chats,
            'teacher'    => Auth::user(),
        ]);

        $safeName = str($student->display_name ?? 'studente')->slug('_');

        return $pdf->download("scheda_valutazione_{$student->id}_{$safeName}.pdf");
    }
}
