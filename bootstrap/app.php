<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// importa tu middleware
use App\Http\Middleware\EnsureTiendaActual;
use App\Http\Middleware\EnsureAdministradorTienda;
use App\Http\Middleware\EnsureSuperAdministrador;
use App\Http\Middleware\EnsureSuscripcionVigente;
use App\Http\Middleware\EnsurePermisoOperativo;
use App\Http\Middleware\EnsureRecursosTienda;
use App\Http\Middleware\EnsureUsuarioActivo;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
            // opcional, pero recomendado mantener
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('web', EnsureUsuarioActivo::class);

        $middleware->alias([
            'ensure.tienda' => EnsureTiendaActual::class,
            'admin.tienda' => EnsureAdministradorTienda::class,
            'superadmin' => EnsureSuperAdministrador::class,
            'suscripcion.vigente' => EnsureSuscripcionVigente::class,
            'permiso.operativo' => EnsurePermisoOperativo::class,
            'recursos.tienda' => EnsureRecursosTienda::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['contraseña', 'api_key']);
    })->create();
