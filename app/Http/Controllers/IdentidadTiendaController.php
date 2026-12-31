<?php

namespace App\Http\Controllers;

use App\Models\TiendasModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class IdentidadTiendaController extends Controller
{
    public function edit(Request $request): View
    {
        $tienda = $this->tiendaActual($request)->load('empresa');
        return view('tienda-identidad.edit', compact('tienda'));
    }

    public function update(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:250'],
            'color_acento' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'telefono' => ['required', 'string', 'max:250'],
            'correo' => ['nullable', 'email', 'max:250'],
            'direccion' => ['required', 'string', 'max:250'],
            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=2400,max_height=2400'],
            'logo_oscuro' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=2400,max_height=2400'],
            'favicon' => ['nullable', 'image', 'mimes:png', 'max:512', 'dimensions:min_width=32,min_height=32,max_width=512,max_height=512'],
        ], ['color_acento.regex' => 'Usa un color hexadecimal válido, por ejemplo #0066FF.']);

        $tienda = $this->tiendaActual($request);
        DB::transaction(function () use ($request, $datos, $tienda) {
            $archivos = [];
            foreach (['logo' => 'imagen', 'logo_oscuro' => 'imagen_oscura', 'favicon' => 'favicon'] as $campo => $columna) {
                if ($request->hasFile($campo)) {
                    $anterior = $tienda->{$columna};
                    $archivos[$columna] = $request->file($campo)->store("tenant-branding/{$tienda->id_tienda}", 'local');
                    $this->eliminarArchivoPrivado($anterior);
                }
            }

            $tienda->fill(array_merge([
                'nombre' => trim($datos['nombre']),
                'color_acento' => strtoupper($datos['color_acento'] ?: '#0066FF'),
                'telefono' => trim($datos['telefono']),
                'correo' => $datos['correo'] ?: null,
                'direccion' => trim($datos['direccion']),
            ], $archivos))->save();

        });

        return back()->withSuccess('La identidad de la tienda fue actualizada.');
    }

    public function restaurar(Request $request, string $tipo): RedirectResponse
    {
        abort_unless(in_array($tipo, ['logo', 'logo_oscuro', 'favicon'], true), 404);
        $columna = ['logo' => 'imagen', 'logo_oscuro' => 'imagen_oscura', 'favicon' => 'favicon'][$tipo];
        $tienda = $this->tiendaActual($request);
        $this->eliminarArchivoPrivado($tienda->{$columna});
        $tienda->forceFill([$columna => null])->save();
        return back()->withSuccess('Se restauró la imagen predeterminada.');
    }

    public function archivo(Request $request, string $tipo): StreamedResponse
    {
        abort_unless(in_array($tipo, ['logo', 'logo-oscuro', 'favicon'], true), 404);
        $columna = ['logo' => 'imagen', 'logo-oscuro' => 'imagen_oscura', 'favicon' => 'favicon'][$tipo];
        $tienda = $this->tiendaActual($request);
        $ruta = $tienda->{$columna};
        abort_unless($ruta && str_starts_with($ruta, 'tenant-branding/') && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->response($ruta, null, [
            'Cache-Control' => 'private, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function tiendaActual(Request $request): TiendasModel
    {
        return TiendasModel::query()
            ->where('id_tienda', (int) $request->session()->get('tienda_actual'))
            ->where('id_empresa', (int) $request->session()->get('empresa_actual'))
            ->firstOrFail();
    }

    private function eliminarArchivoPrivado(?string $ruta): void
    {
        if ($ruta && str_starts_with($ruta, 'tenant-branding/')) {
            Storage::disk('local')->delete($ruta);
        }
    }
}
