<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Laravel\Facades\Image;

class ImagenOrganizacion
{
    public function guardar(?UploadedFile $archivo): array
    {
        if (! $archivo) {
            return [];
        }

        try {
            $imagen = Image::read($archivo->getPathname())->scaleDown(600, 600)->toJpeg(85);
            $directorio = 'images/organizacion';
            File::ensureDirectoryExists(public_path($directorio));
            $ruta = $directorio.'/'.Str::uuid().'.jpg';
            if (File::put(public_path($ruta), (string) $imagen) === false) {
                throw new \RuntimeException('No se pudo guardar la imagen.');
            }
        } catch (\Exception $error) {
            report($error);
            throw ValidationException::withMessages(['imagen' => 'No se pudo guardar la imagen. Intenta con otro archivo.']);
        }

        return ['imagen' => $ruta];
    }
}
