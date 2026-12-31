<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class MarcaTienda
{
    public static function urlDocumento(?string $ruta): string
    {
        if ($ruta && str_starts_with($ruta, 'tenant-branding/') && Storage::disk('local')->exists($ruta)) {
            $mime = Storage::disk('local')->mimeType($ruta) ?: 'image/png';
            return 'data:'.$mime.';base64,'.base64_encode(Storage::disk('local')->get($ruta));
        }

        return $ruta ? asset($ruta) : asset('assets/images/kobraya/simbolo.svg');
    }
}
