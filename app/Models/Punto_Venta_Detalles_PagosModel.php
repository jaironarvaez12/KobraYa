<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class Punto_Venta_Detalles_PagosModel extends Model
{
     use HasFactory;
    protected $table = 'punto_venta_detalles_pagos';
    protected $primaryKey = 'id_venta_detalles_pagos';
    public $incrementing = false;

    protected $fillable = [
        'igtf_base', 'igtf_porcentaje', 'igtf_monto',
            'id_venta_detalles_pagos',
            'id_venta',
            'id_metodo',
            'cantidad',
            'fecha_creacion',
            'creado_por',
      
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcion para formateo de la fecha

    protected static function booted(): void
    {
        static::creating(function (self $pago) {
            $venta = Punto_VentaModel::findOrFail($pago->id_venta);
            app(\App\Services\GestionBancos::class)->prepararPago($pago, (int) $venta->id_tienda);
        });
        static::created(function (self $pago) {
            $venta = Punto_VentaModel::findOrFail($pago->id_venta);
            app(\App\Services\GestionBancos::class)->porCuenta((int) $venta->id_tienda, $pago->cuenta_bancaria_id,
                (float) $pago->cantidad, $venta->moneda_operacion ?: '', $venta->bcv_bs_por_usd,
                'VENTA_PAGO', (int) $pago->getKey(), (int) $pago->creado_por);
        });
    }



    public static function Pagos($IdVenta)
    {
        return DB::table('punto_venta_detalles_pagos as pp')
        
                // ->join('articulos as a', 'a.id_articulo', '=', 'pvd.id_articulo')
                // ->join('punto_venta as pv', 'pv.id_venta', '=', 'pvd.id_venta')
               ->join('metodos_pagos as m', 'm.id_metodo', '=', 'pp.id_metodo')
               ->join('punto_venta as pv', 'pv.id_venta', '=', 'pp.id_venta')
                ->select(
                    'pp.id_venta_detalles_pagos',
                    'pp.id_venta',
                    'pp.id_metodo',
                    'm.nombre_metodo',
                    'pp.cantidad', 'pp.igtf_base', 'pp.igtf_porcentaje', 'pp.igtf_monto',
                    'pp.fecha_creacion',
                  
                    )
                ->where('pp.id_venta', '=', $IdVenta)
                ->where('pv.id_tienda', (int) session('tienda_actual'))
                ->get();
    }
     public static function PagosFacturasVentas($IdVentas)
    {
        return DB::table('punto_venta_detalles_pagos as pp')
        
                // ->join('articulos as a', 'a.id_articulo', '=', 'pvd.id_articulo')
                // ->join('punto_venta as pv', 'pv.id_venta', '=', 'pvd.id_venta')
               ->join('metodos_pagos as m', 'm.id_metodo', '=', 'pp.id_metodo')
               ->join('punto_venta as pv', 'pv.id_venta', '=', 'pp.id_venta')
                ->select(
                    'pp.id_venta_detalles_pagos',
                    'pp.id_venta',
                    'pp.id_metodo',
                    'm.nombre_metodo',
                    'pp.cantidad', 'pp.igtf_base', 'pp.igtf_porcentaje', 'pp.igtf_monto',
                    'pp.fecha_creacion',
                  
                    )
                ->whereIn('pp.id_venta', $IdVentas)
                ->where('pv.id_tienda', (int) session('tienda_actual'))
                ->get();
    }
}
