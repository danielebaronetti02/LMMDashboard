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

   // 1. PAGINA DEFAULT: LE CHAT
    public function chats(ImportedStudent $student)
    {
        $this->checkAccess($student);

        $student->load([
            'uploadedDatabase',
            'chats' => fn ($query) => $query->orderByDesc('started_at'),
        ]);

        return view('students.chats', [
            'student'           => $student,
            'sperimentazioneId' => $student->uploadedDatabase->sperimentazione_id,
            'activeTab'         => 'chats',
        ]);
    }

    // 2. PAGINA PROMPT: TESTO + VOTAZIONE (Sposati per l'occhio)
    public function prompt(ImportedStudent $student)
    {
        $this->checkAccess($student);

        $student->load(['uploadedDatabase', 'prompt']);

        return view('students.prompt', [
            'student'           => $student,
            'sperimentazioneId' => $student->uploadedDatabase->sperimentazione_id,
            'activeTab'         => 'prompt',
        ]);
    }

    // 3. PAGINA DOSSIER: RIASSUNTO GENERALE + COMMISSIONE
    public function dossier(ImportedStudent $student)
    {
        $this->checkAccess($student);

        $student->load(['uploadedDatabase']);

        return view('students.dossier', [
            'student'           => $student,
            'sperimentazioneId' => $student->uploadedDatabase->sperimentazione_id,
            'activeTab'         => 'dossier',
        ]);
    }


    // 2. GENERAZIONE DEL PDF
    public function downloadGlobalEvaluationPdf(ImportedStudent $student)
    {
        $this->checkAccess($student);

        $student->load(['chats.evaluations']);

        // Recupero la valutazione del docente loggato
        $globalEval = StudentEvaluation::with('teacher')
            ->where('imported_student_id', $student->id)
            ->where('evaluated_by', Auth::id())
            ->firstOrCreate([
                'imported_student_id' => $student->id,
                'evaluated_by'        => Auth::id(),
            ]);

        // ================= LOGICA COMMISSIONE =================
        $isOwner = false;
        $colleaguesEvaluations = collect();

        // Recuperiamo la sperimentazione dallo studente
        $sperimentazione = \App\Models\Sperimentazione::find($student->uploadedDatabase->sperimentazione_id);

        // Se l'utente loggato è il proprietario della sperimentazione
        if ($sperimentazione && $sperimentazione->user_id === Auth::id()) {
            $isOwner = true;

            // Recuperiamo tutti i docenti che collaborano (escluso il proprietario stesso)
            $colleagues = $sperimentazione->sharedWith()->where('users.id', '!=', Auth::id())->get();

            foreach ($colleagues as $colleague) {
                $cEval = StudentEvaluation::where('imported_student_id', $student->id)
                    ->where('evaluated_by', $colleague->id)
                    ->first();

                // Se esiste una valutazione del collega, la aggiungiamo alla lista
                if ($cEval) {
                    $colleaguesEvaluations->push((object) [
                        'teacher_name'    => $colleague->name,
                        'has_started'     => true,
                        'soft_avg'        => $cEval->soft_skills_avg ?? '-',
                        'hard_avg'        => $cEval->hard_skills_avg ?? '-',
                        'prompt_score'    => $cEval->prompt_score ?? '-',
                        'feedback'        => $cEval->global_combined_feedback ?? null,
                        'prompt_feedback' => $cEval->prompt_feedback ?? null,
                    ]);
                }
            }
        }

        $pdf = Pdf::loadView('pdf.student-global-evaluation', [
            'student'               => $student,
            'globalEval'            => $globalEval,
            'chats'                 => $student->chats,
            'teacher'               => Auth::user(),
            'isOwner'               => $isOwner,
            'colleaguesEvaluations' => $colleaguesEvaluations,
        ]);

        $safeName = str($student->display_name ?? 'studente')->slug('_');

        return $pdf->download("scheda_valutazione_{$student->id}_{$safeName}.pdf");
    }
}
