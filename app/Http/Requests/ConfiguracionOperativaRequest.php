<?php

namespace App\Http\Requests;

use App\Models\ConfiguracionOperativa;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfiguracionOperativaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'tipo_negocio' => ['sometimes', 'required', Rule::in(array_keys(ConfiguracionOperativa::TIPOS_NEGOCIO))],
            'modo_compras' => ['required', Rule::in(array_keys(ConfiguracionOperativa::MODOS_COMPRA))],
            'igtf_activo' => ['sometimes', 'boolean'],
            'igtf_porcentaje' => ['sometimes', 'required', 'numeric', 'min:0', 'max:20'],
            'modo_ventas' => ['required', Rule::in(['POS', 'PEDIDO', 'COMPLETA', 'RESTAURANTE'])],
            'usar_aprobaciones' => ['nullable', 'boolean'],
            'recepcion_automatica_compra_directa' => ['nullable', 'boolean'],
            'despacho_automatico_pos' => ['nullable', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('tipo_negocio') === 'RESTAURANTE') {
            $this->merge(['modo_ventas' => 'RESTAURANTE']);
        } elseif ($this->input('tipo_negocio') === 'COMERCIO'
            && ($this->missing('modo_ventas') || $this->input('modo_ventas') === 'RESTAURANTE')) {
            $this->merge(['modo_ventas' => 'POS']);
        }
    }
}
