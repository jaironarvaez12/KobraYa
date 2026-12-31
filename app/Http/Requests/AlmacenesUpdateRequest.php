<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AlmacenesUpdateRequest extends FormRequest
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
          
          
       
            'direccion_2' => 'required',
            'cp' => 'required',
            'poblacion' => 'required',
            'provincia' => 'required',
            'email' => 'required',
          
         
            'telefono_2' => 'required',
           
        ];
    }



    public function messages(): array
    {
         return[

            'direccion_2.required'=> 'La direccion 2 es obligatorio',
            'cp.required'=> 'El codigo postal es obligatorio',
            'poblacion.required'=> 'La poblacion es obligatorio',
            'provincia.required'=> 'La provincia es obligatoria',
            'email.required'=> 'El correo es obligatorio',
            'telefono_2.required'=> 'El numero de telefono 2  es obligatorio',
            
        ];
    }
}
