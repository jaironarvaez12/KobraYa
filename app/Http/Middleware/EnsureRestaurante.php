<?php

namespace App\Http\Middleware;

use App\Models\ConfiguracionOperativa;
use Closure;
use Illuminate\Http\Request;

class EnsureRestaurante
{
    public function handle(Request $request, Closure $next)
    {
        $empresaId = (int) $request->attributes->get('empresa_actual', session('empresa_actual'));
        abort_unless(ConfiguracionOperativa::paraEmpresa($empresaId)->esRestaurante(), 403,
            'Esta sección está disponible para empresas configuradas como restaurante.');

        return $next($request);
    }
}
