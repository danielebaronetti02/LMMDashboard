<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\ChatController;
use Illuminate\Support\Facades\Route;

// 1. HOMEPAGE (Gestisce il redirect smistando gli utenti)
Route::get('/', [HomeController::class, 'index'])->name('home');

// 2. ROTTE PUBBLICHE (Solo per chi NON è loggato - middleware 'guest')
Route::middleware('guest')->group(function () {
    // GET: Mostra la pagina HTML con il form di login
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');

    // POST: Riceve i dati del form (email e password) e tenta l'accesso
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

// 3. ROTTE PRIVATE (Solo per chi È loggato - middleware 'auth')
Route::middleware(['auth', 'verified'])->group(function () {

    // GET: Mostra la pagina della Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // --- NUOVE ROTTE AGGIUNTE PER RISOLVERE L'ERRORE ---

    // GET: Lista delle chat di uno specifico studente (Risolve l'errore "students.chats")
    Route::get('/students/{student}/chats', [StudentController::class, 'chats'])->name('students.chats');

    // GET: Visualizzazione della singola chat
    Route::get('/chats/{chat}', [ChatController::class, 'show'])->name('chats.show');

    // GET: Generazione e Download del file PDF di valutazione
    Route::get('/chats/{chat}/evaluation-pdf', [ChatController::class, 'downloadEvaluationPdf'])->name('chats.evaluation-pdf');

});

// Richiama il file delle rotte dedicate alle impostazioni (se lo usavi in precedenza)
require __DIR__.'/settings.php';
