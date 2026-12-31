<?php
namespace App\Services;

use App\Models\CampanaMarketing;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GestionMarketing
{
    public function audiencia(CampanaMarketing $c)
    {
        $compras = DB::table('punto_venta')->where('id_tienda', $c->id_tienda)->whereNotIn('estatus', ['ANULADO', 'CANCELADO', 'PENDIENTE', 'EN ESPERA'])
            ->selectRaw('id_cliente, MAX(fecha_creacion) as ultima_compra')->groupBy('id_cliente');
        return DB::table('clientes as cl')->join('perfiles_clientes_crm as p', fn ($j) => $j->on('p.id_cliente', '=', 'cl.id_cliente')->on('p.id_tienda', '=', 'cl.id_tienda'))
            ->leftJoinSub($compras, 'v', fn ($j) => $j->on('v.id_cliente', '=', 'cl.id_cliente'))
            ->where('cl.id_tienda', $c->id_tienda)->where('cl.activo', 'SI')->where('p.consentimiento', true)
            ->when($c->estado_cliente, fn ($q) => $q->where('p.estado', $c->estado_cliente))
            ->when($c->dias_sin_compra, fn ($q) => $q->where(fn ($q) => $q->whereNull('v.ultima_compra')->orWhere('v.ultima_compra', '<=', now()->subDays($c->dias_sin_compra))))
            ->orderBy('cl.nombre_cliente')->get(['cl.id_cliente', 'cl.nombre_cliente', 'cl.correo', 'cl.telefono', 'p.etiquetas', 'v.ultima_compra'])
            ->filter(function ($p) use ($c) {
                if ($c->etiqueta && !in_array(mb_strtolower(trim($c->etiqueta)), array_map(fn ($s) => mb_strtolower(trim($s)), explode(',', $p->etiquetas ?? '')), true)) return false;
                return $c->canal === 'EMAIL' ? (bool) filter_var($p->correo, FILTER_VALIDATE_EMAIL) : (bool) $this->telefono($p->telefono);
            })->values();
    }
    public function preparar(CampanaMarketing $campana): int
    {
        return DB::transaction(function () use ($campana) {
            $c = CampanaMarketing::whereKey($campana->id)->lockForUpdate()->firstOrFail();
            if ($c->estado !== 'BORRADOR') throw ValidationException::withMessages(['campana' => 'Esta campaña ya está preparada.']);
            $audiencia = $this->audiencia($c);
            foreach ($audiencia as $p) DB::table('destinatarios_campana')->insert(['campana_id' => $c->id, 'id_cliente' => $p->id_cliente, 'nombre' => $p->nombre_cliente, 'contacto' => $c->canal === 'EMAIL' ? $p->correo : $this->telefono($p->telefono), 'estado' => 'PENDIENTE', 'created_at' => now(), 'updated_at' => now()]);
            $c->update(['estado' => 'PREPARADA', 'preparada_en' => now()]); return $audiencia->count();
        });
    }
    public function destinatarios(CampanaMarketing $c)
    {
        // La revocación del consentimiento se respeta incluso después de preparar la campaña.
        return DB::table('destinatarios_campana as d')->join('clientes as cl', 'cl.id_cliente', '=', 'd.id_cliente')
            ->join('perfiles_clientes_crm as p', fn ($j) => $j->on('p.id_cliente', '=', 'cl.id_cliente')->on('p.id_tienda', '=', 'cl.id_tienda'))
            ->where('d.campana_id', $c->id)->where('cl.id_tienda', $c->id_tienda)->where('cl.activo', 'SI')->where('p.consentimiento', true)
            ->orderBy('d.nombre')->select('d.*', 'cl.correo as correo_actual', 'cl.telefono as telefono_actual');
    }
    public function telefono(?string $numero): ?string
    {
        $n = preg_replace('/\D/', '', $numero ?? '');
        if (strlen($n) === 11 && str_starts_with($n, '0')) $n = '58'.substr($n, 1);
        return preg_match('/^[1-9][0-9]{9,14}$/', $n) ? $n : null;
    }
}
