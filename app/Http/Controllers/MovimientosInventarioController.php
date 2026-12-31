<?php

namespace App\Http\Controllers;

use App\Models\MovimientoInventario;
use Illuminate\View\View;

class MovimientosInventarioController extends Controller
{
    public function index(): View
    {
        $idTienda = (int) session('tienda_actual');
        abort_if($idTienda <= 0, 409, 'Debe seleccionar una tienda antes de continuar.');

        $movimientos = MovimientoInventario::query()
            ->with(['articulo', 'almacen', 'usuario'])
            ->where('id_tienda', $idTienda)
            ->latest('id_movimiento_inventario')
            ->limit(500)
            ->get();

        return view('InventarioMovimientos.index', compact('movimientos'));
    }
}
