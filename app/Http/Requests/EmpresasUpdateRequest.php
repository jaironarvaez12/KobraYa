<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EmpresasUpdateRequest extends FormRequest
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
            'razon_social' => 'required',
            'direccion' => 'required',
            'direccion_2' => 'required',
            'cp' => 'required',
            'poblacion' => 'required',
            'provincia' => 'required',
            'email' => 'required',
            'nif' => 'required',
            'pagina_web' => 'required',
            'telefono' => 'required',
           
        ];
    }


    public function messages(): array
    {
        return[

            'name.required'=> 'El nombre es obligatorio',
            'razon_social.required'=> 'La razon social es obligatoria',
            'direccion.required'=> 'La direccion es obligatorio',
            'direccion_2.required'=> 'La direccion 2 es obligatorio',
            'cp.required'=> 'El codigo postal es obligatorio',
            'poblacion.required'=> 'La poblacion es obligatorio',
            'provincia.required'=> 'La provincia es obligatoria',
            'email.required'=> 'El correo es obligatorio',
            'nif.required'=> 'El nif es obligatorio',
            'pagina_web.required'=> 'La pagina web es obligatorio',
            'telefono.required'=> 'El numero de telefono  es obligatorio',
         


           
            
        ];
    }
}
