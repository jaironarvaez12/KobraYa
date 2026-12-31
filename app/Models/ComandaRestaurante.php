<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComandaRestaurante extends Model
{
    protected $table = 'comandas_restaurante';
    protected $fillable = ['id_tienda', 'cuenta_id', 'clave_envio', 'mesa', 'zona', 'tipo', 'estado',
        'version', 'lineas', 'nota_mesa', 'creado_por', 'actualizado_por'];
    protected function casts(): array { return ['lineas' => 'array', 'version' => 'integer']; }
    public function creador() { return $this->belongsTo(User::class, 'creado_por'); }
    public function cuenta() { return $this->belongsTo(VentaEnEspera::class, 'cuenta_id'); }
    public function codigo(): string { return 'CMD-'.str_pad((string) $this->id, 6, '0', STR_PAD_LEFT); }
}
