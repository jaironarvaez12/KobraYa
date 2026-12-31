<?php

namespace App\Http\Middleware;

use App\Models\TiendasModel;
use App\Services\GestionSuscripciones;
use Closure;
use Illuminate\Http\Request;

class EnsureSuscripcionVigente
{
    public function __construct(private readonly GestionSuscripciones $suscripciones)
    {
    }

    public function handle(Request $request, Closure $next)
    {
        // La administración de plataforma puede revisar incluso negocios suspendidos.
        // Esta excepción no cambia la licencia ni los permisos de sus usuarios.
        if ($request->user()?->esSuperadministrador()) {
            return $next($request);
        }

        if ($request->routeIs([
            'licencia.vencida', 'logout', 'cambiar.tienda', 'tienda.seleccionar',
            'tienda.marca.archivo', 'login', 'password.*',
        ])) {
            return $next($request);
        }

        $tiendaId = (int) $request->session()->get('tienda_actual');
        $tienda = TiendasModel::query()->find($tiendaId);
        $suscripcion = $tienda ? $this->suscripciones->evaluarVencimiento($tiendaId) : null;
        $habilitada = $tienda
            && $tienda->estado_plataforma === 'ACTIVA'
            && $suscripcion?->estaVigente();

        if ($habilitada) {
            $request->attributes->set('suscripcion_actual', $suscripcion);
            return $next($request);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'El acceso operativo a esta tienda está temporalmente deshabilitado.',
                'code' => 'SUBSCRIPTION_REQUIRED',
            ], 423);
        }

        return redirect()->route('licencia.vencida');
    }
}
