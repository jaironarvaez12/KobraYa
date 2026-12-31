<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoFiscal extends Model
{
    public $timestamps = false;

    protected $table = 'eventos_fiscales';

    protected $fillable = [
        'documento_fiscal_id', 'id_tienda', 'tipo', 'estado_anterior', 'estado_nuevo',
        'mensaje', 'metadatos', 'creado_por', 'created_at',
    ];

    protected function casts(): array
    {
        return ['metadatos' => 'array', 'created_at' => 'datetime'];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(DocumentoFiscal::class, 'documento_fiscal_id');
    }
}
