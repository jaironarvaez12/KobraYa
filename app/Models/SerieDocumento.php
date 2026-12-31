<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SerieDocumento extends Model
{
    protected $table = 'series_documentos';

    protected $primaryKey = 'id_serie_documento';

    protected $fillable = [
        'id_empresa',
        'id_tienda',
        'tipo_documento',
        'prefijo',
        'ejercicio',
        'ultimo_numero',
    ];
}
