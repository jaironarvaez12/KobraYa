<?php

namespace App\Services;

use App\Models\SerieDocumento;
use Illuminate\Support\Facades\DB;

class GeneradorCodigoDocumento
{
    public function siguiente(
        int $idEmpresa,
        int $idTienda,
        string $tipoDocumento,
        string $prefijo
    ): string {
        $ejercicio = (int) now()->format('Y');

        DB::table('series_documentos')->insertOrIgnore([
            'id_empresa' => $idEmpresa,
            'id_tienda' => $idTienda,
            'tipo_documento' => $tipoDocumento,
            'prefijo' => $prefijo,
            'ejercicio' => $ejercicio,
            'ultimo_numero' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $serie = SerieDocumento::query()
            ->where('id_empresa', $idEmpresa)
            ->where('id_tienda', $idTienda)
            ->where('tipo_documento', $tipoDocumento)
            ->where('ejercicio', $ejercicio)
            ->lockForUpdate()
            ->firstOrFail();

        $serie->increment('ultimo_numero');
        $serie->refresh();

        return sprintf('%s-%d-%06d', $serie->prefijo, $ejercicio, $serie->ultimo_numero);
    }
}
