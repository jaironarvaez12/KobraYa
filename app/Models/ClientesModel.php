<?php

namespace App\Models;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ClientesModel extends Model
{
    use HasFactory;

    protected $table = 'clientes';
    protected $primaryKey = 'id_cliente';
    // El identificador se asigna en la aplicación; la columna no es AUTO_INCREMENT.
    public $incrementing = false;
    
    protected $fillable = 
    [
        'id_cliente',    
        'id_tienda',    
        'nombre_cliente',
        'correo',
        'direccion',
        'telefono',
        'pais',
        'ciudad',
        'creado_por' ,
        'fecha_creacion',
        'activo',
        'fecha_nacimiento',
        'dni',
        'id_documento',
        'tipo',
        'idioma',
        'id_agente',
        'id_tarifa',
        'id_grupo',
        'id_serie',
        'id_metodo',
        'dias',
        'riesgo_actual',
        'riesgo_maximo',
        'regimen',
        'excepcion', 
        'retencion', 
        'telefono2',
        'direccion2'



    ];
      protected $dateFormat = 'Y-m-d H:i:s'; // Formato correcto para MySQL DATETIME



      public static function Tarifas($idCliente)
    {
        return DB::table('clientes as c')
        
                ->join('tarifas as t', 't.id_tarifa', '=', 'c.id_tarifa')
       
                ->select(
                    't.id_tarifa',
                    't.nombre_tarifa',
                    't.margen',
                    't.redondeo',
                    't.ajustar',
                    't.menos', 
                  
                    )
                ->where('c.id_cliente', '=', $idCliente)
                ->where('c.id_tienda', (int) session('tienda_actual'))
                ->where('t.id_tienda', (int) session('tienda_actual'))
                ->get();
    }




    public static function HistorialClientes($IdCliente, $tipo , $total, $fecha,)
    {
        // VENTAS (punto_venta)
        $ventas = DB::table('punto_venta as p')
            ->where('p.id_tienda', (int) session('tienda_actual'))
            ->select(
                'p.id_cliente',
                'p.id_venta       as id_movimiento',
                'p.total          as total',
                'p.estatus        as estatus',
                'p.codigo_venta   as codigo',
                'p.fecha_creacion as fecha',
                DB::raw("'VENTA' as tipo")
            );

        // PRESUPUESTOS
        $presupuestos = DB::table('presupuestos as pr')
            ->where('pr.id_tienda', (int) session('tienda_actual'))
            ->select(
                'pr.id_cliente',
                'pr.id_presupuesto      as id_movimiento',
                'pr.total               as total',
                'pr.estatus             as estatus',
                'pr.codigo_presupuesto  as codigo',
                'pr.fecha               as fecha',
                DB::raw("'PRESUPUESTO' as tipo")
            );

        // FACTURAS
        $facturas = DB::table('facturas as f')
            ->where('f.id_tienda', (int) session('tienda_actual'))
            ->select(
                'f.id_cliente',
                'f.id_factura      as id_movimiento',
                'f.total           as total',
                DB::raw("'FACTURADO'       as estatus"),
                'f.codigo_factura  as codigo',
                'f.fecha_creacion  as fecha',
                DB::raw("'FACTURA'        as tipo")
            );

        // Unión de todos los movimientos
        $union = $ventas
            ->unionAll($presupuestos)
            ->unionAll($facturas);

        // Armamos el query base a partir del subquery
        $historial = DB::query()
            ->fromSub($union, 'h');

        // == Filtros opcionales, al estilo del segundo ejemplo ==

        // Filtro por cliente
     
         $historial->where('h.id_cliente', '=', $IdCliente);
      

        // Filtro por tipo (VENTA / PRESUPUESTO / FACTURA)
        if ($tipo != 'TODOS') {
            $historial->where('h.tipo', '=', $tipo);
        }

        // Filtro por estatus
        if ($total != NULL) {
            $historial->where('h.total', '=', $total);
        }

        // Rango de fechas
       if ($fecha != NULL) {
            $historial->whereDate('h.fecha', $fecha);
        }

        // Orden final
        $historial->orderBy('h.fecha', 'asc');

        // Ejecución del query
        return $historial->get();
    }

}
