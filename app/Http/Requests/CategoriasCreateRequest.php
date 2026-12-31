<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CategoriasCreateRequest extends FormRequest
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
            'nombre_categoria' => 'required|',
       
        ];
    }


     public function messages(): array
    {
        return[

            'nombre_categoria.required'=> 'El nombre de la categoria es obligatorio',
        
  
        ];
    }
}
