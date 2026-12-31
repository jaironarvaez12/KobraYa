<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UsuariosCreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => strtoupper(trim($this->input('email')))]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
     public function rules(): array
    {
         return [
            'name' => 'required|regex:/^[\pL\s]+$/u',
            'email' => 'required|email|max:255|unique:users,email',
            'contraseña' => 'required|string|min:8',
            'datos_tiendas' => 'nullable|json',
            'id_empresa' => 'required|not_in:0',
            'roles' => 'required|integer'
        ];
    }

public function messages(): array
    {
        return[

            'name.required'=> 'El nombre  es obligatorio',
            'contraseña.required'=> 'la contraseña  es obligatorio',
            'email.required'=> 'El correo es obligatorio',
            'roles.required'=> 'El rol es obligatorio',
           
            
        ];
    }
   
}
