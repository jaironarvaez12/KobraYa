<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TiendasCreateRequest extends FormRequest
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
            'name' => 'required',
            'id_empresa' => 'required|not_in:0',
            'direccion' => 'required',
            'direccion_2' => 'required',
            'cp' => 'required',
            'poblacion' => 'required',
            'provincia' => 'required',
            'email' => 'required',
          
            'telefono' => 'required',
            'telefono_2' => 'required',
           
        ];
    }




    public function messages(): array
    {
        return[

            'name.required'=> 'El nombre es obligatorio',
            'id_empresa.required'=> 'La Empresa es obligatoria',
            'direccion.required'=> 'La direccion es obligatorio',
            'direccion_2.required'=> 'La direccion 2 es obligatorio',
            'cp.required'=> 'El codigo postal es obligatorio',
            'poblacion.required'=> 'La poblacion es obligatorio',
            'provincia.required'=> 'La provincia es obligatoria',
            'email.required'=> 'El correo es obligatorio',
            'telefono.required'=> 'El numero de telefono  es obligatorio',
            'telefono_2.required'=> 'El numero de telefono 2  es obligatorio',
         

            'id_empresa.not_in'    => 'Seleccione una empresa válida',
           
            
        ];
    }
}
