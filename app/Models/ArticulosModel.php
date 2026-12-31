<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class ArticulosModel extends Model
{
    use HasFactory;
    protected $table = 'articulos';
    protected $primaryKey = 'id_articulo';

    protected $fillable = [
        'id_articulo',
        'id_tienda',
    	'nombre_articulo',
    	'descripcion_articulo',
    	'precio',
        'precio_compra',
        'tipo_articulo',
        'id_categoria',
        'id_unidad',
        'imagen_articulo',
        'estatus',
        'activo',
        'creado_por',
        'fecha_creacion',
          'codigo_barra',
          'referencia',
     
          'tipo_iva',
          'material',
          'web', 
          'color',
          'tamaño', 
          'tarifa_publico',
          'tarifa_distribuidor',
          'tarifa_cliente',
          'domox_id_producto'

    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcion para formateo de la fecha

    protected static function booted(): void
    {
        static::updating(function (self $p) {
            if ($p->isDirty('tipo_articulo') && $p->tipo_articulo !== 'PRODUCTO'
                && DB::table('componentes_productos')->where('id_tienda', $p->id_tienda)->where('id_componente', $p->getKey())->exists()) {
                throw \Illuminate\Validation\ValidationException::withMessages(['tipo_articulo' => 'Este producto es componente de un kit. Retíralo de las composiciones antes de cambiar su tipo.']);
            }
        });
    }


    public static function consultaCatalogo(int $tiendaId): \Illuminate\Database\Query\Builder
    {
        $kit = app(\App\Services\ProductosCompuestos::class)->sqlDisponible((int) $tiendaId);
        $kitFisico = app(\App\Services\ProductosCompuestos::class)->sqlDisponible((int) $tiendaId, null, false);
        $existencias = DB::table('stock_almacenes')
            ->join('almacenes', 'almacenes.id_almacen', '=', 'stock_almacenes.id_almacen')
            ->where('almacenes.id_tienda', $tiendaId)
            ->selectRaw('stock_almacenes.id_articulo, SUM(stock_actual) as stock_total')
            ->groupBy('stock_almacenes.id_articulo');
        $reservas = DB::table('reservas_inventario')
            ->selectRaw('id_articulo, SUM(cantidad) as stock_reservado')
            ->where('id_tienda', $tiendaId)
            ->where('estado', 'ACTIVA')
            ->where('vence_en', '>', now())
            ->groupBy('id_articulo');

        return DB::table('articulos as a')
                ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
                ->leftJoinSub($existencias, 'st', fn ($join) => $join->on('st.id_articulo', '=', 'a.id_articulo'))
                ->leftJoinSub($reservas, 'rv', fn ($join) => $join->on('rv.id_articulo', '=', 'a.id_articulo'))
                ->select(
                    'a.nombre_articulo',
                    'a.descripcion_articulo',
                    'a.tipo_articulo',
                    'a.precio',
                    'a.precio_compra',
                    'a.id_articulo',
                    'a.referencia',
                    'a.codigo_barra',
                    'u.nombre_unidad',
                    'a.imagen_articulo',
                    'a.estatus',
                    'a.activo',
                    'a.id_categoria',
                    'a.tarifa_distribuidor',
                    DB::raw("CASE WHEN a.tipo_articulo = 'COMPUESTO' THEN $kitFisico ELSE COALESCE(st.stock_total, 0) END as stock_total"),
                    DB::raw('COALESCE(rv.stock_reservado, 0) as stock_reservado'),
                    DB::raw("CASE WHEN a.tipo_articulo = 'COMPUESTO' THEN $kit ELSE COALESCE(st.stock_total, 0) - COALESCE(rv.stock_reservado, 0) END as stock_disponible"),
                    )
                ->where('a.id_tienda', '=', $tiendaId);
    }
    public static function Articulo($IdArticulo)
    {
        return DB::table('articulos as a')
        
                ->select(
                    'a.nombre_articulo',
                    'a.tipo_articulo',
                    'a.descripcion_articulo',
                    'a.precio',
                    'a.precio_compra',
                    'a.id_articulo',
                    'a.id_categoria',
                    'a.id_unidad',
                    'a.imagen_articulo',
                    'a.estatus',
                    'a.activo',
                    'a.codigo_barra',
                    'a.referencia',
                    'a.tipo_iva',
                    'a.material',
                    'a.web', 
                    'a.color',
                    'a.tamaño',
                    'a.tarifa_publico',
                    'a.tarifa_distribuidor',
                    'a.tarifa_cliente', 
                    )
                ->where('a.id_articulo', '=', $IdArticulo)
                ->where('a.id_tienda', '=', (int) session('tienda_actual'))
                ->first();
    }

    public static function ArticulosAlmacen($IdAlmacen)
    {
        $kit = app(\App\Services\ProductosCompuestos::class)->sqlDisponible((int) session('tienda_actual'), (int) $IdAlmacen);
        $reservas = DB::table('reservas_inventario')
            ->where('id_tienda', (int) session('tienda_actual'))->where('id_almacen', $IdAlmacen)
            ->where('estado', 'ACTIVA')->where('vence_en', '>', now())
            ->selectRaw('id_articulo, SUM(cantidad) as reservado')->groupBy('id_articulo');

        return DB::table('articulos as a')
        ->leftJoin('stock_almacenes as st', fn ($join) => $join->on('st.id_articulo', '=', 'a.id_articulo')->where('st.id_almacen', $IdAlmacen))
        ->leftJoin('almacenes as al', 'al.id_almacen', '=', 'st.id_almacen')
        ->leftJoinSub($reservas, 'r', fn ($join) => $join->on('r.id_articulo', '=', 'a.id_articulo'))
                ->select(
                    'a.nombre_articulo',
                    'a.descripcion_articulo',
                    'a.precio',
                    'a.precio_compra',
                    'a.id_articulo',
                    'a.referencia',
                    'a.codigo_barra',
                    'a.id_categoria',
                    'a.id_unidad',
                    'a.imagen_articulo',
                    'a.estatus',
                    'a.activo',
                    'st.stock_actual',
                    'a.tipo_articulo'
                    )
                ->selectRaw("COALESCE(r.reservado, 0) as stock_reservado, CASE WHEN a.tipo_articulo = 'COMPUESTO' THEN $kit ELSE st.stock_actual - COALESCE(r.reservado, 0) END as stock_disponible")
                ->where(function ($query) use ($IdAlmacen) {
                    $query->whereIn('a.tipo_articulo', ['SERVICIO', 'COMPUESTO'])
                        ->orWhere(fn ($query) => $query->where('st.id_almacen', $IdAlmacen)->where('al.id_tienda', (int) session('tienda_actual')));
                })
                ->where('a.id_tienda', '=', (int) session('tienda_actual'))
                //->where('st.stock_actual', '>', 0)
                ->get();
    }




     



    public static function BuscarArticulos($articulo, $IdTienda, $IdAlmacen)
    {
        $kit = app(\App\Services\ProductosCompuestos::class)->sqlDisponible((int) $IdTienda, (int) $IdAlmacen);
        return DB::table('articulos as a')
            ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
            ->leftJoin('stock_almacenes as st', function ($q) use ($IdAlmacen) {
                $q->on('st.id_articulo', '=', 'a.id_articulo')
                ->where('st.id_almacen', '=', $IdAlmacen)
                ->where('st.stock_actual', '>', 0);
            })
            ->where(fn ($q) => $q->whereIn('a.tipo_articulo', ['SERVICIO','COMPUESTO'])->orWhere('st.stock_actual', '>', 0))
            ->where('a.estatus', 'ACTIVO')
            ->where('a.id_tienda', $IdTienda)
            ->where(function ($q) use ($articulo) {
                $q->where('a.nombre_articulo', 'like', "%{$articulo}%")
                ->orWhereRaw('CAST(a.id_articulo AS CHAR) LIKE ?', ["%{$articulo}%"]);
            })
            ->orderBy('a.nombre_articulo', 'asc')
            ->select([
                'a.id_articulo as id',
                'a.nombre_articulo as nombre',
                'a.tipo_articulo',
                'a.descripcion_articulo',
                'a.precio',
                'a.precio_compra',
                'a.id_categoria',
                'a.id_unidad',
                'a.imagen_articulo',
                'a.estatus',
                'a.activo',
                'u.nombre_unidad as unidad',
                DB::raw("CASE WHEN a.tipo_articulo = 'COMPUESTO' THEN $kit ELSE st.stock_actual END as stock_actual"),
            ])
            ->get();
    }
    public static function BuscarArticulosCompras($articulo, $IdTienda)
    {
        return DB::table('articulos as a')->where('a.tipo_articulo', '!=', 'COMPUESTO')
            ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
           
            ->where('a.estatus', 'ACTIVO')
            ->where('a.id_tienda', $IdTienda)
            ->where(function ($q) use ($articulo) {
                $q->where('a.nombre_articulo', 'like', "%{$articulo}%")
                ->orWhereRaw('CAST(a.id_articulo AS CHAR) LIKE ?', ["%{$articulo}%"]);
            })
            ->orderBy('a.nombre_articulo', 'asc')
            ->select([
                'a.id_articulo as id',
                'a.nombre_articulo as nombre',
                'a.descripcion_articulo',
                'a.precio',
                'a.precio_compra',
                'a.id_categoria',
                'a.id_unidad',
                'a.imagen_articulo',
                'a.estatus',
                'a.activo',
                'u.nombre_unidad as unidad',

            ])
            ->get();
    }

   public static function ArticulosImportar($articulo)
    {
        $stock = DB::table('stock_almacenes')
            ->selectRaw('id_articulo, SUM(stock_actual) as stock')
            ->groupBy('id_articulo');

        return DB::table('articulos as a')
            ->join('categorias as c', 'c.id_categoria', '=', 'a.id_categoria')
            ->join('unidades as u', 'u.id_unidad', '=', 'a.id_unidad')
            ->leftJoinSub($stock, 'st', function ($join) {
                $join->on('st.id_articulo', '=', 'a.id_articulo');
            })
            ->select(
                'a.nombre_articulo',
                'a.descripcion_articulo',
                'a.precio',
                'a.precio_compra',
                'a.id_articulo',
                    'a.referencia',
                    'a.codigo_barra',
                'a.id_categoria',
                'a.id_unidad',
                'a.imagen_articulo',
                'a.estatus',
                'a.activo',
                'a.codigo_barra',
                'a.referencia',
                'a.tipo_iva',
                'a.material',
                'a.web', 
                'a.color',
                'a.tamaño',
                'a.tarifa_publico',
                'a.tarifa_distribuidor',
                'a.tarifa_cliente',
                'a.domox_id_producto',

                DB::raw('COALESCE(st.stock, 0) as stock')
            )
            ->where('a.estatus', 'ACTIVO')
            ->where('a.web', 'SI')
            ->where('a.id_articulo',$articulo)
          
            ->orderBy('a.nombre_articulo', 'asc')
            ->get();
    }
}
