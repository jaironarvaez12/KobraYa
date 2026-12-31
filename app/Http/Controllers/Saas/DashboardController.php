<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\PagoSuscripcion;
use App\Models\Suscripcion;
use App\Models\TiendasModel;
use App\Services\GestionSuscripciones;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(GestionSuscripciones $gestion): View
    {
        Suscripcion::query()->pluck('id_tienda')->each(fn ($id) => $gestion->evaluarVencimiento((int) $id));
        $ahora = CarbonImmutable::now('UTC');
        $proximos = $ahora->addDays(7);
        $indicadores = [
            'tiendas' => TiendasModel::count(),
            'activas' => Suscripcion::where('estado', Suscripcion::ACTIVA)->count(),
            'pruebas' => Suscripcion::where('estado', Suscripcion::PRUEBA)->count(),
            'vencidas' => Suscripcion::where('estado', Suscripcion::VENCIDA)->count(),
            'suspendidas' => Suscripcion::where('estado', Suscripcion::SUSPENDIDA)->count(),
            'por_vencer' => Suscripcion::whereIn('estado', [Suscripcion::ACTIVA, Suscripcion::PRUEBA])
                ->whereBetween('vence_en', [$ahora, $proximos])->count(),
            'renovaciones' => PagoSuscripcion::count(),
        ];
        $recientes = TiendasModel::with(['empresa', 'suscripcion.plan'])->latest('created_at')->limit(8)->get();
        return view('saas.dashboard', compact('indicadores', 'recientes'));
    }
}
