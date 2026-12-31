<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TiendaWebConfiguracion extends Model
{
    protected $table = 'tienda_web_configuraciones';

    protected $fillable = [
        'id_tienda', 'id_almacen', 'activa', 'tema', 'color_secundario', 'color_fondo',
        'color_texto', 'portada_imagen', 'titulo', 'descripcion', 'mensaje_superior', 'cta_texto', 'contenido', 'whatsapp',
        'instagram', 'moneda', 'metodos_entrega', 'instrucciones_pago', 'reserva_minutos',
    ];

    protected function casts(): array
    {
        return ['activa' => 'boolean', 'reserva_minutos' => 'integer', 'contenido' => 'array'];
    }

    public function tienda(): BelongsTo
    {
        return $this->belongsTo(TiendasModel::class, 'id_tienda', 'id_tienda');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(AlmacenesModel::class, 'id_almacen', 'id_almacen');
    }

    public function entregas(): array
    {
        return array_values(array_filter(explode(',', (string) $this->metodos_entrega)));
    }
}
