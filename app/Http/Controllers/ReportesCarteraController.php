<?php

namespace App\Http\Controllers;

use App\Models\TiendasModel;
use App\Services\ReporteCartera;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ReportesCarteraController extends Controller
{
    public function __construct(private readonly ReporteCartera $reporte) {}

    public function index(Request $request, string $tipo)
    {
        [$empresaId, $tiendaId] = $this->contexto($request);
        $filtros = $this->filtros($request);
        $config = $this->reporte->configuracion($tipo);
        $consulta = $this->reporte->antiguedad($tipo, $empresaId, $tiendaId, $filtros);
        $resumen = $this->reporte->resumen($consulta);
        $filas = $consulta->orderByDesc('vencido')->orderBy('nombre')->orderBy('tercero_id')->orderBy('moneda')
            ->paginate(20)->withQueryString();
        $monedas = $this->reporte->cuentas($tipo, $empresaId, $tiendaId)->distinct()->orderBy('c.moneda')->pluck('c.moneda');
        $tramos = ReporteCartera::TRAMOS;
        $fecha = $this->reporte->fecha();

        return view('Reportes.cartera.index', compact('tipo', 'filtros', 'config', 'resumen', 'filas', 'monedas', 'tramos', 'fecha'));
    }

    public function exportar(Request $request, string $tipo)
    {
        [$empresaId, $tiendaId] = $this->contexto($request);
        $filtros = $this->filtros($request);
        $consulta = $this->reporte->antiguedad($tipo, $empresaId, $tiendaId, $filtros)->orderBy('nombre')->orderBy('tercero_id')->orderBy('moneda');
        $config = $this->reporte->configuracion($tipo);
        $fecha = $this->reporte->fecha()->format('Y-m-d');

        return response()->streamDownload(function () use ($consulta, $config) {
            $archivo = fopen('php://output', 'w');
            fwrite($archivo, "\xEF\xBB\xBF");
            fputcsv($archivo, [$config['etiqueta'], 'Moneda', 'Documentos pendientes', 'Por vencer / vence hoy', '1-30 días', '31-60 días', '61-90 días', 'Más de 90 días', 'Total vencido', 'Saldo pendiente'], ';', '"', '');
            foreach ($consulta->cursor() as $fila) {
                $datos = [$fila->nombre, $fila->moneda, $fila->documentos];
                foreach ([...array_keys(ReporteCartera::TRAMOS), 'vencido', 'saldo'] as $campo) {
                    $datos[] = number_format((float) $fila->$campo, 2, ',', '');
                }
                // Un nombre de cliente nunca debe ejecutarse como fórmula al abrir el CSV.
                $datos = array_map(fn ($valor) => preg_match('/^[\s\x{FEFF}]*[=+@-]/u', (string) $valor) ? "'".$valor : $valor, $datos);
                fputcsv($archivo, $datos, ';', '"', '');
            }
            fclose($archivo);
        }, "antiguedad-{$tipo}-{$fecha}.csv", ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    public function estado(Request $request, string $tipo, int $tercero)
    {
        [$empresaId, $tiendaId] = $this->contexto($request);
        $filtros = $this->filtros($request);
        $request->validate(['pdf' => ['nullable', 'in:1']]);
        $config = $this->reporte->configuracion($tipo);
        $persona = DB::table($config['terceros'])->where('id_tienda', $tiendaId)->where($config['llave'], $tercero)->first();
        abort_unless($persona, 404);
        $consulta = $this->reporte->cuentas($tipo, $empresaId, $tiendaId, ['moneda' => $filtros['moneda'] ?? null])
            ->where('c.'.$config['llave'], $tercero);
        $resumen = $this->reporte->resumen($this->reporte->antiguedad($tipo, $empresaId, $tiendaId, ['moneda' => $filtros['moneda'] ?? null])
            ->where('c.'.$config['llave'], $tercero));
        $monedas = $this->reporte->cuentas($tipo, $empresaId, $tiendaId)
            ->where('c.'.$config['llave'], $tercero)->distinct()->orderBy('c.moneda')->pluck('c.moneda');
        $consulta->select('c.*')->orderBy('c.fecha_emision')->orderBy('c.id');
        $cuentas = $request->boolean('pdf') ? $consulta->get() : $consulta->paginate(20)->withQueryString();
        $tienda = TiendasModel::with('empresa')->where('id_empresa', $empresaId)->findOrFail($tiendaId);
        $fecha = $this->reporte->fecha();
        $nombre = $persona->{$config['nombre']};
        $datos = compact('tipo', 'config', 'persona', 'nombre', 'resumen', 'cuentas', 'tienda', 'fecha', 'tercero', 'monedas');

        if ($request->boolean('pdf')) {
            return Pdf::loadView('Reportes.cartera.pdf', $datos)->setPaper('a4', 'landscape')
                ->download("estado-{$tipo}-{$tercero}-{$fecha->format('Y-m-d')}.pdf");
        }

        return view('Reportes.cartera.estado', $datos);
    }

    private function contexto(Request $request): array
    {
        $empresaId = (int) $request->session()->get('empresa_actual');
        $tiendaId = (int) $request->session()->get('tienda_actual');
        abort_unless($empresaId > 0 && $tiendaId > 0, 403);

        return [$empresaId, $tiendaId];
    }

    private function filtros(Request $request): array
    {
        return $request->validate([
            'buscar' => ['nullable', 'string', 'max:120'],
            'moneda' => ['nullable', 'string', 'regex:/^[A-Z]{3}$/'],
            'tramo' => ['nullable', Rule::in(['vencida', ...array_keys(ReporteCartera::TRAMOS)])],
        ]);
    }
}
