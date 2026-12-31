<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Facturas_Detalles_PagosModel extends Model
{
    use HasFactory;
    protected $table = 'facturas_detalles_pagos';
    protected $primaryKey = 'id_factura_detalles_pagos';
    public $incrementing = false;

    protected $fillable = [
        'igtf_base', 'igtf_porcentaje', 'igtf_monto',
            'id_factura_detalles_pagos',
            'id_factura',
            'id_metodo',
            'cantidad',
            'fecha_creacion',
            'creado_por',
      
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcion para formateo de la fecha

    protected static function booted(): void
    {
        static::creating(function (self $pago) {
            $factura = FacturasModel::findOrFail($pago->id_factura);
            app(\App\Services\GestionBancos::class)->prepararPago($pago, (int) $factura->id_tienda);
        });
        static::created(function (self $pago) {
            $factura = FacturasModel::findOrFail($pago->id_factura);
            if (!in_array((string) $factura->origen, ['', '0', '00'], true)) return;
            app(\App\Services\GestionBancos::class)->porCuenta((int) $factura->id_tienda, $pago->cuenta_bancaria_id,
                (float) $pago->cantidad, $factura->moneda_operacion ?: '', $factura->bcv_bs_por_usd,
                'FACTURA_PAGO', (int) $pago->getKey(), (int) $pago->creado_por, $factura->tipo === 'COMP' ? 'SALIDA' : 'ENTRADA');
        });
    }



    public static function Pagos($IdFactura)
    {
        return DB::table('facturas_detalles_pagos as fp')
        
                // ->join('articulos as a', 'a.id_articulo', '=', 'pvd.id_articulo')
                // ->join('punto_venta as pv', 'pv.id_venta', '=', 'pvd.id_venta')
               ->join('metodos_pagos as m', 'm.id_metodo', '=', 'fp.id_metodo')
               ->join('facturas as f', 'f.id_factura', '=', 'fp.id_factura')
                ->select(
                    'fp.id_factura_detalles_pagos',
                    'fp.id_factura',
                    'fp.id_metodo',
                    'm.nombre_metodo',
                    'fp.cantidad',
                    'fp.fecha_creacion',
                  
                    )
                ->where('fp.id_factura', '=', $IdFactura)
                ->where('f.id_tienda', (int) session('tienda_actual'))
                ->get();
    }



     public static function PagosFacturasVentas($IdFactura)
    {
        return DB::table('facturas_detalles_pagos as fdp')
        
                // ->join('articulos as a', 'a.id_articulo', '=', 'pvd.id_articulo')
                // ->join('punto_venta as pv', 'pv.id_venta', '=', 'pvd.id_venta')
               ->join('metodos_pagos as m', 'm.id_metodo', '=', 'fdp.id_metodo')
               ->join('facturas as f', 'f.id_factura', '=', 'fdp.id_factura')
                ->select(
                    'fdp.id_factura_detalles_pagos',
                    'fdp.id_factura',
                    'fdp.id_metodo',
                    'm.nombre_metodo',
                    'fdp.cantidad',
                    'fdp.fecha_creacion',
                  
                    )
                ->where('fdp.id_factura', $IdFactura)
                ->where('f.id_tienda', (int) session('tienda_actual'))
                ->get();
    }
}
