<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClientesCreateRequest extends FormRequest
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
            'nombre_cliente' => 'required|string|max:250',
            'correo' => 'nullable|email|max:250',
            'dni' => 'required|string|max:250',
            'telefono' => 'nullable|string|max:250',
            'direccion' => 'required|string|max:250',
            'fecha_nacimiento' => 'nullable|date_format:Y-m-d',
            'pais' => 'nullable|string|max:250',
            'ciudad' => 'nullable|string|max:250',
            'tipo' => 'required|string|max:250',
            'id_documento' => 'required|integer|in:2,11,13',
 
        
         
           
        ];
    }



    public function messages(): array
    {
        return[

            'nombre_cliente.required'=> 'El nombre del cliente es obligatorio',
            'dni.required'=> 'El documento es obligatorio',
            'correo.email' => 'Introduce un correo electrónico válido.',
            'direccion.required' => 'La dirección fiscal es obligatoria.',
            'fecha_nacimiento.date_format' => 'Introduce una fecha de nacimiento o de registro válida.',
            'tipo.required'=> 'El tipo es obligatorio',
            'id_documento.required'=> 'El Id Fiscal es obligatorio',
            'id_documento.integer' => 'Selecciona un tipo de documento válido.',
            'id_documento.in' => 'Selecciona RIF, cédula o pasaporte.',


          
           
            
        ];
    }
}
