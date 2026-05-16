<?php

use App\Models\ImportedChat;
use App\Models\ImportedStudent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return Auth::check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');

    Route::get('/students/{student}/chats', function (ImportedStudent $student) {
        abort_unless(
            $student->uploadedDatabase &&
            $student->uploadedDatabase->user_id === Auth::id(),
            403
        );

        $student->load([
            'prompt',
            'chats' => function ($query) {
                $query->orderByDesc('started_at');
            },
        ]);

        return view('students.chats', [
            'student' => $student,
        ]);
    })->name('students.chats');

    Route::get('/chats/{chat}', function (ImportedChat $chat) {
        $chat->load('student.uploadedDatabase');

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
});

require __DIR__.'/settings.php';
