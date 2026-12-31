<?php

namespace App\Http\Controllers;

use App\Models\AlmacenesModel;
use App\Models\DominioTienda;
use App\Models\Moneda;
use App\Models\TiendaWebConfiguracion;
use App\Models\TiendasModel;
use App\Models\ZonaEntrega;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ConfiguracionTiendaWebController extends Controller
{
    public function edit(Request $request): View
    {
        $tienda = $this->tienda($request);
        $configuracion = TiendaWebConfiguracion::firstOrCreate(['id_tienda' => $tienda->id_tienda], [
            'id_almacen' => AlmacenesModel::where('id_tienda', $tienda->id_tienda)->value('id_almacen'),
            'activa' => true, 'moneda' => 'USD', 'metodos_entrega' => 'RETIRO,DELIVERY', 'reserva_minutos' => 120,
        ]);
        $almacenes = AlmacenesModel::where('id_tienda', $tienda->id_tienda)->orderBy('nombre_almacen')->get();
        $monedas = Moneda::where('id_tienda', $tienda->id_tienda)->where('activo', 'SI')->get();
        $dominios = $tienda->dominios()->orderByDesc('es_principal')->get();
        $zonasEntrega = ZonaEntrega::where('id_tienda', $tienda->id_tienda)->orderBy('orden')->orderBy('precio')->orderBy('nombre')->get();
        return view('tienda-web.configuracion', compact('tienda', 'configuracion', 'almacenes', 'monedas', 'dominios', 'zonasEntrega'));
    }

    public function update(Request $request): RedirectResponse
    {
        $tienda = $this->tienda($request);
        $datos = $request->validate([
            'slug' => ['required', 'alpha_dash', 'min:3', 'max:120', Rule::unique('tiendas', 'slug')->ignore($tienda->id_tienda, 'id_tienda')],
            'id_almacen' => ['required', 'integer', Rule::exists('almacenes', 'id_almacen')->where('id_tienda', $tienda->id_tienda)],
            'tema' => ['required', Rule::in(['MODERNO', 'BOUTIQUE', 'DEPORTIVO'])],
            'color_secundario' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_fondo' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_texto' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'portada' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:min_width=700,min_height=500,max_width=5000,max_height=5000'],
            'eliminar_portada' => ['nullable', 'boolean'],
            'titulo' => ['nullable', 'string', 'max:160'],
            'descripcion' => ['nullable', 'string', 'max:600'],
            'mensaje_superior' => ['nullable', 'string', 'max:160'],
            'cta_texto' => ['nullable', 'string', 'max:60'],
            'whatsapp' => ['nullable', 'string', 'max:30'],
            'instagram' => ['nullable', 'string', 'max:160'],
            'moneda' => ['required', 'string', 'max:10'],
            'metodos_entrega' => ['required', 'array', 'min:1'],
            'metodos_entrega.*' => ['in:RETIRO,DELIVERY'],
            'instrucciones_pago' => ['nullable', 'string', 'max:1000'],
            'reserva_minutos' => ['required', 'integer', 'min:15', 'max:1440'],
            'contenido' => ['nullable', 'array'],
            'contenido.*' => ['nullable', 'string', 'max:600'],
        ]);

        $configuracion = TiendaWebConfiguracion::firstOrNew(['id_tienda' => $tienda->id_tienda]);
        $portadaAnterior = $configuracion->portada_imagen;
        $portadaNueva = null;
        if ($request->hasFile('portada')) {
            $portadaNueva = $request->file('portada')->store("tenant-storefront/{$tienda->id_tienda}", 'local');
        }

        $contenido = collect($datos['contenido'] ?? [])
            ->map(fn ($valor) => is_string($valor) ? trim($valor) : $valor)
            ->filter(fn ($valor) => $valor !== null && $valor !== '')
            ->all();

        try {
            DB::transaction(function () use ($request, $tienda, $datos, $configuracion, $contenido, $portadaNueva) {
                $tienda->update(['slug' => Str::slug($datos['slug'])]);
                $configuracion->fill([
                    'id_almacen' => $datos['id_almacen'],
                    'activa' => $request->boolean('activa'),
                    'tema' => $datos['tema'],
                    'color_secundario' => $datos['color_secundario'] ?? null,
                    'color_fondo' => $datos['color_fondo'] ?? null,
                    'color_texto' => $datos['color_texto'] ?? null,
                    'portada_imagen' => $portadaNueva ?: ($request->boolean('eliminar_portada') ? null : $configuracion->portada_imagen),
                    'titulo' => $datos['titulo'] ?? null, 'descripcion' => $datos['descripcion'] ?? null,
                    'mensaje_superior' => $datos['mensaje_superior'] ?? null,
                    'cta_texto' => $datos['cta_texto'] ?? null, 'contenido' => $contenido,
                    'whatsapp' => $datos['whatsapp'] ?? null, 'instagram' => $datos['instagram'] ?? null,
                    'moneda' => strtoupper($datos['moneda']),
                    'metodos_entrega' => implode(',', array_unique($datos['metodos_entrega'])),
                    'instrucciones_pago' => $datos['instrucciones_pago'] ?? null,
                    'reserva_minutos' => $datos['reserva_minutos'],
                ]);
                $configuracion->id_tienda = $tienda->id_tienda;
                $configuracion->save();
            });
        } catch (\Throwable $e) {
            if ($portadaNueva) {
                Storage::disk('local')->delete($portadaNueva);
            }
            throw $e;
        }

        if (($portadaNueva || $request->boolean('eliminar_portada')) && $portadaAnterior && str_starts_with($portadaAnterior, 'tenant-storefront/')) {
            Storage::disk('local')->delete($portadaAnterior);
        }
        return back()->withSuccess('La tienda en línea fue actualizada.');
    }

    public function dominio(Request $request): RedirectResponse
    {
        $tienda = $this->tienda($request);
        $datos = $request->validate(['dominio' => ['required', 'string', 'max:253', 'unique:dominios_tienda,dominio']]);
        $host = strtolower(trim(preg_replace('#^https?://#i', '', $datos['dominio']), " /\t\n\r\0\x0B"));
        abort_if(str_contains($host, '/') || ! filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME), 422, 'El dominio no es válido.');
        DominioTienda::create([
            'id_tienda' => $tienda->id_tienda, 'dominio' => $host, 'tipo' => 'PROPIO',
            'estado' => 'PENDIENTE', 'es_principal' => ! $tienda->dominios()->exists(),
            'codigo_verificacion' => (string) Str::uuid(),
        ]);
        return back()->withSuccess('Dominio agregado. Configura el DNS y solicita su verificación al administrador de la plataforma.');
    }

    public function eliminarDominio(Request $request, DominioTienda $dominio): RedirectResponse
    {
        $tienda = $this->tienda($request);
        abort_unless($dominio->id_tienda === $tienda->id_tienda, 404);
        $dominio->delete();
        return back()->withSuccess('El dominio fue retirado de la tienda.');
    }

    private function tienda(Request $request): TiendasModel
    {
        return TiendasModel::where('id_tienda', (int) $request->session()->get('tienda_actual'))
            ->where('id_empresa', (int) $request->session()->get('empresa_actual'))->firstOrFail();
    }
}
