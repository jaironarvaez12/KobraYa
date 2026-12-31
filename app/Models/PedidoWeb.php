<?php

namespace App\Models;

use App\Models\Concerns\ConTasaBcv;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PedidoWeb extends Model
{
    use ConTasaBcv;

    protected $table = 'pedidos_web';

    protected $fillable = [
        'igtf_base', 'igtf_porcentaje', 'igtf_monto',
        'id_empresa', 'id_tienda', 'id_almacen', 'codigo', 'token_publico', 'estado',
        'cliente_nombre', 'cliente_documento', 'cliente_telefono', 'cliente_correo',
        'direccion_entrega', 'ubicacion_google_maps', 'tipo_entrega', 'id_zona_entrega',
        'zona_entrega_nombre', 'costo_delivery', 'id_metodo_pago', 'metodo_pago_nombre',
        'metodo_pago_datos', 'comprobante_path', 'comprobante_nombre_original', 'comprobante_mime',
        'notas', 'moneda', 'subtotal', 'total',
        'reserva_vence_en', 'confirmado_en', 'cancelado_en', 'gestionado_por',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2', 'costo_delivery' => 'decimal:2', 'total' => 'decimal:2',
            'reserva_vence_en' => 'datetime', 'confirmado_en' => 'datetime',
            'cancelado_en' => 'datetime',
        ];
    }

    public function tienda(): BelongsTo { return $this->belongsTo(TiendasModel::class, 'id_tienda', 'id_tienda'); }
    public function almacen(): BelongsTo { return $this->belongsTo(AlmacenesModel::class, 'id_almacen', 'id_almacen'); }
    public function metodoPago(): BelongsTo { return $this->belongsTo(Metodos_PagosModel::class, 'id_metodo_pago', 'id_metodo'); }
    public function zonaEntrega(): BelongsTo { return $this->belongsTo(ZonaEntrega::class, 'id_zona_entrega'); }
    public function detalles(): HasMany { return $this->hasMany(PedidoWebDetalle::class, 'pedido_web_id'); }
    public function reservas(): HasMany { return $this->hasMany(ReservaInventario::class, 'pedido_web_id'); }
}
