<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IntegracionCashea extends Model
{
    protected $table = 'integraciones_cashea';
    protected $fillable = ['id_empresa', 'id_tienda', 'ambiente', 'afiliacion_confirmada', 'comercio_id',
        'sucursal_id', 'punto_venta_id', 'api_key', 'cuenta_liquidacion_id', 'creado_por', 'actualizado_por'];
    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['api_key' => 'encrypted', 'afiliacion_confirmada' => 'boolean'];
    }

    public function preparacion(): array
    {
        return [
            'Afiliación confirmada por el comercio' => (bool) $this->afiliacion_confirmada,
            'Identificador del comercio' => filled($this->comercio_id),
            'Sucursal y punto de venta' => filled($this->sucursal_id) && filled($this->punto_venta_id),
            'Credencial guardada para este ambiente' => filled($this->api_key),
            'Cuenta de liquidación activa de esta sucursal' => CuentaBancaria::where('id_tienda', $this->id_tienda)
                ->where('id_empresa', $this->id_empresa)->where('activa', true)->whereKey($this->cuenta_liquidacion_id)->exists(),
        ];
    }
}
