<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GastoOperativo extends Model
{
    protected $table = 'gastos_operativos';
    protected $guarded = ['id'];
    protected function casts(): array { return ['fecha' => 'date', 'fecha_vencimiento' => 'date', 'monto' => 'decimal:2', 'pagado_en' => 'datetime']; }
}
