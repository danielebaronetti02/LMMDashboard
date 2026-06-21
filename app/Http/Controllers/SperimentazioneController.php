<?php

namespace App\Http\Controllers;

use App\Models\Sperimentazione;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SperimentazioneController extends Controller
{
    // 1. MOSTRA LA LISTA DELLE SPERIMENTAZIONI (La nuova Dashboard del docente)
    public function index()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Recupera le sperimentazioni di cui il docente è proprietario
        $sperimentazioniCreate = $user->sperimentazioniCreate()
            ->orderBy('created_at', 'desc')
            ->get();

        // Recupera le sperimentazioni condivise con il docente da altri
        $sperimentazioniCondivise = $user->sperimentazioniCondivise()
            ->with('owner')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('sperimentazioni.index', [
            'sperimentazioniCreate'    => $sperimentazioniCreate,
            'sperimentazioniCondivise' => $sperimentazioniCondivise,
        ]);
    }

    // 2. CREA UNA NUOVA SPERIMENTAZIONE
    public function store(Request $request)
    {
        // Validazione dei dati inseriti nel form
        $validated = $request->validate([
            'titolo' => ['required', 'string', 'max:255'],
            'descrizione' => ['nullable', 'string', 'max:1000'],
        ]);

        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Salva la nuova sperimentazione associandola al docente loggato
        $user->sperimentazioniCreate()->create([
            'titolo' => $validated['titolo'],
            'descrizione' => $validated['descrizione'],
        ]);

        return back()->with('success', 'Nuova sperimentazione creata con successo!');
    }
    public function destroy(\App\Models\Sperimentazione $sperimentazione)
    {
        // LUCCHETTO DI SICUREZZA: Usiamo la Facade Auth (che hai già importato in alto)
        abort_unless(
            $sperimentazione->user_id === Auth::id(),
            403,
            'Azione non consentita: non puoi eliminare una sperimentazione creata da un altro docente.'
        );

        // Eliminiamo la sperimentazione dal database.
        $sperimentazione->delete();

        return redirect()->route('dashboard')->with('success', 'Sperimentazione eliminata con successo!');
    }
}
