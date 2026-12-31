<?php

namespace App\Http\Controllers;

use App\Models\CuentaBancaria;
use App\Models\Moneda;
use App\Models\MovimientoBancario;
use App\Services\GestionBancos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BancosController extends Controller
{
    public function index()
    {
        $cuentas = CuentaBancaria::where('id_tienda', session('tienda_actual'))->orderByDesc('activa')->orderBy('nombre')->get();
        $resumen = $cuentas->where('activa', true)->groupBy('moneda')->map(fn ($grupo) => $grupo->sum('saldo'));
        $cobros = MovimientoBancario::where('id_tienda', session('tienda_actual'))->where('tipo', 'COBRO')
            ->where('created_at', '>=', now('America/Caracas')->startOfMonth()->timezone(config('app.timezone')))
            ->selectRaw('cuenta_bancaria_id, SUM(monto) as monto')->groupBy('cuenta_bancaria_id')->pluck('monto', 'cuenta_bancaria_id');
        $monedas = Moneda::where('id_tienda', session('tienda_actual'))->where('activo', 'SI')->get();
        return view('Bancos.index', compact('cuentas', 'resumen', 'cobros', 'monedas'));
    }

    public function store(Request $request, GestionBancos $bancos)
    {
        $datos = $request->validate([...$this->reglas(),
            'moneda' => ['required', 'string', 'size:3', Rule::exists('monedas', 'abreviatura_moneda')->where(fn ($q) => $q->where('id_tienda', session('tienda_actual'))->where('activo', 'SI'))],
            'saldo_inicial' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'clave_idempotencia' => ['required', 'uuid'],
        ]);
        $cuenta = DB::transaction(function () use ($request, $datos, $bancos) {
            // Serializa el alta para que un reenvío no cree una cuenta duplicada.
            DB::table('tiendas')->where('id_tienda', session('tienda_actual'))->lockForUpdate()->first();
            if (CuentaBancaria::where('clave_alta', $datos['clave_idempotencia'])->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['nombre' => 'Esta cuenta ya fue registrada.']);
            }
            $cuenta = CuentaBancaria::create(collect($datos)->only(['nombre', 'banco', 'numero', 'titular', 'moneda'])->all() + [
                'id_empresa' => (int) session('empresa_actual'), 'id_tienda' => (int) session('tienda_actual'),
                'creado_por' => $request->user()->id, 'saldo' => 0,
                'clave_alta' => $datos['clave_idempotencia'],
            ]);
            if ((float) $datos['saldo_inicial'] > 0) {
                $bancos->manual($cuenta, ['tipo' => 'APERTURA', 'monto' => $datos['saldo_inicial'],
                    'descripcion' => 'Saldo inicial de la cuenta', 'clave_idempotencia' => $datos['clave_idempotencia']], $request->user()->id);
            }
            return $cuenta;
        });
        return redirect()->route('bancos.show', $cuenta)->withSuccess('Cuenta bancaria registrada. Vincúlala a los métodos de pago que reciben dinero en ella.');
    }

    public function show(Request $request, CuentaBancaria $cuentaBancaria)
    {
        $this->autorizar($cuentaBancaria);
        $filtros = $request->validate(['desde' => ['nullable', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'tipo' => ['nullable', 'in:APERTURA,COBRO,PAGO,INGRESO,RETIRO,TRANSFERENCIA,REVERSO']]);
        $consulta = MovimientoBancario::where('cuenta_bancaria_id', $cuentaBancaria->id)->with('creador');
        foreach (['desde' => '>=', 'hasta' => '<'] as $campo => $operador) {
            if (!empty($filtros[$campo])) {
                $fecha = \Carbon\CarbonImmutable::parse($filtros[$campo], 'America/Caracas')->startOfDay();
                $consulta->where('created_at', $operador, ($campo === 'hasta' ? $fecha->addDay() : $fecha)->setTimezone(config('app.timezone')));
            }
        }
        if (!empty($filtros['tipo'])) $consulta->where('tipo', $filtros['tipo']);
        $movimientos = $consulta->latest('id')->paginate(25)->withQueryString();
        $destinos = CuentaBancaria::where('id_tienda', session('tienda_actual'))->where('activa', true)->whereKeyNot($cuentaBancaria->id)->orderBy('nombre')->get();
        $reversados = MovimientoBancario::whereIn('reverso_de_id', $movimientos->pluck('id'))->pluck('reverso_de_id');
        return view('Bancos.show', ['cuenta' => $cuentaBancaria, ...compact('movimientos', 'destinos', 'reversados')]);
    }

    public function update(Request $request, CuentaBancaria $cuentaBancaria)
    {
        $this->autorizar($cuentaBancaria);
        $datos = $request->validate([...$this->reglas(), 'activa' => ['required', 'boolean']]);
        $cuentaBancaria->update($datos);
        return back()->withSuccess('Datos de la cuenta actualizados. El saldo se conserva.');
    }

    public function movimiento(Request $request, CuentaBancaria $cuentaBancaria, GestionBancos $bancos)
    {
        $this->autorizar($cuentaBancaria);
        $datos = $request->validate($this->reglasMovimiento() + ['tipo' => ['required', 'in:INGRESO,RETIRO']]);
        $bancos->manual($cuentaBancaria, $datos, $request->user()->id);
        return back()->withSuccess('Movimiento registrado y saldo actualizado.');
    }

    public function transferir(Request $request, CuentaBancaria $cuentaBancaria, GestionBancos $bancos)
    {
        $this->autorizar($cuentaBancaria);
        $datos = $request->validate($this->reglasMovimiento() + ['destino_id' => ['required', 'integer'], 'monto_destino' => ['nullable', 'numeric', 'min:0.01', 'max:999999999999.99']]);
        $destino = CuentaBancaria::where('id_tienda', session('tienda_actual'))->findOrFail($datos['destino_id']);
        $bancos->transferir($cuentaBancaria, $destino, $datos, $request->user()->id);
        return back()->withSuccess('Transferencia registrada en ambas cuentas.');
    }

    public function reversar(Request $request, MovimientoBancario $movimientoBancario, GestionBancos $bancos)
    {
        abort_unless((int) $movimientoBancario->id_tienda === (int) session('tienda_actual'), 404);
        abort_unless(in_array($movimientoBancario->tipo, ['INGRESO', 'RETIRO', 'TRANSFERENCIA'], true), 422, 'Los cobros y pagos se corrigen desde su venta, pedido o abono.');
        $datos = $request->validate(['motivo' => ['required', 'string', 'max:600']]);
        $bancos->reversar($movimientoBancario, $datos['motivo'], $request->user()->id);
        return back()->withSuccess('Reverso registrado conservando el historial.');
    }

    private function reglas(): array
    {
        return ['nombre' => ['required', 'string', 'max:100'], 'banco' => ['required', 'string', 'max:120'],
            'numero' => ['nullable', 'string', 'max:80'], 'titular' => ['nullable', 'string', 'max:150']];
    }

    private function reglasMovimiento(): array
    {
        return ['monto' => ['required', 'numeric', 'min:0.01', 'max:999999999999.99'], 'descripcion' => ['required', 'string', 'max:600'],
            'referencia' => ['nullable', 'string', 'max:120'], 'clave_idempotencia' => ['required', 'uuid']];
    }

    private function autorizar(CuentaBancaria $cuenta): void
    {
        abort_unless((int) $cuenta->id_tienda === (int) session('tienda_actual') && (int) $cuenta->id_empresa === (int) session('empresa_actual'), 404);
    }
}
