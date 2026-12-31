<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class DespachosVentaController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('pedidos.index');
    }
}
