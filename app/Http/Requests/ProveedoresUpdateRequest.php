<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ProveedoresUpdateRequest extends FormRequest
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
        
            'correo' => 'nullable|email|max:250',
            'telefono' => 'nullable|string|max:250',
            'direccion' => 'required|string|max:250',
            'pais' => 'nullable|string|max:250',
            'ciudad' => 'nullable|string|max:250',
        
         
           
        ];
    }

    public function messages(): array
    {
        return[

           
            'correo.email' => 'Introduce un correo electrónico válido.',
            'direccion.required' => 'La dirección fiscal es obligatoria.',


          
           
            
        ];
    }
}
