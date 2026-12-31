<?php

namespace App\Http\Controllers;

use App\Models\ArticulosModel;
use App\Models\CompPedidosModel;
use App\Models\PedidoWeb;
use App\Models\PresupuestosModel;
use App\Models\Punto_VentaModel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Services\ReporteRentabilidad;
use App\Services\ReporteCartera;

class InicioController extends Controller
{
    public function inicio(Request $request, ReporteRentabilidad $reporte, ReporteCartera $cartera)
    {
        $tiendaId = session('tienda_actual');

        $usuario = $request->user();
        $acceso = [];
        foreach (['ventas', 'compras', 'inventario'] as $modulo) {
            $acceso[$modulo] = $usuario->puedeUsarModulo($modulo.'.operar');
        }

        $periodos = ['hoy' => 'Hoy', '7' => '7 días', '30' => '30 días'];
        $periodo = $request->query('periodo');
        $periodo = is_string($periodo) && isset($periodos[$periodo]) ? $periodo : 'hoy';
        $dias = $periodo === 'hoy' ? 1 : (int) $periodo;
        $ahora = now();
        $fechaLocal = $ahora->copy()->timezone('America/Caracas');
        $inicio = $fechaLocal->copy()->startOfDay()->subDays($dias - 1);
        $desde = $inicio->copy()->timezone(config('app.timezone'));
        $anterior = $inicio->copy()->subDays($dias)->timezone(config('app.timezone'));

        $indicadores = [];
        $fuentes = [
            ['ventas', Punto_VentaModel::class, 'Ventas registradas', 'pedidos.index', 'solar:wallet-money-outline', 'cyan'],
            ['compras', CompPedidosModel::class, 'Compras registradas', 'comppedidos.index', 'solar:bag-check-outline', 'purple'],
        ];
        foreach ($fuentes as [$permiso, $modelo, $titulo, $ruta, $icono, $tono]) {
            if (! $acceso[$permiso]) {
                continue;
            }
            $consulta = $modelo::where('id_tienda', $tiendaId);
            if ($modelo === Punto_VentaModel::class) {
                $consulta->whereNotIn('estatus', ['ANULADO', 'CANCELADO', 'EN ESPERA']);
            }
            $actuales = (clone $consulta)->whereBetween('created_at', [$desde, $ahora])
                ->selectRaw('moneda_operacion, SUM(total) as importe')->groupBy('moneda_operacion')->get();
            $previos = (clone $consulta)->where('created_at', '>=', $anterior)->where('created_at', '<', $desde)
                ->selectRaw('moneda_operacion, SUM(total) as importe')->groupBy('moneda_operacion')->get()->keyBy('moneda_operacion');
            if ($actuales->isEmpty()) {
                $actuales = collect([(object) ['moneda_operacion' => config('roccocode.currency', 'VES'), 'importe' => 0]]);
            }
            foreach ($actuales as $actual) {
                $valor = (float) $actual->importe;
                $moneda = $actual->moneda_operacion ?: 'Sin moneda registrada';
                $variacion = $this->calcularVariacion($valor, (float) ($previos->get($actual->moneda_operacion)?->importe ?? 0));
                $indicadores[] = compact('titulo', 'ruta', 'icono', 'tono', 'valor', 'variacion', 'moneda') + ['monetario' => true];
            }
        }
        if ($acceso['ventas']) {
            $indicadores[] = ['titulo' => 'Presupuestos', 'ruta' => 'presupuestos.index',
                'icono' => 'solar:document-text-outline', 'tono' => 'blue', 'monetario' => false,
                'valor' => PresupuestosModel::where('id_tienda', $tiendaId)->where('estatus', '!=', 'ANULADO')
                    ->whereBetween('created_at', [$desde, $ahora])->count()];
        }
        if ($acceso['inventario']) {
            $indicadores[] = [
                'titulo' => 'Productos en catálogo',
                'ruta' => 'articulos.index',
                'icono' => 'solar:box-outline',
                'tono' => 'slate',
                'valor' => ArticulosModel::where('id_tienda', $tiendaId)->count(),
                'monetario' => false,
            ];
        }

        $pedidos = $acceso['ventas'] ? Punto_VentaModel::UltimosPedidos($tiendaId) : collect();
        $ultimascompras = $acceso['compras'] ? CompPedidosModel::UltimosPedidos($tiendaId) : collect();
        $UsuarioCompras = $acceso['compras'] ? CompPedidosModel::UltimosPedidosUsuarios($tiendaId, Auth::id()) : collect();
        $UsuariosPedidos = $acceso['ventas'] ? Punto_VentaModel::UltimosPedidosUsuario($tiendaId, Auth::id()) : collect();
        $pedidosPendientes = $acceso['ventas'] ? PedidoWeb::where('id_tienda', $tiendaId)
            ->where('estado', 'PENDIENTE')->where('reserva_vence_en', '>', $ahora)->count() : 0;
        $rentabilidad = collect();
        $facturacion = collect();
        $movimiento = [];
        $vencimientos = [];
        if ($usuario->puedeUsarModulo('reportes.ver')) {
            $hasta = $fechaLocal->copy()->addDay()->startOfDay();
            $datos = $reporte->generar((int) $tiendaId, $inicio, $hasta);
            $rentabilidad = $datos['resumen'];
            $movimiento = $reporte->movimiento((int) $tiendaId, $datos['productos'], $hasta);
            $facturacion = $reporte->facturacionMensual((int) $tiendaId, $fechaLocal->copy()->startOfMonth()->subMonths(5), $hasta);
            $vencimientos = $cartera->panel((int) session('empresa_actual'), (int) $tiendaId);
        }

        $alertasCierre = $usuario->puedeUsarModulo('cajas.operar') || $usuario->puedeUsarModulo('reportes.ver')
            ? \App\Models\Historial_CajasModel::whereHas('caja', fn ($q) => $q->where('id_tienda', $tiendaId))
                ->where('revision_cierre', 'PENDIENTE')->where('estatus', 'CERRADA')->count() : 0;
        return view('inicio', compact(
            'alertasCierre',
            'acceso',
            'indicadores',
            'periodos',
            'periodo',
            'inicio',
            'fechaLocal',
            'pedidosPendientes',
            'pedidos',
            'ultimascompras',
            'UsuariosPedidos',
            'UsuarioCompras',
            'rentabilidad',
            'facturacion',
            'movimiento',
            'vencimientos'
        ));
    }

    private function calcularVariacion(float $actual, float $anterior): ?float
    {
        if ($anterior === 0.0) {
            return $actual === 0.0 ? 0.0 : null;
        }

        return round((($actual - $anterior) / $anterior) * 100, 1);
    }
}
