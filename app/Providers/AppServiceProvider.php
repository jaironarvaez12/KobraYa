<?php

namespace App\Providers;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\Usuarios_TiendasModel;
use App\Models\Moneda;
use App\Models\TiendasModel;
use App\Models\Suscripcion;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(\App\Services\Cashea\ConectorCashea::class, \App\Services\Cashea\ConectorCasheaPendiente::class);
    }

    /**
     * Bootstrap any application services.
     */
   public function boot(): void
{
    View::composer('*', function ($view) {
        if (Auth::check()) {
            $tiendasUsuario = Usuarios_TiendasModel::with('tienda.empresa')
                ->where('id_usuario', Auth::id())
                ->where('activo', 'SI')
                ->get()
                ->map(fn ($r) => [
                    'id'     => $r->tienda?->id_tienda,
                    'nombre' => $r->tienda?->nombre,
                    'empresa_id' => $r->tienda?->id_empresa,
                    'empresa' => $r->tienda?->empresa?->nombre,
                ])
                ->filter(fn ($t) => $t['id']) // por si hay asignaciones huérfanas
                ->values();

            $view->with('tiendasUsuario', $tiendasUsuario);
            $view->with('tiendaActual', session('tienda_actual')); // opcional

            $tiendaId = (int) session('tienda_actual');
            if ($tiendaId > 0) {
                $tiendaMarca = TiendasModel::with('empresa')->find($tiendaId);
                $suscripcionActual = Suscripcion::with('plan')->where('id_tienda', $tiendaId)->first();
                $view->with('tiendaMarca', $tiendaMarca);
                $view->with('empresaMarca', $tiendaMarca?->empresa);
                $view->with('suscripcionActual', $suscripcionActual);
                $view->with('diasSuscripcion', $suscripcionActual?->diasRestantes());
                $monedaPrincipal = Moneda::where('id_tienda', $tiendaId)
                    ->where('activo', 'SI')->orderByDesc('es_principal')->first();
                if ($monedaPrincipal) {
                    Config::set('roccocode.currency', $monedaPrincipal->abreviatura_moneda);
                    Config::set('roccocode.currency_symbol', $monedaPrincipal->simbolo_moneda);
                    $view->with('monedaPrincipal', $monedaPrincipal);
                }
            }
        }
    });
}
}
