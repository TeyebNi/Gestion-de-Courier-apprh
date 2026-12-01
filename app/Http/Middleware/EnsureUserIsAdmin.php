<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages de configuration (liste des services...) : réservées à un
 * administrateur COMPLET. Un compte Accueil a le rôle « admin » mais
 * restreint : il ne doit pas pouvoir modifier les services, ce qui changerait
 * le routage de tous les courriers.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || ! $request->user()->isFullAdmin()) {
            abort(403, __('Accès réservé aux administrateurs.'));
        }

        return $next($request);
    }
}
