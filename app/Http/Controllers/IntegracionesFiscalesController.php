<?php

namespace App\Http\Controllers;

use App\Models\DocumentoFiscal;
use App\Models\FacturasModel;
use App\Models\IntegracionFiscal;
use App\Models\ProveedorFiscal;
use App\Models\SerieFiscal;
use App\Services\Fiscal\AdministradorConectoresFiscales;
use App\Services\Fiscal\CatalogoProveedoresFiscales;
use App\Services\Fiscal\ValidadorEndpointFiscal;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Throwable;

class IntegracionesFiscalesController extends Controller
{
    public function index(CatalogoProveedoresFiscales $catalogo)
    {
        $catalogo->sincronizar();
        $tiendaId = (int) session('tienda_actual');
        $integraciones = IntegracionFiscal::with('proveedor')->where('id_tienda', $tiendaId)->latest()->get();
        $proveedores = ProveedorFiscal::where('activo', true)->orderBy('nombre')->get();
        $documentos = DocumentoFiscal::with('integracion.proveedor')->where('id_tienda', $tiendaId)->latest()->limit(12)->get();
        $facturasPendientes = FacturasModel::query()
            ->where('id_tienda', $tiendaId)->where('tipo', 'VENT')
            ->whereNotExists(function ($query) {
                $query->selectRaw('1')->from('documentos_fiscales as df')
                    ->whereColumn('df.id_factura', 'facturas.id_factura')
                    ->whereColumn('df.id_tienda', 'facturas.id_tienda')
                    ->where('df.tipo_documento', 'FACTURA');
            })->latest('fecha_creacion')->limit(10)->get();
        $predeterminada = $integraciones->firstWhere('predeterminada', true) ?? $integraciones->first();

        return view('facturacion-digital.index', compact(
            'integraciones', 'proveedores', 'documentos', 'facturasPendientes', 'predeterminada'
        ));
    }

    public function store(Request $request, ValidadorEndpointFiscal $validador)
    {
        $datos = $this->validar($request);
        $tiendaId = (int) session('tienda_actual');
        $url = $validador->validar($datos['url_base']);

        $integracion = DB::transaction(function () use ($datos, $tiendaId, $url, $request) {
            $primera = ! IntegracionFiscal::where('id_tienda', $tiendaId)->exists();

            return IntegracionFiscal::create([
                'id_tienda' => $tiendaId,
                'proveedor_fiscal_id' => $datos['proveedor_fiscal_id'],
                'nombre' => $datos['nombre'],
                'ambiente' => $datos['ambiente'],
                'url_base' => $url,
                'tipo_autenticacion' => $datos['tipo_autenticacion'],
                'credenciales' => $this->credenciales($request),
                'configuracion' => $this->configuracion($request),
                'estado' => IntegracionFiscal::ESTADO_PENDIENTE,
                'predeterminada' => $primera || $request->boolean('predeterminada'),
                'emision_habilitada' => false,
                'creado_por' => Auth::id(),
                'actualizado_por' => Auth::id(),
            ]);
        });

        return redirect()->route('facturacion-digital.integraciones.edit', $integracion)
            ->withSuccess('Conexión creada. Ejecuta la prueba antes de habilitar la emisión.');
    }

    public function edit(IntegracionFiscal $integracionFiscal)
    {
        $this->autorizarTienda($integracionFiscal);
        $integracionFiscal->load('proveedor', 'series');

        return view('facturacion-digital.edit', ['integracion' => $integracionFiscal]);
    }

    public function update(Request $request, IntegracionFiscal $integracionFiscal, ValidadorEndpointFiscal $validador)
    {
        $this->autorizarTienda($integracionFiscal);
        $datos = $this->validar($request, false);
        $credenciales = array_merge($integracionFiscal->credenciales ?? [], $this->credenciales($request));

        $integracionFiscal->update([
            'nombre' => $datos['nombre'],
            'ambiente' => $datos['ambiente'],
            'url_base' => $validador->validar($datos['url_base']),
            'tipo_autenticacion' => $datos['tipo_autenticacion'],
            'credenciales' => $credenciales,
            'configuracion' => $this->configuracion($request),
            'estado' => IntegracionFiscal::ESTADO_PENDIENTE,
            'emision_habilitada' => false,
            'actualizado_por' => Auth::id(),
        ]);

        return back()->withSuccess('Configuración actualizada. Por seguridad debes probar nuevamente la conexión.');
    }

    public function probar(IntegracionFiscal $integracionFiscal, AdministradorConectoresFiscales $conectores)
    {
        $this->autorizarTienda($integracionFiscal);
        try {
            $resultado = $conectores->resolver($integracionFiscal->load('proveedor'))->probar($integracionFiscal);
            $integracionFiscal->update([
                'estado' => $resultado['ok'] ? IntegracionFiscal::ESTADO_ACTIVA : IntegracionFiscal::ESTADO_ERROR,
                'ultima_prueba_at' => now(),
                'ultima_respuesta' => $resultado['mensaje'],
                'emision_habilitada' => $resultado['ok'] ? $integracionFiscal->emision_habilitada : false,
                'actualizado_por' => Auth::id(),
            ]);

            return $resultado['ok']
                ? back()->withSuccess($resultado['mensaje'])
                : back()->withErrors(['conexion' => $resultado['mensaje']]);
        } catch (Throwable $e) {
            report($e);
            $integracionFiscal->update([
                'estado' => IntegracionFiscal::ESTADO_ERROR,
                'ultima_prueba_at' => now(),
                'ultima_respuesta' => 'No fue posible establecer la conexión.',
                'emision_habilitada' => false,
            ]);

            return back()->withErrors(['conexion' => 'No fue posible conectar con el proveedor. Revisa la URL y las credenciales.']);
        }
    }

    public function activar(Request $request, IntegracionFiscal $integracionFiscal)
    {
        $this->autorizarTienda($integracionFiscal);
        abort_unless($integracionFiscal->estado === IntegracionFiscal::ESTADO_ACTIVA, 422, 'Prueba la conexión antes de habilitarla.');

        DB::transaction(function () use ($integracionFiscal, $request) {
            if ($request->boolean('predeterminada')) {
                IntegracionFiscal::where('id_tienda', $integracionFiscal->id_tienda)
                    ->whereKeyNot($integracionFiscal->id)->update(['predeterminada' => false]);
            }
            $integracionFiscal->update([
                'predeterminada' => $request->boolean('predeterminada', $integracionFiscal->predeterminada),
                'emision_habilitada' => $request->boolean('emision_habilitada'),
                'actualizado_por' => Auth::id(),
            ]);
        });

        return back()->withSuccess('Estado de emisión actualizado.');
    }

    public function guardarSerie(Request $request, IntegracionFiscal $integracionFiscal)
    {
        $this->autorizarTienda($integracionFiscal);
        $datos = $request->validate([
            'tipo_documento' => ['required', Rule::in(['FACTURA', 'NOTA_CREDITO', 'NOTA_DEBITO'])],
            'serie' => ['required', 'string', 'max:30', 'regex:/^[A-Za-z0-9\-_]+$/'],
            'siguiente_numero' => ['required', 'integer', 'min:1'],
            'activa' => ['nullable', 'boolean'],
        ]);
        $serie = SerieFiscal::where('id_tienda', $integracionFiscal->id_tienda)
            ->where('tipo_documento', $datos['tipo_documento'])
            ->where('serie', strtoupper($datos['serie']))->first();
        if ($serie && $serie->siguiente_numero > (int) $datos['siguiente_numero']) {
            return back()->withErrors(['siguiente_numero' => 'El consecutivo no puede retroceder.']);
        }

        SerieFiscal::updateOrCreate(
            [
                'id_tienda' => $integracionFiscal->id_tienda,
                'tipo_documento' => $datos['tipo_documento'],
                'serie' => strtoupper($datos['serie']),
            ],
            [
                'integracion_fiscal_id' => $integracionFiscal->id,
                'siguiente_numero' => $datos['siguiente_numero'],
                'activa' => $request->boolean('activa', true),
            ]
        );

        return back()->withSuccess('Serie fiscal guardada.');
    }

    private function validar(Request $request, bool $incluyeProveedor = true): array
    {
        $reglas = [
            'nombre' => ['required', 'string', 'max:160'],
            'ambiente' => ['required', Rule::in(['PRUEBAS', 'PRODUCCION'])],
            'url_base' => ['required', 'url', 'max:500'],
            'tipo_autenticacion' => ['required', Rule::in(['API_KEY', 'BEARER', 'BASIC', 'NINGUNA'])],
            'health_path' => ['nullable', 'string', 'max:160', 'regex:/^\//'],
            'issue_path' => ['nullable', 'string', 'max:160', 'regex:/^\//'],
            'timeout' => ['nullable', 'integer', 'min:3', 'max:60'],
            'api_key_header' => ['nullable', 'string', 'max:100', 'regex:/^[A-Za-z0-9-]+$/'],
            'response_number_path' => ['nullable', 'string', 'max:160'],
            'response_control_path' => ['nullable', 'string', 'max:160'],
            'response_hash_path' => ['nullable', 'string', 'max:160'],
            'api_key' => ['nullable', 'string', 'max:4096'],
            'token' => ['nullable', 'string', 'max:4096'],
            'usuario' => ['nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:4096'],
            'client_id' => ['nullable', 'string', 'max:255'],
            'client_secret' => ['nullable', 'string', 'max:4096'],
        ];
        if ($incluyeProveedor) {
            $reglas['proveedor_fiscal_id'] = ['required', 'exists:proveedores_fiscales,id'];
        }

        return $request->validate($reglas);
    }

    private function credenciales(Request $request): array
    {
        $credenciales = collect($request->only(['api_key', 'token', 'usuario', 'password', 'client_id', 'client_secret']))
            ->filter(fn ($valor) => is_string($valor) && trim($valor) !== '')
            ->map(fn ($valor) => trim($valor))->all();

        if ($request->input('tipo_autenticacion') === 'BEARER' && ! empty($credenciales['api_key'])) {
            $credenciales['token'] = $credenciales['api_key'];
            unset($credenciales['api_key']);
        }

        return $credenciales;
    }

    private function configuracion(Request $request): array
    {
        $defaults = config('facturacion_fiscal.defaults', []);

        return [
            'health_path' => $request->input('health_path', $defaults['health_path']),
            'issue_path' => $request->input('issue_path', $defaults['issue_path']),
            'timeout' => (int) $request->input('timeout', $defaults['timeout']),
            'api_key_header' => $request->input('api_key_header', 'X-API-Key'),
            'response_number_path' => $request->input('response_number_path', $defaults['response_number_path']),
            'response_control_path' => $request->input('response_control_path', $defaults['response_control_path']),
            'response_hash_path' => $request->input('response_hash_path', $defaults['response_hash_path']),
        ];
    }

    private function autorizarTienda(IntegracionFiscal $integracion): void
    {
        abort_unless((int) $integracion->id_tienda === (int) session('tienda_actual'), 404);
    }
}
