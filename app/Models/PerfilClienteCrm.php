<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PerfilClienteCrm extends Model
{
    protected $table = 'perfiles_clientes_crm';
    protected $guarded = ['id'];
    public const ESTADOS = ['NUEVO' => 'Nuevo', 'CONTACTADO' => 'Contactado', 'INTERESADO' => 'Interesado', 'CLIENTE' => 'Cliente', 'INACTIVO' => 'Inactivo'];
    protected function casts(): array { return ['consentimiento' => 'boolean', 'consentimiento_en' => 'datetime', 'proximo_contacto' => 'datetime']; }
}
