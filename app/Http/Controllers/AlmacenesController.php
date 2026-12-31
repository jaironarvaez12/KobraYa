<?php

namespace App\Http\Controllers;

use App\Models\AlmacenesModel;
use App\Models\TiendasModel;
use App\Services\ImagenOrganizacion;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AlmacenesController extends Controller
{
    public function index(Request $request): View
    {
        $tienda = $this->sucursalActual($request);
        $almacenes = $this->almacenes($tienda)->orderBy('nombre_almacen')->get();

        return view('Almacenes.Almacen', compact('almacenes', 'tienda'));
    }

    public function create(Request $request): View
    {
        return view('Almacenes.AlmacenCreate', ['tienda' => $this->sucursalActual($request)]);
    }

    public function store(Request $request, ImagenOrganizacion $imagenes): RedirectResponse
    {
        $tienda = $this->sucursalActual($request);
        $datos = $this->datos($request, $tienda);
        $imagen = $imagenes->guardar($request->file('imagen'));

        DB::transaction(function () use ($request, $tienda, $datos, $imagen) {
            AlmacenesModel::create([
                ...$datos, ...$imagen,
                'id_almacen' => (int) AlmacenesModel::query()->lockForUpdate()->max('id_almacen') + 1,
                'id_tienda' => $tienda->getKey(),
                'fecha_creacion' => now(),
                'creado_por' => $request->user()->id,
            ]);
        }, 3);

        return redirect()->route('almacenes.index')->withSuccess('Almacén creado en '.$tienda->nombre.'.');
    }

    public function show(Request $request, string $almacene): RedirectResponse
    {
        $this->almacenes($this->sucursalActual($request))->findOrFail($almacene);
        return redirect()->route('almacenes.edit', $almacene);
    }

    public function edit(Request $request, string $almacene): View
    {
        $tienda = $this->sucursalActual($request);
        $almacen = $this->almacenes($tienda)->findOrFail($almacene);

        return view('Almacenes.AlmacenEdit', compact('almacen', 'tienda'));
    }

    public function update(Request $request, string $almacene, ImagenOrganizacion $imagenes): RedirectResponse
    {
        $tienda = $this->sucursalActual($request);
        $modelo = $this->almacenes($tienda)->findOrFail($almacene);
        $modelo->update([
            ...$this->datos($request, $tienda),
            ...$imagenes->guardar($request->file('imagen')),
        ]);

        return redirect()->route('almacenes.index')->withSuccess('Almacén actualizado.');
    }

    private function sucursalActual(Request $request): TiendasModel
    {
        return TiendasModel::asignadasA($request->user())->with('empresa')->findOrFail($request->session()->get('tienda_actual'));
    }

    private function almacenes(TiendasModel $tienda): Builder
    {
        return AlmacenesModel::where('id_tienda', $tienda->getKey());
    }

    private function datos(Request $request, TiendasModel $tienda): array
    {
        $datos = $request->validate([
            'id_tienda' => ['nullable', 'integer'],
            'name' => ['required', 'string', 'max:250'],
            'direccion' => ['nullable', 'string', 'max:250'],
            'direccion_2' => ['nullable', 'string', 'max:250'],
            'cp' => ['nullable', 'string', 'max:50'],
            'poblacion' => ['nullable', 'string', 'max:250'],
            'provincia' => ['nullable', 'string', 'max:250'],
            'telefono' => ['nullable', 'string', 'max:250'],
            'telefono_2' => ['nullable', 'string', 'max:250'],
            'email' => ['nullable', 'email', 'max:250'],
            'imagen' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ]);
        abort_if(isset($datos['id_tienda']) && (int) $datos['id_tienda'] !== $tienda->getKey(), 409, 'La sucursal activa cambió. Vuelve a abrir el formulario.');

        return [
            'nombre_almacen' => $datos['name'],
            'direccion' => $datos['direccion'] ?? $tienda->direccion,
            'direccion_2' => $datos['direccion_2'] ?? null,
            'codigo_postal' => $datos['cp'] ?? $tienda->codigo_postal,
            'poblacion' => $datos['poblacion'] ?? $tienda->poblacion,
            'provincia' => $datos['provincia'] ?? $tienda->provincia,
            'telefono' => $datos['telefono'] ?? $tienda->telefono,
            'telefono_2' => $datos['telefono_2'] ?? null,
            'correo' => $datos['email'] ?? null,
        ];
    }
}
