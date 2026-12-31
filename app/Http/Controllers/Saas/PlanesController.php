<?php

namespace App\Http\Controllers\Saas;

use App\Http\Controllers\Controller;
use App\Models\PlanSuscripcion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PlanesController extends Controller
{
    public function index(): View
    {
        $planes = PlanSuscripcion::where('es_legacy', false)->orderBy('nombre')->get();
        return view('saas.planes.index', compact('planes'));
    }

    public function store(Request $request): RedirectResponse
    {
        PlanSuscripcion::create($this->validar($request));
        return back()->withSuccess('Plan creado correctamente.');
    }

    public function update(Request $request, PlanSuscripcion $plan): RedirectResponse
    {
        abort_if($plan->es_legacy, 403);
        $plan->update($this->validar($request));
        return back()->withSuccess('Plan actualizado correctamente.');
    }

    private function validar(Request $request): array
    {
        return $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'precio' => ['required', 'numeric', 'min:0'],
            'moneda' => ['required', 'string', 'max:10'],
            'duracion_dias' => ['required', 'integer', 'min:1', 'max:3660'],
            'descripcion' => ['nullable', 'string', 'max:2000'],
            'activo' => ['sometimes', 'boolean'],
        ]) + ['activo' => $request->boolean('activo')];
    }
}
