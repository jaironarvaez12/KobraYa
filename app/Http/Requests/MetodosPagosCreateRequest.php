<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MetodosPagosCreateRequest extends FormRequest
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
            'nombre_metodo' => ['required', 'string', 'max:250'],
            'cuenta_bancaria_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('cuentas_bancarias', 'id')->where(fn ($q) => $q->where('id_tienda', session('tienda_actual'))->where('activa', true))],
            'datos_pago' => ['nullable', 'string', 'max:1500'],
            'datos_configurados' => ['nullable', 'array'],
            'datos_configurados.tipo' => ['nullable', 'string', 'in:PAGO_MOVIL,TRANSFERENCIA,ZELLE,TARJETA,EFECTIVO,OTRO'],
            'datos_configurados.banco' => ['nullable', 'string', 'max:120'],
            'datos_configurados.titular' => ['nullable', 'string', 'max:150'],
            'datos_configurados.documento' => ['nullable', 'string', 'max:30'],
            'datos_configurados.telefono' => ['nullable', 'string', 'max:30'],
            'datos_configurados.cuenta' => ['nullable', 'string', 'max:80'],
            'datos_configurados.correo' => ['nullable', 'email', 'max:150'],
            'datos_configurados.instrucciones' => ['nullable', 'string', 'max:1000'],
            'aplica_igtf' => 'sometimes|boolean',
            'requiere_comprobante' => ['nullable', 'boolean'],
            'visible_web' => ['nullable', 'boolean'],
        ];
    }


     public function messages(): array
    {
        return[

            'nombre_metodo.required'=> 'El nombre del metodo de pago es obligatorio',
            'datos_configurados.correo.email' => 'Escribe un correo válido.',
      
  
        ];
    }
}
