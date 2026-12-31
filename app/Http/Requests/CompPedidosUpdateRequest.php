<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CompPedidosUpdateRequest extends FormRequest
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
            'pagar' => [
                'required',
                'numeric',
                'gt:0', // mayor que 0
                'lte:total', // menor o igual que cantidad_pago
            ],
            'cantidad_pago' => [
                'required',
                'numeric',
                'gte:0',
            ],
        ];
    }
}
