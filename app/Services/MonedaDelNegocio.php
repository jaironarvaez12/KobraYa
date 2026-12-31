<?php
namespace App\Services;

use App\Models\Moneda;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MonedaDelNegocio
{
    private const CAMPOS = ['precio','precio_compra','tarifa_publico','tarifa_distribuidor','tarifa_cliente'];
    public function __construct(private readonly TasaBcv $bcv) {}

    /** Convierte el catálogo una sola vez. No toca documentos, saldos ni reservas. */
    public function establecer(int $tiendaId, string $destino, ?int $actor = null): ?int
    {
        return DB::transaction(function() use($tiendaId,$destino,$actor) {
            $tienda = DB::table('tiendas')->where('id_tienda',$tiendaId)->lockForUpdate()->first();
            abort_unless($tienda,404);
            $monedas = Moneda::where('id_tienda',$tiendaId)->orderBy('id_moneda')->lockForUpdate()->get();
            $elegida = $monedas->first(fn($m) => $m->abreviatura_moneda === $destino && $m->activo === 'SI');
            if (!$elegida) $this->error('Selecciona una moneda activa de esta sucursal.');
            $anterior = $tienda->moneda_catalogo ?: ($monedas->firstWhere('es_principal',true)?->abreviatura_moneda ?: 'VES');
            $productos = DB::table('articulos')->where('id_tienda',$tiendaId)->orderBy('id_articulo')->lockForUpdate()->get(['id_articulo', ...self::CAMPOS]);
            $cambioId = null;
            if ($anterior !== $destino && $productos->isNotEmpty()) {
                if (!in_array($anterior,['USD','VES'],true) || !in_array($destino,['USD','VES'],true)) $this->error('La conversión automática del catálogo admite bolívares y dólares con tasa BCV.');
                $tasa = $this->bcv->vigente();
                if (!$tasa || (float)$tasa->bs_por_usd <= 0) $this->error('Actualiza la tasa BCV antes de cambiar la moneda. Se conservaron la moneda y los precios actuales.');
                $factor = $anterior === 'USD' ? (float)$tasa->bs_por_usd : 1/(float)$tasa->bs_por_usd;
                $cambioId = DB::table('cambios_moneda_catalogo')->insertGetId([
                    'id_empresa'=>$tienda->id_empresa,'id_tienda'=>$tiendaId,'moneda_anterior'=>$anterior,'moneda_nueva'=>$destino,
                    'factor'=>$factor,'bcv_bs_por_usd'=>$tasa->bs_por_usd,'bcv_fecha_valor'=>$tasa->fecha_valor,
                    'realizado_por'=>$actor,'productos'=>$productos->count(),'created_at'=>now(),'updated_at'=>now(),
                ]);
                foreach($productos as $producto) {
                    $antes=[]; $despues=[];
                    foreach(self::CAMPOS as $campo) {
                        $antes[$campo]=$producto->{$campo};
                        $despues[$campo]=$producto->{$campo} === null ? null : round((float)$producto->{$campo}*$factor,6);
                        if ($despues[$campo] !== null && (!is_finite($despues[$campo]) || ((float)$producto->{$campo} > 0 && $despues[$campo] <= 0))) $this->error('El precio del artículo #'.$producto->id_articulo.' es demasiado pequeño para la conversión. Revisa su precio antes de cambiar la moneda.');
                    }
                    DB::table('cambios_moneda_catalogo_precios')->insert(['cambio_id'=>$cambioId,'id_articulo'=>$producto->id_articulo,'precios_anteriores'=>json_encode($antes,JSON_THROW_ON_ERROR),'precios_nuevos'=>json_encode($despues,JSON_THROW_ON_ERROR)]);
                    DB::table('articulos')->where('id_tienda',$tiendaId)->where('id_articulo',$producto->id_articulo)->update($despues+['updated_at'=>now()]);
                }
            }
            DB::table('tiendas')->where('id_tienda',$tiendaId)->update(['moneda_catalogo'=>$destino,'updated_at'=>now()]);
            Moneda::where('id_tienda',$tiendaId)->update(['es_principal'=>false]);
            Moneda::where('id_tienda',$tiendaId)->whereKey($elegida->getKey())->update(['es_principal'=>true,'tasa_cambio'=>1]);
            if (in_array($destino,['USD','VES'],true)) {
                Moneda::where('id_tienda',$tiendaId)->where('es_principal',false)->whereIn('abreviatura_moneda',['USD','VES'])->update(['tasa_cambio'=>null]);
                $this->bcv->actualizarMonedas($tiendaId);
            }
            return $cambioId;
        },3);
    }
    private function error(string $mensaje): never { throw ValidationException::withMessages(['moneda'=>$mensaje]); }
}
