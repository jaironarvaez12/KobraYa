<?php

namespace App\Services\Fiscal\Conectores;

use App\Contracts\ConectorFiscal;
use App\Models\DocumentoFiscal;
use App\Models\IntegracionFiscal;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class ConectorGenericoJson implements ConectorFiscal
{
    public function probar(IntegracionFiscal $integracion): array
    {
        $config = $this->configuracion($integracion);
        $respuesta = $this->cliente($integracion)
            ->get($integracion->url_base.$config['health_path']);

        return [
            'ok' => $respuesta->successful(),
            'mensaje' => $respuesta->successful()
                ? 'El proveedor respondió correctamente.'
                : 'El proveedor respondió con HTTP '.$respuesta->status().'.',
            'datos' => ['http_status' => $respuesta->status()],
        ];
    }

    public function emitir(IntegracionFiscal $integracion, array $documento, string $claveIdempotencia): array
    {
        $config = $this->configuracion($integracion);
        $respuesta = $this->cliente($integracion)
            ->withHeader('Idempotency-Key', $claveIdempotencia)
            ->post($integracion->url_base.$config['issue_path'], $documento);
        $datos = $respuesta->json();
        $datos = is_array($datos) ? $datos : ['respuesta_texto' => mb_substr($respuesta->body(), 0, 4000)];

        if (! $respuesta->successful()) {
            return [
                'ok' => false,
                'estado' => DocumentoFiscal::RECHAZADA,
                'mensaje' => 'La imprenta rechazó la solicitud con HTTP '.$respuesta->status().'.',
                'datos' => $datos + ['http_status' => $respuesta->status()],
            ];
        }

        $numero = data_get($datos, $config['response_number_path']);

        return [
            'ok' => true,
            'estado' => $numero ? DocumentoFiscal::EMITIDA : DocumentoFiscal::PENDIENTE_CONFIRMACION,
            'mensaje' => $numero
                ? 'Documento aceptado por el proveedor fiscal.'
                : 'Solicitud aceptada; el proveedor aún no devolvió el número fiscal.',
            'datos' => $datos + ['http_status' => $respuesta->status()],
        ];
    }

    private function cliente(IntegracionFiscal $integracion): PendingRequest
    {
        $config = $this->configuracion($integracion);
        $credenciales = $integracion->credenciales ?? [];
        $cliente = Http::acceptJson()->asJson()->timeout((int) $config['timeout'])->retry(1, 250);

        return match ($integracion->tipo_autenticacion) {
            'BEARER' => $cliente->withToken((string) ($credenciales['token'] ?? '')),
            'BASIC' => $cliente->withBasicAuth((string) ($credenciales['usuario'] ?? ''), (string) ($credenciales['password'] ?? '')),
            'API_KEY' => $cliente->withHeader((string) ($config['api_key_header'] ?? 'X-API-Key'), (string) ($credenciales['api_key'] ?? '')),
            default => $cliente,
        };
    }

    private function configuracion(IntegracionFiscal $integracion): array
    {
        return array_merge(config('facturacion_fiscal.defaults', []), $integracion->configuracion ?? []);
    }
}
