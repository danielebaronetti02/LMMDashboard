<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsApproved
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Se l'utente è loggato, NON è approvato e NON è un admin...
        if ($user && ! $user->is_approved && ! $user->isAdmin()) {

            // Se sta già andando alla pagina di attesa o sta facendo il logout, lo lasciamo passare
            if ($request->routeIs('waiting') || $request->routeIs('logout')) {
                return $next($request);
            }

            // Altrimenti, lo rimandiamo forzatamente alla pagina di attesa
            return redirect()->route('waiting');
        }

        return $next($request);
    }
}
