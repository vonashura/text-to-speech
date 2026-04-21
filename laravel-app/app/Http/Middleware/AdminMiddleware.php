<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware para restringir el acceso al panel de Super Admin.
 * Solo usuarios con role = 'admin' pueden acceder.
 */
class AdminMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->user() || !$request->user()->isAdmin()) {
            abort(403, 'Acceso restringido al panel de administración.');
        }

        return $next($request);
    }
}
