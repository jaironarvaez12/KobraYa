<?php

namespace App\Http\Controllers;

use App\Models\EmpresasModel;
use App\Models\TiendasModel;
use App\Services\CrearSucursal;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TiendasController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('empresas.index');
    }

    public function create(Request $request): View
    {
        $empresa = $this->empresaAutorizada($request, $request->query('empresa', $request->session()->get('empresa_actual')));
        return view('Tiendas.TiendaCreate', compact('empresa'));
    }

    public function store(Request $request, CrearSucursal $creador): RedirectResponse
    {
        $datos = $request->validate(['id_empresa' => ['required', 'integer']] + $this->reglas());
        $empresa = $this->empresaAutorizada($request, $datos['id_empresa']);
        $creador->ejecutar($empresa, $request->user(), $datos['name'], $this->ubicacion($datos));

        return redirect()->to(route('empresas.index').'#empresa-'.$empresa->getKey())
            ->withSuccess('Sucursal creada con su almacén y caja principal. Plataforma debe activar su licencia.');
    }

    public function edit(Request $request, string $tienda): View
    {
        $tienda = TiendasModel::asignadasA($request->user())
            ->whereIn('id_empresa', EmpresasModel::administradasPor($request->user())->select('id_empresa'))
            ->with('empresa')->findOrFail($tienda);
        return view('Tiendas.TiendaEdit', ['tienda' => $tienda, 'empresa' => $tienda->empresa]);
    }

    public function update(Request $request, string $tienda): RedirectResponse
    {
        $modelo = TiendasModel::asignadasA($request->user())
            ->whereIn('id_empresa', EmpresasModel::administradasPor($request->user())->select('id_empresa'))
            ->findOrFail($tienda);
        $datos = $request->validate($this->reglas());
        $modelo->update(['nombre' => $datos['name'], ...$this->ubicacion($datos)]);

        return redirect()->to(route('empresas.index').'#empresa-'.$modelo->id_empresa)->withSuccess('Sucursal actualizada.');
    }

    public function ObtenerTienda(Request $request, string $id): array
    {
        abort_unless((int) $id === (int) $request->session()->get('empresa_actual'), 404);

        return ['tiendas' => TiendasModel::asignadasA($request->user())
            ->where('id_empresa', $id)->orderBy('nombre')->get(['id_tienda', 'nombre'])];
    }

    private function empresaAutorizada(Request $request, mixed $id): EmpresasModel
    {
        abort_unless(is_numeric($id) && TiendasModel::asignadasA($request->user())->where('id_empresa', $id)->exists(), 404);
        return EmpresasModel::administradasPor($request->user())->findOrFail($id);
    }

    private function reglas(): array
    {
        return [
            'name' => ['required', 'string', 'max:250'],
            'direccion' => ['required', 'string', 'max:250'],
            'direccion_2' => ['nullable', 'string', 'max:250'],
            'poblacion' => ['required', 'string', 'max:250'],
            'provincia' => ['required', 'string', 'max:250'],
            'cp' => ['nullable', 'string', 'max:50'],
            'telefono' => ['required', 'string', 'max:250'],
            'telefono_2' => ['nullable', 'string', 'max:250'],
            'email' => ['nullable', 'email', 'max:250'],
        ];
    }

    private function ubicacion(array $datos): array
    {
        return [
            'direccion' => $datos['direccion'],
            'direccion_2' => $datos['direccion_2'] ?? null,
            'poblacion' => $datos['poblacion'],
            'provincia' => $datos['provincia'],
            'codigo_postal' => $datos['cp'] ?? '0000',
            'telefono' => $datos['telefono'],
            'telefono_2' => $datos['telefono_2'] ?? null,
            'correo' => $datos['email'] ?? null,
        ];
    }
}
