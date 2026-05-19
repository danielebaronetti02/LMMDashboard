<?php

use App\Models\ImportedChat;
use App\Models\ImportedStudent;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/**
 * 1. ROTTA PRINCIPALE (La Homepage: "/")
 * Quando un utente digita l'indirizzo base del sito (es. miosito.it),
 * Laravel controlla se ha fatto l'accesso.
 * Se sì -> lo manda alla Dashboard.
 * Se no -> lo manda alla pagina di Login.
 */
Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

/**
 * 2. GRUPPO DI ROTTE PROTETTE (Middleware)
 * Tutte le rotte scritte dentro questo blocco richiedono che l'utente sia:
 * - 'auth': Loggato (deve aver inserito email e password)
 * - 'verified': Deve aver confermato la sua email (se l'app lo richiede)
 * Se un utente non loggato prova a visitare queste pagine, viene rimbalzato via.
 */
Route::middleware(['auth', 'verified'])->group(function () {

    // Rotta per la Dashboard (restituisce semplicemente il file HTML/Blade "dashboard")
    Route::view('dashboard', 'dashboard')->name('dashboard');

    /**
     * ROTTA: Lista delle chat di uno specifico studente
     * URL: /students/1/chats
     */
    Route::get('/students/{student}/chats', function (ImportedStudent $student) {

        // CONTROLLO DI SICUREZZA (403 Accesso Negato)
        // Impedisce a "Professore A" di vedere lo studente di "Professore B".
        // Lo studente deve appartenere a un database caricato dall'utente attualmente loggato.
        abort_unless(
            $student->uploadedDatabase &&
            $student->uploadedDatabase->user_id === Auth::id(),
            403
        );

        // Carica in anticipo (Eager Loading) il prompt e la cronologia delle chat
        // ordinandole dalla più recente alla più vecchia.
        $student->load([
            'prompt',
            'chats' => function ($query) {
                $query->orderByDesc('started_at');
            },
        ]);

        // Mostra la pagina HTML passandogli la variabile $student
        return view('students.chats', [
            'student' => $student,
        ]);
    })->name('students.chats');


    /**
     * ROTTA: Visualizzazione della singola chat
     * URL: /chats/5
     */
    Route::get('/chats/{chat}', function (ImportedChat $chat) {
        $chat->load('student.uploadedDatabase');

        // Stesso controllo di sicurezza: puoi leggere questa chat
        // solo se hai caricato tu il database che la contiene.
        abort_unless(
            $chat->student &&
            $chat->student->uploadedDatabase &&
            $chat->student->uploadedDatabase->user_id === Auth::id(),
            403
        );

        return view('chats.show', [
            'chat' => $chat,
        ]);
    })->name('chats.show');


    /**
     * ROTTA: Generazione e Download del file PDF di valutazione
     * URL: /chats/5/evaluation-pdf
     */
    Route::get('/chats/{chat}/evaluation-pdf', function (ImportedChat $chat) {

        // Carica in un colpo solo tutte le relazioni (messaggi, studente, valutazione, docente)
        // per evitare che Laravel faccia decine di query separate al database rallentando il server.
        $chat->load([
            'student.uploadedDatabase',
            'messages' => function ($query) {
                $query->orderBy('position');
            },
            'evaluation.teacher',
        ]);

        // Sicurezza: sei il proprietario di questa chat?
        abort_unless(
            $chat->student &&
            $chat->student->uploadedDatabase &&
            $chat->student->uploadedDatabase->user_id === Auth::id(),
            403
        );

        // Errore 404 (Non Trovato): Se provi a scaricare il PDF di una chat
        // ma il docente non ha ancora salvato i voti, mostra un errore.
        abort_unless(
            $chat->evaluation,
            404,
            'Valutazione non presente per questa chat.'
        );

        // Genera il PDF: Prende il file HTML (quello che abbiamo stilizzato prima)
        // e lo trasforma in un documento PDF passandogli tutte le variabili.
        $pdf = Pdf::loadView('pdf.chat-evaluation', [
            'chat' => $chat,
            'student' => $chat->student,
            'evaluation' => $chat->evaluation,
            'teacher' => $chat->evaluation->teacher,
        ]);

        // PULIZIA NOME FILE:
        // Prende il titolo originale della chat e lo pulisce (toglie spazi, lettere accentate o simboli strani)
        // sostituendoli con un underscore ("_") in modo che Windows/Mac non diano errori al salvataggio.
        $safeTitle = str($chat->title ?? 'chat')
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/i', '_')
            ->trim('_');

        // Crea il nome finale del file (es: valutazione_chat_5_aiuto_compiti.pdf)
        $fileName = 'valutazione_chat_' . $chat->id . '_' . $safeTitle . '.pdf';

        // Fa scaricare automaticamente il file al browser dell'utente
        return $pdf->download($fileName);
    })->name('chats.evaluation-pdf');
});

// Richiama il file delle rotte dedicate alle impostazioni (es. cambio password, profilo)
require __DIR__.'/settings.php';
