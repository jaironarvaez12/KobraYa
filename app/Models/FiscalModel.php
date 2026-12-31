<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Factories\HasFactory;
class FiscalModel extends Model
{
    use HasFactory;
  protected $table = 'fiscal';
    protected $primaryKey = 'id_fiscal';

    protected $fillable = [
        'id_tienda',
        'id_fiscal',
    	'nombre',
        'creado_por',
        'fecha_creacion'
    ];

    protected $dateFormat = 'Y-m-d H:i:s'; //funcioon para formateo de la fecha
}
