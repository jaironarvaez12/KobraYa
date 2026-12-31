<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionOperativa extends Model
{
    public const TIPOS_NEGOCIO = [
        'COMERCIO' => ['Local comercial', 'Tiendas, comercios y servicios. Ventas por mostrador o por pedido.'],
        'RESTAURANTE' => ['Restaurante', 'Atención por mesas, indicaciones por producto y comandas para cocina.'],
    ];

    public function esRestaurante(): bool
    {
        return $this->modo_ventas === 'RESTAURANTE';
    }

    public function tipoNegocio(): string
    {
        return $this->esRestaurante() ? 'RESTAURANTE' : 'COMERCIO';
    }

    public const MODOS_COMPRA = [
        'DIRECTA' => ['Compra directa', 'Registra una compra de mercancía que ya recibiste.'],
        'COMPLETA' => ['Solicitud y orden', 'Crea la solicitud, compara cotizaciones, genera la orden y registra la recepción.'],
    ];

    protected $attributes = [
        'igtf_activo' => false,
        'igtf_porcentaje' => 3,
        'modo_compras' => 'DIRECTA',
        'modo_ventas' => 'POS',
        'recepcion_automatica_compra_directa' => true,
    ];

    public static function paraEmpresa(int $empresaId): self
    {
        return self::firstOrNew(['id_empresa' => $empresaId]);
    }

    protected $table = 'configuraciones_operativas';

    protected $primaryKey = 'id_configuracion_operativa';

    protected $fillable = [
        'id_empresa',
        'modo_compras',
        'modo_ventas',
        'usar_aprobaciones',
        'recepcion_automatica_compra_directa',
        'despacho_automatico_pos',
        'igtf_activo', 'igtf_porcentaje',
    ];

    protected function casts(): array
    {
        return [
            'usar_aprobaciones' => 'boolean',
            'igtf_activo' => 'boolean',
            'recepcion_automatica_compra_directa' => 'boolean',
            'despacho_automatico_pos' => 'boolean',
        ];
    }
}
