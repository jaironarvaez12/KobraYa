<?php
namespace App\Http\Controllers;

use App\Models\{ClientesModel, PerfilClienteCrm, CampanaMarketing};
use App\Services\GestionMarketing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class MarketingController extends Controller
{
    public function index(Request $r)
    {
        $r->validate(['buscar' => 'nullable|string|max:150', 'estado' => 'nullable|in:'.implode(',', array_keys(PerfilClienteCrm::ESTADOS)), 'pendientes' => 'nullable|boolean']);
        $clientes = DB::table('clientes as c')->leftJoin('perfiles_clientes_crm as p', fn ($j) => $j->on('p.id_cliente', '=', 'c.id_cliente')->on('p.id_tienda', '=', 'c.id_tienda'))
            ->where('c.id_tienda', session('tienda_actual'))->where('c.activo', 'SI')
            ->when($r->filled('buscar'), fn ($q) => $q->where('c.nombre_cliente', 'like', '%'.$r->buscar.'%'))
            ->when($r->filled('estado'), fn ($q) => $q->whereRaw("COALESCE(p.estado, 'NUEVO') = ?", [$r->estado]))
            ->when($r->boolean('pendientes'), fn ($q) => $q->whereNotNull('p.proximo_contacto')->where('p.proximo_contacto', '<=', now()))
            ->orderBy('c.nombre_cliente')->select('c.*', 'p.estado as estado_crm', 'p.etiquetas', 'p.consentimiento', 'p.proximo_contacto')->paginate(20)->withQueryString();
        $campanas = CampanaMarketing::where('id_tienda', session('tienda_actual'))->latest()->paginate(10, ['*'], 'campanas');
        return view('Marketing.index', compact('clientes', 'campanas'));
    }
    private function cliente(int $id): ClientesModel { return ClientesModel::where('id_tienda', session('tienda_actual'))->findOrFail($id); }
    public function show(int $cliente)
    {
        $cliente = $this->cliente($cliente);
        $perfil = PerfilClienteCrm::firstOrNew(['id_tienda' => session('tienda_actual'), 'id_cliente' => $cliente->getKey()]);
        $seguimientos = DB::table('seguimientos_clientes as s')->leftJoin('users as u', 'u.id', '=', 's.creado_por')->where('s.id_tienda', session('tienda_actual'))->where('s.id_cliente', $cliente->getKey())->orderByDesc('s.fecha')->select('s.*', 'u.name as autor')->paginate(15);
        return view('Marketing.cliente', compact('cliente', 'perfil', 'seguimientos'));
    }
    public function update(Request $r, int $cliente)
    {
        $this->cliente($cliente);
        $d = $r->validate(['estado' => 'required|in:'.implode(',', array_keys(PerfilClienteCrm::ESTADOS)), 'etiquetas' => 'nullable|string|max:300', 'consentimiento' => 'required|boolean', 'proximo_contacto' => 'nullable|date_format:Y-m-d\TH:i']);
        DB::transaction(function () use ($d, $r, $cliente) {
            DB::table('clientes')->where('id_cliente', $cliente)->lockForUpdate()->first();
            $p = PerfilClienteCrm::firstOrNew(['id_tienda' => session('tienda_actual'), 'id_cliente' => $cliente]);
            $p->fill($d); $p->consentimiento_en = $r->boolean('consentimiento') ? ($p->consentimiento_en ?? now()) : null;
            $p->proximo_contacto = !empty($d['proximo_contacto']) ? Carbon::parse($d['proximo_contacto'], 'America/Caracas')->setTimezone(config('app.timezone')) : null;
            $p->actualizado_por = $r->user()->id; $p->save();
        });
        return back()->withSuccess('Seguimiento comercial actualizado.');
    }
    public function seguimiento(Request $r, int $cliente)
    {
        $this->cliente($cliente); $d = $r->validate(['canal' => 'required|in:LLAMADA,WHATSAPP,EMAIL,PRESENCIAL,OTRO', 'nota' => 'required|string|max:2000']);
        DB::table('seguimientos_clientes')->insert($d + ['id_tienda' => session('tienda_actual'), 'id_cliente' => $cliente, 'fecha' => now(), 'creado_por' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        return back()->withSuccess('Contacto registrado.');
    }
    public function store(Request $r)
    {
        $d = $r->validate(['nombre' => 'required|string|max:150', 'canal' => 'required|in:EMAIL,WHATSAPP', 'estado_cliente' => 'nullable|in:'.implode(',', array_keys(PerfilClienteCrm::ESTADOS)), 'etiqueta' => 'nullable|string|max:80', 'dias_sin_compra' => 'nullable|integer|min:1|max:3650', 'mensaje' => 'required|string|max:10000']);
        $c = CampanaMarketing::create($d + ['id_tienda' => session('tienda_actual'), 'creado_por' => $r->user()->id]);
        return redirect()->route('marketing.campanas.show', $c);
    }
    private function autorizar(CampanaMarketing $c): void { abort_unless((int) $c->id_tienda === (int) session('tienda_actual'), 404); }
    public function campana(CampanaMarketing $campana, GestionMarketing $gestion)
    {
        $this->autorizar($campana);
        $audiencia = $campana->estado === 'BORRADOR' ? $gestion->audiencia($campana) : collect();
        $destinatarios = $gestion->destinatarios($campana)->paginate(25);
        return view('Marketing.campana', compact('campana', 'audiencia', 'destinatarios'));
    }
    public function preparar(CampanaMarketing $campana, GestionMarketing $gestion)
    {
        $this->autorizar($campana); $n = $gestion->preparar($campana);
        return back()->withSuccess($n.' destinatarios preparados. No se enviaron mensajes.');
    }
    public function contacto(Request $r, CampanaMarketing $campana, GestionMarketing $gestion)
    {
        $this->autorizar($campana); abort_unless($campana->estado === 'PREPARADA', 422);
        $d = $r->validate(['destinatario_id' => 'required|integer', 'estado' => 'required|in:CONTACTADO,EXCLUIDO']);
        $destinatario = $gestion->destinatarios($campana)->where('d.id', $d['destinatario_id'])->first(); abort_unless($destinatario, 404);
        DB::table('destinatarios_campana')->where('id', $destinatario->id)->update(['estado' => $d['estado'], 'gestionado_en' => now(), 'gestionado_por' => $r->user()->id, 'updated_at' => now()]);
        return back()->withSuccess('Gestión del contacto registrada.');
    }
    public function exportar(CampanaMarketing $campana, GestionMarketing $gestion)
    {
        $this->autorizar($campana); abort_unless($campana->estado === 'PREPARADA', 422);
        $filas = $gestion->destinatarios($campana)->where('d.estado', '!=', 'EXCLUIDO')->get();
        return response()->streamDownload(function () use ($filas, $campana, $gestion) {
            $f = fopen('php://output', 'w'); fwrite($f, "\xEF\xBB\xBF"); fputcsv($f, ['Cliente', 'Contacto', 'Estado', 'Mensaje'], ';');
            foreach ($filas as $p) {
                $contacto = $campana->canal === 'EMAIL' ? $p->correo_actual : $gestion->telefono($p->telefono_actual);
                if (!$contacto || ($campana->canal === 'EMAIL' && !filter_var($contacto, FILTER_VALIDATE_EMAIL))) continue;
                fputcsv($f, array_map(fn ($s) => preg_match('/^[\s]*[=+@-]/u', (string) $s) ? "'".$s : $s, [$p->nombre, $contacto, $p->estado, str_replace('{nombre}', $p->nombre, $campana->mensaje)]), ';');
            } fclose($f);
        }, 'campana-'.$campana->id.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
