<?php

namespace App\Http\Controllers;

use App\Models\TiendasModel;
use App\Services\ReporteRentabilidad;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;

class ReportesRentabilidadController extends Controller
{
    public function __construct(private readonly ReporteRentabilidad $reporte) {}

    public function index(Request $request)
    {
        $datos = $this->datos($request);
        $filas = $datos['productos'];
        $pagina = max(1, $request->integer('page', 1));
        $datos['productos'] = new LengthAwarePaginator($filas->forPage($pagina, 30)->values(), $filas->count(), 30, $pagina, [
            'path' => $request->url(), 'query' => $request->query(),
        ]);

        return view('Reportes.rentabilidad.index', $datos);
    }

    public function exportar(Request $request)
    {
        $request->validate(['formato' => ['nullable', 'in:csv,pdf']]);
        $datos = $this->datos($request);
        $nombre = 'rentabilidad-'.$datos['desde']->format('Y-m-d').'-'.$datos['hasta']->format('Y-m-d');

        if ($request->input('formato') === 'pdf') {
            return Pdf::loadView('Reportes.rentabilidad.pdf', $datos)->setPaper('a4', 'landscape')->download($nombre.'.pdf');
        }

        return response()->streamDownload(function () use ($datos) {
            $archivo = fopen('php://output', 'w');
            fwrite($archivo, "\xEF\xBB\xBF");
            fputcsv($archivo, ['Resumen general', 'Moneda', 'Ventas netas', 'Costo', 'Resultado bruto', 'Margen %', 'Unidades de productos', 'Unidades de servicios', 'Promedio de artículos por venta', 'Gastos fijos', 'Gastos variables', 'Resultado operativo estimado'], ';', '"', '');
            foreach ($datos['resumen'] as $fila) {
                fputcsv($archivo, ['Total', $fila['moneda'], $this->numero($fila['ingresos']), $this->numero($fila['costo']),
                    $this->numero($fila['ganancia']), $this->numero($fila['margen']), $fila['unidades_productos'], $fila['unidades_servicios'], $this->numero($fila['promedio_articulos']), $this->numero($fila['gastos_fijos']), $this->numero($fila['gastos_variables']), $this->numero($fila['resultado_operativo'])], ';', '"', '');
            }
            fputcsv($archivo, [], ';', '"', '');
            fputcsv($archivo, ['Artículo', 'Tipo', 'Moneda', 'Unidades', 'Ventas netas', 'Costo', 'Resultado bruto', 'Margen %'], ';', '"', '');
            foreach ($datos['productos'] as $fila) {
                $nombre = preg_match('/^[\s\x{FEFF}]*[=+@-]/u', $fila['nombre']) ? "'".$fila['nombre'] : $fila['nombre'];
                fputcsv($archivo, [$nombre, $fila['tipo'], $fila['moneda'], number_format($fila['cantidad'], 4, ',', ''),
                    $this->numero($fila['ingresos']), $this->numero($fila['costo']),
                    $this->numero($fila['ganancia']), $this->numero($fila['margen'])], ';', '"', '');
            }
            fputcsv($archivo, [], ';', '"', '');
            fputcsv($archivo, ['Facturación mensual', 'Moneda', 'Total facturado (con IVA y envío)', 'Facturación neta', 'Utilidad bruta'], ';', '"', '');
            foreach ($datos['facturacion'] as $grupo) {
                foreach ($grupo['meses'] as $fila) {
                    fputcsv($archivo, [$fila['mes'], $fila['moneda'], $this->numero($fila['facturado']), $this->numero($fila['ingresos']), $this->numero($fila['ganancia'])], ';', '"', '');
                }
            }
            fputcsv($archivo, [], ';', '"', '');
            fputcsv($archivo, ['Productos sin ventas en el período (catálogo activo)'], ';', '"', '');
            foreach ($datos['movimiento']['sin'] as $fila) {
                $nombre = preg_match('/^[\s\x{FEFF}]*[=+@-]/u', $fila->nombre) ? "'".$fila->nombre : $fila->nombre;
                fputcsv($archivo, [$nombre], ';', '"', '');
            }
            fputcsv($archivo, ['Ventas netas después de descuentos, sin IVA ni envío. Resultado bruto antes de gastos operativos. Pendiente significa costo histórico incompleto.'], ';', '"', '');
            fclose($archivo);
        }, $nombre.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function datos(Request $request): array
    {
        $filtros = $request->validate([
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d'],
            'buscar' => ['nullable', 'string', 'max:120'],
            'tipo' => ['nullable', 'in:PRODUCTO,SERVICIO,COMPUESTO'],
        ]);
        $hoy = CarbonImmutable::now('America/Caracas');
        $hasta = CarbonImmutable::parse($filtros['hasta'] ?? $hoy->toDateString(), 'America/Caracas')->startOfDay();
        $desde = CarbonImmutable::parse($filtros['desde'] ?? $hasta->startOfMonth()->toDateString(), 'America/Caracas')->startOfDay();
        if ($desde->gt($hasta)) {
            throw ValidationException::withMessages(['desde' => 'La fecha inicial debe ser anterior a la fecha final.']);
        }
        $buscar = trim($filtros['buscar'] ?? '');
        $tipo = $filtros['tipo'] ?? '';
        $tienda = TiendasModel::with('empresa')->where('id_empresa', session('empresa_actual'))->findOrFail(session('tienda_actual'));

        $datos = $this->reporte->generar($tienda->id_tienda, $desde, $hasta->addDay(), $buscar, $tipo ?: null);
        $todos = $buscar || $tipo ? $this->reporte->generar($tienda->id_tienda, $desde, $hasta->addDay()) : $datos;
        return [...$datos,
            'movimiento' => $this->reporte->movimiento($tienda->id_tienda, $todos['productos'], $hasta->addDay()),
            'facturacion' => $this->reporte->facturacionMensual($tienda->id_tienda, $desde, $hasta->addDay()),
            'desde' => $desde, 'hasta' => $hasta, 'buscar' => $buscar, 'tipo' => $tipo, 'tienda' => $tienda];
    }

    private function numero(?float $valor): string
    {
        return $valor === null ? 'Pendiente' : number_format($valor, 2, ',', '');
    }
}
