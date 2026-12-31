<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TasaBcv
{
    public const FUENTE = 'https://www.bcv.org.ve/';
    public const ZONA = 'America/Caracas';

    public function vigente(?string $fecha = null): ?object
    {
        return DB::table('tasas_bcv')->where('fecha_valor', '<=', $fecha ?? now(self::ZONA)->toDateString())
            ->orderByDesc('fecha_valor')->first();
    }

    public function sincronizar(): object
    {
        try {
            $certificados = storage_path('app/bcv-ca-bundle.pem');
            $html = Http::withOptions(['verify' => is_file($certificados) ? $certificados : true])
                ->connectTimeout(5)->timeout(12)->withoutRedirecting()
                ->withUserAgent('Roccocode (consulta de tasa oficial)')
                ->get(self::FUENTE)->throw()->body();

            $tasa = $this->leerPublicacion($html);

            DB::table('tasas_bcv')->upsert([
                [...$tasa, 'verificada_en' => now(), 'fuente' => self::FUENTE],
            ], ['fecha_valor'], ['bs_por_usd', 'verificada_en', 'fuente']);

            return DB::table('tasas_bcv')->where('fecha_valor', $tasa['fecha_valor'])->first();
        } finally {
            // Una cotización previamente descargada puede entrar en vigencia aunque el BCV no responda.
            $this->actualizarMonedas();
        }
    }

    private function leerPublicacion(string $html): array
    {
        if ($html === '') {
            throw new RuntimeException('El BCV devolvió una publicación vacía.');
        }

        $documento = new DOMDocument();
        $documento->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($documento);
        $valor = trim($xpath->evaluate('string((//*[@id="dolar"]//strong)[1])'));
        $fechaIso = $xpath->evaluate('string((//span[@content and contains(preceding-sibling::text()[1], "Fecha Valor")])[1]/@content)');

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:T|$)/', $fechaIso, $fecha)
            || ! checkdate((int) $fecha[2], (int) $fecha[3], (int) $fecha[1])
            || ! preg_match('/^(?:\d{1,3}(?:\.\d{3})+|\d+),\d{1,8}$/', $valor)) {
            throw new RuntimeException('La publicación del BCV no contiene una tasa USD y fecha valor válidas.');
        }

        $fechaValor = substr($fechaIso, 0, 10);
        $hoy = CarbonImmutable::now(self::ZONA);
        $numero = str_replace(',', '.', str_replace('.', '', $valor));
        if ($fechaValor < $hoy->subDays(15)->toDateString()
            || $fechaValor > $hoy->addDays(15)->toDateString()
            || (float) $numero <= 0
            || (float) $numero >= 1e12) {
            throw new RuntimeException('La fecha o el valor publicado por el BCV está fuera del rango esperado.');
        }

        return ['fecha_valor' => $fechaValor, 'bs_por_usd' => $numero];
    }

    public function actualizarMonedas(?int $tiendaId = null): void
    {
        $tasa = $this->vigente()?->bs_por_usd;
        if ($tasa === null) {
            return;
        }

        foreach (['VES' => ['USD', $tasa], 'USD' => ['VES', round(1 / (float) $tasa, 8)]] as $principal => [$secundaria, $valor]) {
            DB::table('monedas')->where('abreviatura_moneda', $secundaria)
                ->where('es_principal', false)->when($tiendaId, fn ($query) => $query->where('id_tienda', $tiendaId))
                ->whereIn('id_tienda', DB::query()->fromSub(DB::table('monedas as base')->select('base.id_tienda')->distinct()
                    ->where('base.abreviatura_moneda', $principal)->where('base.es_principal', true)
                    ->where('base.activo', 'SI'), 'bases')->select('id_tienda'))
                ->update(['tasa_cambio' => $valor]);
        }
    }
}
