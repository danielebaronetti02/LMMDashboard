<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\UploadedDatabase;
use App\Models\ImportedStudent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DashboardController extends Controller
{
    public function index()
    {
        // 1. RECUPERO DEL DATABASE
        // Cerca l'ultimo database caricato e "attivo" dall'utente attualmente loggato.
        $uploadedDatabase = UploadedDatabase::where('user_id', Auth::id())
            ->where('is_active', true)
            ->latest() // Prende il più recente
            ->first(); // Restituisce un singolo record (o null se non c'è)

        // 2. CONTROLLO ESISTENZA FISICA
        // Verifica se il file .db esiste fisicamente sul server (nella cartella storage).
        $databaseFileExists = $uploadedDatabase
            ? Storage::exists($uploadedDatabase->stored_path)
            : false;

        // 3. STATO DI VALIDITÀ
        // Il database è "valido" solo se esiste il record E il file fisico sul disco.
        $hasValidDatabase = $uploadedDatabase && $databaseFileExists;

        // 4. CONTEGGIO STUDENTI
        // Se c'è un database valido, conta quanti studenti sono stati importati per quel database.
        // Altrimenti imposta il conteggio a 0.
        $studentsCount = $hasValidDatabase
            ? ImportedStudent::where('uploaded_database_id', $uploadedDatabase->id)->count()
            : 0;

        // Restituisce la vista passando le variabili elaborate
        return view('dashboard', compact('uploadedDatabase', 'hasValidDatabase', 'studentsCount'));
    }
}
