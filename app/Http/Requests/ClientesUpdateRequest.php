<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ClientesUpdateRequest extends FormRequest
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
            'fecha_nacimiento' => 'nullable|date_format:Y-m-d',
            'pais' => 'nullable|string|max:250',
            'ciudad' => 'nullable|string|max:250',
            'id_documento' => 'nullable|integer|between:1,19',
        ];
    }

    public function messages(): array
    {
        return[

            'correo.email' => 'Introduce un correo electrónico válido.',
            'direccion.required' => 'La dirección fiscal es obligatoria.',
            'fecha_nacimiento.date_format' => 'Introduce una fecha de nacimiento o de registro válida.',
            'id_documento.integer' => 'Selecciona un tipo de documento válido.',
            'id_documento.between' => 'Selecciona un tipo de documento válido.',

        ];
    }
}
