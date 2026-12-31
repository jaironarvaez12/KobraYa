<?php

namespace App\Providers;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use App\Models\Moneda;
use App\Models\TiendasModel;
use App\Models\Suscripcion;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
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
    Gate::before(fn (User $usuario) => $usuario->esSuperadministrador() ? true : null);

    View::composer('*', function ($view) {
        if (Auth::check()) {
            $tiendasUsuario = TiendasModel::asignadasA(Auth::user())->with('empresa')
                ->orderBy('nombre')->get()
                ->map(fn ($r) => [
                    'id'     => $r->id_tienda,
                    'nombre' => $r->nombre,
                    'empresa_id' => $r->id_empresa,
                    'empresa' => $r->empresa?->nombre,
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
