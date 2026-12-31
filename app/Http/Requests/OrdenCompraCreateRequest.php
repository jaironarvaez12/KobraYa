<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrdenCompraCreateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $idTienda = (int) $this->session()->get('tienda_actual');

        return [
            'id_proveedor' => [
                'required',
                Rule::exists('proveedores', 'id_proveedor')->where('id_tienda', $idTienda),
            ],
            'id_almacen' => [
                'required',
                Rule::exists('almacenes', 'id_almacen')->where('id_tienda', $idTienda),
            ],
            'tipo_compra' => ['required', Rule::in(['DIRECTA'])],
            'moneda' => ['required', 'string', 'size:3'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'envio' => ['nullable', 'numeric', 'min:0'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
            'detalles' => ['required', 'array', 'min:1'],
            'detalles.*.id_articulo' => [
                'required',
                'distinct',
                Rule::exists('articulos', 'id_articulo')->where('id_tienda', $idTienda),
            ],
            'detalles.*.cantidad' => ['required', 'numeric', 'gt:0'],
            'detalles.*.precio_unitario' => ['required', 'numeric', 'min:0'],
            'detalles.*.porcentaje_impuesto' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'tipo_compra.in' => 'Para emitir una orden, inicia una solicitud de compra.',
            'id_proveedor.required' => 'Seleccione un proveedor.',
            'id_proveedor.exists' => 'El proveedor no pertenece a la tienda actual.',
            'id_almacen.required' => 'Seleccione el almacén de destino.',
            'id_almacen.exists' => 'El almacén no pertenece a la tienda actual.',
            'detalles.required' => 'Agregue al menos un artículo.',
            'detalles.*.id_articulo.distinct' => 'No repita el mismo artículo en la orden.',
            'detalles.*.id_articulo.exists' => 'Uno de los artículos no pertenece a la tienda actual.',
            'detalles.*.cantidad.gt' => 'La cantidad debe ser mayor que cero.',
        ];
    }
}
