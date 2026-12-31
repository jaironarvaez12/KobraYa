<?php

namespace App\Http\Controllers;

use App\Models\DominioTienda;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class HomeController extends Controller
{
    public function __invoke(Request $request, TiendaPublicaController $tiendaPublica): View|RedirectResponse
    {
        $host = strtolower($request->getHost());
        if (Schema::hasTable('dominios_tienda')
            && DominioTienda::where('dominio', $host)->where('estado', 'VERIFICADO')->exists()) {
            return $tiendaPublica->inicioPorDominio($request);
        }
        return redirect()->route($request->user()?->esSuperadministrador() ? 'plataforma.inicio' : ($request->user() ? 'inicio' : 'login'));
    }
}
