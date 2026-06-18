<?php

namespace App\Http\Controllers;

use App\Models\User; // <-- AGGIUNTO: Importa il modello User
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash; // <-- AGGIUNTO: Importa la facciata Hash per le password

class AuthController extends Controller
{
    // Metodo collegato a Route::get (Mostra la vista)
    public function showLogin()
    {
        return view('pages.auth.login');
    }

    // Mostra la pagina di registrazione
    public function showRegister()
    {
        return view('pages.auth.register');
    }

    // Elabora i dati e crea l'account
    public function register(Request $request)
    {
        // 1. Validazione dei dati inseriti
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'], // Richiede il campo password_confirmation
        ]);

        // 2. Creazione dell'utente come Docente NON approvato
        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'role' => 'docente',
            'is_approved' => false, // Nasce già bloccato
        ]);

        // 3. Logghiamo l'utente e lo mandiamo alla rotta di attesa (il middleware farà il resto)
        Auth::login($user);

        return redirect()->route('waiting');
    }

    // Metodo collegato a Route::post (Elabora i dati)
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $request->session()->regenerate();

            /** @var \App\Models\User $user */
            $user = Auth::user();

            // Se l'utente è un admin, mandalo alla rotta 'admin.dashboard'
            if ($user->isAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            // Altrimenti, è un docente: mandalo alla dashboard normale
            return redirect()->route('dashboard');
        }

        return back()->withErrors([
            'email' => 'Le credenziali fornite non sono corrette.',
        ])->onlyInput('email');
    }

    // Metodo per mostrare la pagina "In attesa di approvazione"
    public function waiting()
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Se l'utente è già approvato o è un admin, lo rimandiamo alla sua dashboard
        if ($user->is_approved || $user->isAdmin()) {
            return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'dashboard');
        }

        return view('pages.auth.waiting');
    }
}
