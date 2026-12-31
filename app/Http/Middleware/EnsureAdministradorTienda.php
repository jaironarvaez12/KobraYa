<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureAdministradorTienda
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(
            $request->user()?->administraEmpresa($request->session()->get('empresa_actual')),
            403,
            'Esta función requiere permisos de administrador de la empresa activa.'
        );

        return $next($request);
    }
}
