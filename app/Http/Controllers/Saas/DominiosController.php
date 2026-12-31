<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\DominioTienda;
use Illuminate\Http\RedirectResponse;

class DominiosController extends Controller
{
    public function verificar(DominioTienda $dominio): RedirectResponse
    {
        $dominio->update(['estado' => 'VERIFICADO', 'verificado_en' => now()]);
        return back()->withSuccess('Dominio habilitado para la tienda.');
    }

    public function suspender(DominioTienda $dominio): RedirectResponse
    {
        $dominio->update(['estado' => 'SUSPENDIDO']);
        return back()->withSuccess('Dominio suspendido.');
    }
}
