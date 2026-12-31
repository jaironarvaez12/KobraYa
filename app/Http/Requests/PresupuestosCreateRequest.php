<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PresupuestosCreateRequest extends FormRequest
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
            'fecha_nacimiento' => 'required|date',
            'id_almacen' => 'required|not_in:0',
            'id_cliente' => 'required|not_in:0',
            'id_metodo' => 'required|not_in:0',
            'id_serie' => 'required',
        ];
    }

    public function messages(): array
    {
        return[

            'fecha_nacimiento.required'=> 'La fecha del pedido es obligatorio',
            'id_almacen.required'=> 'El almacen es obligatorio',
            'id_cliente.required'=> 'El Cliente es obligatorio',
            'id_metodo.required'=> 'El metodo de pago es obligatorio',
            'id_serie.required'=> 'El tipo de serie es obligatorio',


               'id_almacen.not_in'     => 'Seleccione un almacén válido',
                'id_cliente.not_in'=> 'El Cliente es obligatorio',
           
            
        ];
    }
}
