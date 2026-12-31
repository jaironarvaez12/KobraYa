<?php

namespace App\Services\Fiscal;

use Illuminate\Validation\ValidationException;

class ValidadorEndpointFiscal
{
    public function validar(string $url): string
    {
        $url = rtrim(trim($url), '/');
        $partes = parse_url($url);
        $esLocal = app()->environment(['local', 'testing']);

        if (! is_array($partes) || empty($partes['scheme']) || empty($partes['host'])) {
            throw ValidationException::withMessages(['url_base' => 'Ingresa una URL válida del proveedor.']);
        }

        if (! $esLocal && strtolower($partes['scheme']) !== 'https') {
            throw ValidationException::withMessages(['url_base' => 'En producción el proveedor debe utilizar HTTPS.']);
        }

        if (! $esLocal && $this->esHostPrivado((string) $partes['host'])) {
            throw ValidationException::withMessages(['url_base' => 'El endpoint no puede apuntar a una red privada.']);
        }

        return $url;
    }

    private function esHostPrivado(string $host): bool
    {
        if (in_array(strtolower($host), ['localhost', 'localhost.localdomain'], true)) {
            return true;
        }

        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
                return true;
            }
        }

        return false;
    }
}
