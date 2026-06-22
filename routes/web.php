<?php

use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SperimentazioneController;
use Illuminate\Support\Facades\Route;

// 1. HOMEPAGE
Route::get('/', [HomeController::class, 'index'])->name('home');

// 2. ROTTE PUBBLICHE
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

// 3. ROTTE PRIVATE DI BASE
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/waiting-approval', [AuthController::class, 'waiting'])->name('waiting');

    Route::get('/admin', [AdminController::class, 'index'])->name('admin.dashboard');
    Route::get('/admin/users/create', [AdminController::class, 'create'])->name('admin.users.create');
    Route::post('/admin/users', [AdminController::class, 'store'])->name('admin.users.store');
    Route::patch('/admin/users/{user}/approve', [AdminController::class, 'approve'])->name('admin.users.approve');
    Route::patch('/admin/users/{user}/revoke', [AdminController::class, 'revoke'])->name('admin.users.revoke');
    Route::delete('/admin/users/{user}', [AdminController::class, 'destroy'])->name('admin.users.destroy');
});

// 4. ROTTE PRIVATE OPERATIVE
Route::middleware(['auth', 'verified', 'approved'])->group(function () {

    // Dashboard e Sperimentazioni
    Route::get('/dashboard', [SperimentazioneController::class, 'index'])->name('dashboard');
    Route::post('/sperimentazioni', [SperimentazioneController::class, 'store'])->name('sperimentazioni.store');
    Route::delete('/sperimentazioni/{sperimentazione}', [SperimentazioneController::class, 'destroy'])->name('sperimentazioni.destroy');
    Route::get('/sperimentazioni/{sperimentazione}', [DashboardController::class, 'show'])->name('sperimentazioni.show');

    // ================= I 3 TAB DELLO STUDENTE =================
    Route::get('/students/{student}/chats', [StudentController::class, 'chats'])->name('students.chats');
    Route::get('/students/{student}/prompt', [StudentController::class, 'prompt'])->name('students.prompt');
    Route::get('/students/{student}/dossier', [StudentController::class, 'dossier'])->name('students.dossier');

    // Stampa PDF Globale Studente
    Route::get('/students/{student}/evaluation-pdf', [StudentController::class, 'downloadGlobalEvaluationPdf'])->name('students.evaluation-pdf');

    // Dettaglio singola Chat e relativo PDF
    Route::get('/chats/{chat}', [ChatController::class, 'show'])->name('chats.show');
    Route::get('/chats/{chat}/evaluation-pdf', [ChatController::class, 'downloadEvaluationPdf'])->name('chats.evaluation-pdf');

});

require __DIR__.'/settings.php';
