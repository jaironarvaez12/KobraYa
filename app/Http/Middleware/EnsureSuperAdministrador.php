<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureSuperAdministrador
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless($request->user()?->esSuperadministrador(), 403, 'Acceso reservado a la administración de Roccocode.');

        return $next($request);
    }
}
