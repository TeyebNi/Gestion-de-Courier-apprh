<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Langue de l'interface (français par défaut, ou arabe), choisie par
 * l'utilisateur et gardée dans un cookie : elle survit à la déconnexion.
 */
class SetLocale
{
    public const LANGUES = ['fr', 'ar'];

    public function handle(Request $request, Closure $next): Response
    {
        $langue = $request->cookie('langue');

        if (in_array($langue, self::LANGUES, true)) {
            app()->setLocale($langue);
        }

        return $next($request);
    }
}
