<?php

namespace App\Http\Middleware;

use App\Models\TiendasModel;
use App\Models\Usuarios_TiendasModel;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureTiendaActual
{
    public function handle(Request $request, Closure $next)
    {
        if (! Auth::check()) {
            return $next($request);
        }

        $whitelist = ['logout', 'cambiar.tienda', 'tienda.seleccionar', 'login', 'password.*', 'onboarding.*', 'plataforma.*'];
        if ($request->routeIs($whitelist)) {
            return $next($request);
        }

        // Tiendas del usuario
        $tiendasUsuario = Usuarios_TiendasModel::where('id_usuario', Auth::id())
            ->where('activo', 'SI')
            ->pluck('id_tienda')
            ->map(fn ($id) => (string) $id);

        if ($tiendasUsuario->isEmpty()) {
            $request->session()->forget(['tienda_actual', 'empresa_actual']);

            if ($request->user()->esSuperadministrador()) {
                return redirect()->route('plataforma.inicio');
            }

            abort_if($request->user()->id_empresa !== null, 403, 'No tienes acceso a ninguna sucursal. Contacta al administrador de tu empresa.');

            return redirect()->route('onboarding.create');
        }

        $tiendaSesion = (string) $request->session()->get('tienda_actual', '');
        $tiendaActual = $tiendasUsuario->contains($tiendaSesion)
            ? $tiendaSesion
            : (string) $tiendasUsuario->first();

        $empresaActual = TiendasModel::query()
            ->where('id_tienda', $tiendaActual)
            ->value('id_empresa');

        $request->session()->put([
            'tienda_actual' => $tiendaActual,
            'empresa_actual' => $empresaActual,
        ]);
        $request->attributes->set('tienda_actual', $tiendaActual);
        $request->attributes->set('empresa_actual', $empresaActual);

        return $next($request);
    }
}
