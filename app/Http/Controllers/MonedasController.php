<?php

namespace App\Http\Controllers;

use App\Models\Moneda;
use App\Services\PreciosCatalogo;
use App\Services\TasaBcv;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MonedasController extends Controller
{
    public function index(Request $request, TasaBcv $bcv, PreciosCatalogo $precios): View
    {
        $hoy = now(TasaBcv::ZONA)->toDateString();
        $datos = $request->validate(['fecha' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:'.$hoy]]);
        $fecha = $datos['fecha'] ?? null;
        $monedas = Moneda::where('id_tienda', $this->tiendaId())
            ->orderByDesc('es_principal')->orderBy('nombre_moneda')->get();
        $vigente = $bcv->vigente();
        $consultada = $fecha ? $bcv->vigente($fecha) : null;
        $historial = DB::table('tasas_bcv')->orderByDesc('fecha_valor')->paginate(15)->withQueryString();

        $monedaCatalogo = $precios->base($this->tiendaId());

        return view('Monedas.index', compact('monedas', 'vigente', 'consultada', 'fecha', 'hoy', 'historial', 'monedaCatalogo'));
    }

    public function sincronizarBcv(TasaBcv $bcv): RedirectResponse
    {
        try {
            $tasa = Cache::lock('sincronizar-bcv', 30)->block(2, fn () => $bcv->sincronizar());
        } catch (\Exception $error) {
            report($error);
            return back()->withError('No se pudo verificar la publicación del BCV. Se conserva la última tasa registrada.');
        }

        return back()->withSuccess('Publicación del BCV verificada. Fecha valor: '.$tasa->fecha_valor.'.');
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validar($request);
        $tiendaId = $this->tiendaId();

        Moneda::create([
            'id_moneda' => ((int) Moneda::max('id_moneda')) + 1,
            'id_tienda' => $tiendaId,
            'nombre_moneda' => trim($datos['nombre_moneda']),
            'abreviatura_moneda' => strtoupper(trim($datos['abreviatura_moneda'])),
            'simbolo_moneda' => trim($datos['simbolo_moneda']),
            'tasa_cambio' => $datos['tasa_cambio'],
            'es_principal' => false,
            'decimales' => $datos['decimales'],
            'activo' => 'SI',
            'fecha_creacion' => now(),
            'creado_por' => Auth::id(),
        ]);

        return back()->withSuccess('Moneda agregada. La tasa queda bajo control manual de la empresa.');
    }

    public function update(Request $request, Moneda $moneda): RedirectResponse
    {
        $this->autorizar($moneda);
        $this->protegerMonedaBase($moneda);
        $datos = $this->validar($request, $moneda);
        $moneda->update([
            'nombre_moneda' => trim($datos['nombre_moneda']),
            'abreviatura_moneda' => strtoupper(trim($datos['abreviatura_moneda'])),
            'simbolo_moneda' => trim($datos['simbolo_moneda']),
            'tasa_cambio' => $moneda->es_principal ? 1 : $datos['tasa_cambio'],
            'decimales' => $datos['decimales'],
        ]);

        return back()->withSuccess('Moneda actualizada.');
    }

    public function principal(Moneda $moneda, \App\Services\MonedaDelNegocio $monedaNegocio): RedirectResponse
    {
        $this->autorizar($moneda);
        if ($moneda->activo !== 'SI') {
            throw ValidationException::withMessages(['moneda' => 'Active la moneda antes de establecerla como principal.']);
        }

        $monedaNegocio->establecer($this->tiendaId(), $moneda->abreviatura_moneda, Auth::id());

        return back()->withSuccess('Moneda del negocio actualizada. El catálogo se convirtió a la moneda elegida con la tasa BCV registrada. Los documentos anteriores conservan su moneda y tasa.');
    }

    public function estado(Moneda $moneda): RedirectResponse
    {
        $this->autorizar($moneda);
        $this->protegerMonedaBase($moneda);
        if ($moneda->es_principal) {
            throw ValidationException::withMessages(['moneda' => 'La moneda principal no puede desactivarse.']);
        }
        $moneda->update(['activo' => $moneda->activo === 'SI' ? 'NO' : 'SI']);

        return back()->withSuccess('Estado de la moneda actualizado.');
    }

    private function protegerMonedaBase(Moneda $moneda): void
    {
        if (in_array($moneda->abreviatura_moneda, ['VES', 'USD'], true)) {
            throw ValidationException::withMessages(['moneda' => 'Bolívar y dólar son monedas base y deben permanecer activas.']);
        }
    }

    private function validar(Request $request, ?Moneda $moneda = null): array
    {
        if (is_string($request->input('abreviatura_moneda'))) {
            $request->merge(['abreviatura_moneda' => strtoupper(trim($request->input('abreviatura_moneda')))]);
        }
        return $request->validate([
            'nombre_moneda' => ['required', 'string', 'max:80'],
            'abreviatura_moneda' => [
                'required', 'string', 'size:3', 'not_in:VES,USD',
                Rule::unique('monedas', 'abreviatura_moneda')
                    ->where(fn ($query) => $query->where('id_tienda', $this->tiendaId()))
                    ->ignore($moneda?->id_moneda, 'id_moneda'),
            ],
            'simbolo_moneda' => ['required', 'string', 'max:10'],
            'tasa_cambio' => ['required', 'numeric', 'gt:0'],
            'decimales' => ['required', 'integer', 'min:0', 'max:4'],
        ]);
    }

    private function autorizar(Moneda $moneda): void
    {
        abort_unless((int) $moneda->id_tienda === $this->tiendaId(), 404);
    }

    private function tiendaId(): int
    {
        $id = (int) session('tienda_actual');
        abort_if($id <= 0, 409, 'Seleccione una tienda.');
        return $id;
    }
}
