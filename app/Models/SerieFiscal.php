<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SerieFiscal extends Model
{
    protected $table = 'series_fiscales';

    protected $fillable = [
        'id_tienda', 'integracion_fiscal_id', 'tipo_documento', 'serie', 'siguiente_numero', 'activa',
    ];

    protected function casts(): array
    {
        return ['activa' => 'boolean', 'siguiente_numero' => 'integer'];
    }

    public function integracion(): BelongsTo
    {
        return $this->belongsTo(IntegracionFiscal::class, 'integracion_fiscal_id');
    }
}
