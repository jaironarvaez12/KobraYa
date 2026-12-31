<?php

namespace App\Http\Controllers;

use App\Services\GestionSuscripciones;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LicenciaController extends Controller
{
    public function vencida(Request $request, GestionSuscripciones $gestion): View
    {
        $suscripcion = $gestion->evaluarVencimiento((int) $request->session()->get('tienda_actual'));
        return view('licencia.vencida', compact('suscripcion'));
    }

    public function miSuscripcion(Request $request, GestionSuscripciones $gestion): View
    {
        $suscripcion = $gestion->evaluarVencimiento((int) $request->session()->get('tienda_actual'));
        return view('suscripcion.mi-suscripcion', compact('suscripcion'));
    }
}
