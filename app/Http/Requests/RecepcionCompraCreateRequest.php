<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RecepcionCompraCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.id_orden_compra_detalle' => [
                'required',
                'distinct',
                'exists:ordenes_compra_detalles,id_orden_compra_detalle',
            ],
            'detalles.*.cantidad' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'detalles.required' => 'La recepción debe incluir los detalles de la orden.',
            'detalles.*.cantidad.numeric' => 'Las cantidades recibidas deben ser numéricas.',
            'detalles.*.cantidad.min' => 'Las cantidades recibidas no pueden ser negativas.',
        ];
    }
}
