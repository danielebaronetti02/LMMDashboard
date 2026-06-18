<?php

namespace App\Http\Controllers;

use App\Models\Sperimentazione;
use App\Models\UploadedDatabase; // Aggiungi questa riga per importare il modello
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function show(Sperimentazione $sperimentazione)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // SICUREZZA: Controlla che l'utente sia il creatore OPPURE che la sperimentazione sia condivisa
        $isOwner = $sperimentazione->user_id === $user->id;
        $isShared = $sperimentazione->sharedWith()->where('users.id', $user->id)->exists();

        abort_unless($isOwner || $isShared, 403, 'Non hai accesso a questa sperimentazione.');

        // LA MAGIA È QUI: Invece di affidarci alla relazione del modello,
        // interroghiamo direttamente il database in modo infallibile!
        $uploadedDatabase = UploadedDatabase::where('sperimentazione_id', $sperimentazione->id)
                                ->where('is_active', true)
                                ->first();


        $hasValidDatabase = $uploadedDatabase !== null;
        $studentsCount = $hasValidDatabase ? $uploadedDatabase->students_count : 0;

        return view('dashboard', [
            'sperimentazione' => $sperimentazione,
            'uploadedDatabase' => $uploadedDatabase,
            'hasValidDatabase' => $hasValidDatabase,
            'studentsCount' => $studentsCount,
        ]);
    }
}
