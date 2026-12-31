<?php

namespace App\Http\Controllers;

use App\Models\ConfiguracionOperativa;
use App\Models\EmpresasModel;
use App\Models\TiendasModel;
use App\Services\CrearEmpresaInicial;
use App\Services\ImagenOrganizacion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmpresasController extends Controller
{
    public function index(Request $request): View
    {
        $sucursales = TiendasModel::asignadasA($request->user())
            ->whereIn('id_empresa', EmpresasModel::administradasPor($request->user())->select('id_empresa'))
            ->with(['empresa', 'almacenes', 'suscripcion'])->orderBy('nombre')->get();

        return view('Empresas.Empresa', ['empresas' => $sucursales->groupBy('id_empresa')]);
    }

    public function create(): View
    {
        return view('Empresas.EmpresaCreate');
    }

    public function store(Request $request, CrearEmpresaInicial $creador, ImagenOrganizacion $imagenes): RedirectResponse
    {
        $datos = $request->validate($this->reglas() + [
            'nombre_tienda' => ['nullable', 'string', 'max:250'],
            'modo_compras' => ['required', Rule::in(array_keys(ConfiguracionOperativa::MODOS_COMPRA))],
            'tipo_negocio' => ['required', Rule::in(array_keys(ConfiguracionOperativa::TIPOS_NEGOCIO))],
        ]);
        $creador->ejecutar($request->user(), [
            'nombre_empresa' => $datos['name'],
            'razon_social' => $datos['razon_social'],
            'rif' => $datos['nif'],
            'nombre_tienda' => $datos['nombre_tienda'] ?? 'Sede principal',
            'direccion' => $datos['direccion'],
            'direccion_2' => $datos['direccion_2'] ?? null,
            'codigo_postal' => $datos['cp'] ?? '0000',
            'ciudad' => $datos['poblacion'],
            'estado' => $datos['provincia'],
            'correo' => $datos['email'] ?? null,
            'telefono' => $datos['telefono'],
            'pagina_web' => $datos['pagina_web'] ?? null,
            'modo_compras' => $datos['modo_compras'],
            'tipo_negocio' => $datos['tipo_negocio'],
            ...$imagenes->guardar($request->file('imagen')),
        ], iniciarPrueba: false);

        return redirect()->route('empresas.index')->withSuccess('Empresa y sede principal creadas. La sede está pendiente de activación.');
    }

    public function show(Request $request, string $empresa): RedirectResponse
    {
        $this->empresaAutorizada($request, $empresa);
        return redirect()->to(route('empresas.index').'#empresa-'.$empresa);
    }

    public function edit(Request $request, string $empresa): View
    {
        return view('Empresas.EmpresaEdit', ['empresa' => $this->empresaAutorizada($request, $empresa)]);
    }

    public function update(Request $request, string $empresa, ImagenOrganizacion $imagenes): RedirectResponse
    {
        $modelo = $this->empresaAutorizada($request, $empresa);
        $datos = $request->validate($this->reglas());
        $modelo->update([
            'nombre' => $datos['name'],
            'razon_social' => $datos['razon_social'],
            'nif' => strtoupper($datos['nif']),
            'direccion' => $datos['direccion'],
            'direccion_2' => $datos['direccion_2'] ?? null,
            'codigo_postal' => $datos['cp'] ?? '0000',
            'poblacion' => $datos['poblacion'],
            'provincia' => $datos['provincia'],
            'telefono' => $datos['telefono'],
            'correo' => $datos['email'] ?? null,
            'pagina_web' => $datos['pagina_web'] ?? null,
            ...$imagenes->guardar($request->file('imagen')),
        ]);

        return redirect()->to(route('empresas.index').'#empresa-'.$empresa)->withSuccess('Datos de la empresa guardados.');
    }

    private function empresaAutorizada(Request $request, string $id): EmpresasModel
    {
        abort_unless(TiendasModel::asignadasA($request->user())->where('id_empresa', $id)->exists(), 404);
        return EmpresasModel::administradasPor($request->user())->findOrFail($id);
    }

    private function reglas(): array
    {
        return [
            'name' => ['required', 'string', 'max:250'],
            'razon_social' => ['required', 'string', 'max:250'],
            'nif' => ['required', 'string', 'max:100'],
            'direccion' => ['required', 'string', 'max:250'],
            'direccion_2' => ['nullable', 'string', 'max:250'],
            'poblacion' => ['required', 'string', 'max:250'],
            'provincia' => ['required', 'string', 'max:250'],
            'cp' => ['nullable', 'string', 'max:50'],
            'telefono' => ['required', 'string', 'max:250'],
            'email' => ['nullable', 'email', 'max:250'],
            'pagina_web' => ['nullable', 'url:http,https', 'max:250'],
            'imagen' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
        ];
    }
}
