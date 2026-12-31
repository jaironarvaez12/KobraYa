<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UnidadesUpdateRequest extends FormRequest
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
            'nombre_unidad' => 'required|',
            'abreviatura_unidad' => 'required|',

        ];
    }


     public function messages(): array
    {
        return[

            'nombre_unidad.required'=> 'El nombre de la unidad es obligatorio',
            'abreviatura_unidad.required'=> 'La Abreviatura es obligatorio',
  
        ];
    }
}
