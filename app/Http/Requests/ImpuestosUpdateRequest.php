<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ImpuestosUpdateRequest extends FormRequest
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
            'nombre_impuesto' => 'required|',
            'porcentaje' => 'required|not_in:0',
   

        ];
    }


     public function messages(): array
    {
        return[

            'nombre_impuesto.required'=> 'El nombre del impuesto es obligatorio',
            'porcentaje.required'=> 'El porcentaje es obligatorio',
            'porcentaje.not_in'=> 'El porcentaje debe ser mayor a 0',
          
        ];
    }
}
