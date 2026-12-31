<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class GastoFijo extends Model
{
    protected $table = 'gastos_fijos';
    protected $guarded = ['id'];
    protected function casts(): array { return ['activo' => 'boolean', 'monto' => 'decimal:2']; }
}
