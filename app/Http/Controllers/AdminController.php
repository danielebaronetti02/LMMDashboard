<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AdminController extends Controller
{
    // MOSTRA LA DASHBOARD
    public function index()
    {
        $user = Auth::user();
        abort_unless($user->role === 'admin', 403, 'Accesso riservato agli amministratori.');

        $docenti = User::where('role', 'docente')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('admin.dashboard', [
            'docenti' => $docenti,
        ]);
    }

    // ACCETTA IL DOCENTE
    public function approve(User $user)
    {
        abort_unless(Auth::user()->role === 'admin', 403);
        $user->update(['is_approved' => true]);
        return back()->with('success', "L'account di {$user->name} è stato approvato.");
    }

    // SOSPENDI/RIFIUTA IL DOCENTE
    public function revoke(User $user)
    {
        abort_unless(Auth::user()->role === 'admin', 403);
        $user->update(['is_approved' => false]);
        return back()->with('success', "L'account di {$user->name} è stato sospeso.");
    }

    // ELIMINA DEFINITIVAMENTE L'ACCOUNT
    public function destroy(User $user)
    {
        abort_unless(Auth::user()->role === 'admin', 403);
        $nome = $user->name;
        $user->delete();
        return back()->with('success', "L'account di {$nome} è stato eliminato.");
    }

    // --- NUOVE FUNZIONI PER LA CREAZIONE UTENTI ---

    // MOSTRA LA PAGINA PER CREARE UN UTENTE
    public function create()
    {
        abort_unless(Auth::user()->role === 'admin', 403);
        return view('admin.create');
    }

    // SALVA IL NUOVO UTENTE (Con validazione d'acciaio in Italiano)
    public function store(Request $request)
    {
        abort_unless(Auth::user()->role === 'admin', 403);

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols()
            ],
            'role'     => ['required', 'in:admin,docente'],
        ], [
            'name.required'      => 'Il nome è obbligatorio.',
            'email.required'     => 'L\'indirizzo email è obbligatorio.',
            'email.unique'       => 'Questa email è già associata a un altro account.',
            'password.required'  => 'La password è obbligatoria.',
            'password.confirmed' => 'La password di conferma non coincide.',
            'password.min'       => 'La password deve contenere almeno 8 caratteri.',
            'password.mixed'     => 'La password deve contenere sia lettere maiuscole che minuscole.',
            'password.numbers'   => 'La password deve contenere almeno un numero.',
            'password.symbols'   => 'La password deve contenere almeno un simbolo speciale (es. @, #, !, ?).',
            'role.required'      => 'Seleziona un ruolo per l\'utente.',
        ]);

        User::create([
            'name'        => $validated['name'],
            'email'       => $validated['email'],
            'password'    => Hash::make($validated['password']),
            'role'        => $validated['role'],
            'is_approved' => true,
        ]);

        return redirect()->route('admin.dashboard')->with('success', "Il nuovo utente {$validated['name']} è stato creato con successo.");
    }
}
