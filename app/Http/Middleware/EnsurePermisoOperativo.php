<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\PermisosModulos;

class EnsurePermisoOperativo
{
    public function handle(Request $request, Closure $next)
    {
        $usuario = $request->user();
        if (! $usuario || $usuario->esSuperadministrador()) {
            return $next($request);
        }

        if ($usuario->hasRole('administrador')) {
            if ($request->attributes->has('empresa_actual') && ! $request->routeIs('licencia.vencida')) {
                abort_unless(
                    $usuario->administraEmpresa($request->attributes->get('empresa_actual')),
                    403,
                    'Tu rol de administrador no aplica a esta empresa. Selecciona una de tus sucursales.'
                );
            }

            return $next($request);
        }

        if (PermisosModulos::puedeAccederRuta($usuario, $request->route()->getName() ?? '', $request->method())) {
            return $next($request);
        }

        abort(403, 'No tienes permiso para utilizar este módulo.');
    }
}
