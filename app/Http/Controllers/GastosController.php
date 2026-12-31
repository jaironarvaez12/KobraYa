<?php
namespace App\Http\Controllers;

use App\Models\{GastoOperativo, GastoFijo, CuentaBancaria, CajaChica};
use App\Services\GestionGastos;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class GastosController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['mes' => 'nullable|date_format:Y-m', 'estado' => 'nullable|in:PENDIENTE,PAGADO,ANULADO', 'tipo' => 'nullable|in:FIJO,VARIABLE']);
        $mes = $r->input('mes', now('America/Caracas')->format('Y-m')); $tienda = (int) session('tienda_actual');
        $consulta = GastoOperativo::where('id_tienda', $tienda)->whereDate('fecha', '>=', $mes.'-01')->whereDate('fecha', '<=', \Carbon\Carbon::parse($mes.'-01')->endOfMonth()->toDateString());
        $resumen = (clone $consulta)->where('estado', '!=', 'ANULADO')->get()->groupBy('moneda')->map(fn ($g) => ['fijos' => $g->where('tipo', 'FIJO')->sum('monto'), 'variables' => $g->where('tipo', 'VARIABLE')->sum('monto'), 'pagados' => $g->where('estado', 'PAGADO')->sum('monto'), 'pendientes' => $g->where('estado', 'PENDIENTE')->sum('monto')]);
        $gastos = $consulta->when($r->filled('estado'), fn ($q) => $q->where('estado', $r->estado))->when($r->filled('tipo'), fn ($q) => $q->where('tipo', $r->tipo))->orderBy('fecha_vencimiento')->paginate(20)->withQueryString();
        $fijos = GastoFijo::where('id_tienda', $tienda)->orderBy('concepto')->get();
        $bancos = CuentaBancaria::where('id_tienda', $tienda)->where('activa', true)->get();
        $cajas = CajaChica::where('id_tienda', $tienda)->where('activa', true)->get();
        return view('Gastos.index', compact('mes', 'gastos', 'fijos', 'resumen', 'bancos', 'cajas'));
    }
    private function reglas(): array { return ['concepto' => 'required|string|max:180', 'categoria' => 'required|string|max:80', 'moneda' => 'required|in:VES,USD', 'monto' => 'required|numeric|min:0.01|max:999999999.99']; }
    public function store(Request $r)
    {
        $d = $r->validate($this->reglas() + ['tipo' => 'required|in:FIJO,VARIABLE', 'fecha' => 'required|date_format:Y-m-d', 'fecha_vencimiento' => 'required|date_format:Y-m-d', 'observaciones' => 'nullable|string|max:1000', 'clave_alta' => 'required|uuid']);
        DB::transaction(function () use ($d, $r) {
            DB::table('tiendas')->where('id_tienda', session('tienda_actual'))->lockForUpdate()->first();
            if (GastoOperativo::where('clave_alta', $d['clave_alta'])->exists()) throw \Illuminate\Validation\ValidationException::withMessages(['gasto' => 'Este gasto ya fue registrado.']);
            GastoOperativo::create($d + ['id_tienda' => session('tienda_actual'), 'id_empresa' => session('empresa_actual'), 'creado_por' => $r->user()->id]);
        });
        return back()->withSuccess('Gasto registrado como pendiente.');
    }
    public function fijo(Request $r)
    {
        $d = $r->validate($this->reglas() + ['dia_vencimiento' => 'required|integer|min:1|max:31']);
        GastoFijo::create($d + ['id_tienda' => session('tienda_actual'), 'id_empresa' => session('empresa_actual'), 'activo' => true, 'creado_por' => $r->user()->id]);
        return back()->withSuccess('Gasto fijo guardado. Genera los pendientes del mes cuando corresponda.');
    }
    public function update(Request $r, GastoFijo $gastoFijo)
    {
        $this->autorizar($gastoFijo); $d = $r->validate($this->reglas() + ['dia_vencimiento' => 'required|integer|min:1|max:31', 'activo' => 'required|boolean']);
        $gastoFijo->update($d); return back()->withSuccess('Plantilla actualizada. Los gastos ya generados conservan sus importes.');
    }
    public function generar(Request $r, GestionGastos $gestion)
    {
        $d = $r->validate(['periodo' => 'required|date_format:Y-m']);
        $n = $gestion->generar((int) session('tienda_actual'), $d['periodo'], $r->user()->id);
        return back()->withSuccess($n.' gastos fijos generados. Los existentes no se duplican.');
    }
    public function pagar(Request $r, GastoOperativo $gasto, GestionGastos $gestion)
    {
        $this->autorizar($gasto); $d = $r->validate(['origen_pago' => 'required|in:BANCO,CAJA_CHICA,EXTERNO', 'cuenta_bancaria_id' => 'nullable|integer|required_if:origen_pago,BANCO', 'caja_chica_id' => 'nullable|integer|required_if:origen_pago,CAJA_CHICA', 'referencia' => 'nullable|string|max:120']);
        $gestion->pagar($gasto, $d, $r->user()->id); return back()->withSuccess('Pago registrado.');
    }
    public function cancelar(Request $r, GastoOperativo $gasto, GestionGastos $gestion)
    {
        $this->autorizar($gasto); $gestion->anular($gasto, $r->user()->id); return back()->withSuccess('Gasto anulado y pago reversado cuando corresponde.');
    }
    private function autorizar($g): void { abort_unless((int) $g->id_tienda === (int) session('tienda_actual') && (int) $g->id_empresa === (int) session('empresa_actual'), 404); }
}
