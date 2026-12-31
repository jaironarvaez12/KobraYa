<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ArticulosCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
         return [
            'nombre_articulo' => 'required|string|max:250',
            'descripcion_articulo' => 'required|string|max:1000',
            'id_categoria' => $this->input('id_categoria') === 'nueva' ? 'required|in:nueva' : 'required|integer|min:0',
            'id_unidad' => $this->input('id_unidad') === 'nueva' ? 'required|in:nueva' : 'required|integer|min:0',
            'categoria_nueva' => 'required_if:id_categoria,nueva|nullable|string|max:250',
            'unidad_nueva' => 'required_if:id_unidad,nueva|nullable|string|max:250',
            'unidad_abreviatura' => 'nullable|string|max:30',
            'id_iva' => 'required|integer|min:1',
            'componentes' => 'sometimes|array|max:100',
            'componentes.*.id_articulo' => 'required|integer|min:1',
            'componentes.*.cantidad' => 'required|numeric|min:0.0001|max:1000000',
            'datos_articulos' => 'nullable|json',
            'precio' => 'required|numeric|min:0.000001',
            'precio_iva' => 'sometimes|required|in:INCLUIDO,EXCLUIDO',
            'moneda_precio' => 'sometimes|required|string|size:3',
            'precio_mayor' => 'nullable|numeric|min:0',
            'precio_compra' => 'required|numeric|min:0',
            'tipo_articulo' => 'sometimes|required|in:PRODUCTO,SERVICIO,COMPUESTO',
            'imagen' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        ];
    }


     public function messages(): array
    {
        return[

            'nombre_articulo.required'=> 'El nombre del articulo es obligatorio',
            'descripcion_articulo.required'=> 'La descripcion del articulo es obligatorio',
            'id_categoria.required'=> 'La categoria es obligatorio',
            'precio.required'=> 'El precio de venta es obligatorio',
            'precio_compra.required'=> 'El precio de compra es obligatorio',
            'precio_mayor.numeric'=> 'El precio al mayor debe ser un número válido',
            'id_unidad.required'=> 'la unidad es obligatorio',


            'categoria_nueva.required_if' => 'Escribe el nombre de la nueva categoría.',
            'unidad_nueva.required_if' => 'Escribe el nombre de la nueva unidad.',
            'id_iva.required' => 'Selecciona el impuesto aplicable.',
            'precio.min'=> 'El precio al detal debe ser mayor que cero',
           
            
        ];
    }
}
