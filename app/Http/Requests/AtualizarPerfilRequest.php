<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AtualizarPerfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'min:2', 'max:255'],
            'telefone' => ['required', 'string', 'regex:/^\+?\d{10,15}$/'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['name' => preg_replace('/\s+/u', ' ', trim((string) $this->input('name')))]);

        // Mesmo tratamento do cadastro: aceita máscara, guarda só os dígitos (e o + do DDI)
        if (is_string($telefone = $this->input('telefone'))) {
            $this->merge(['telefone' => preg_replace('/[\s().\-]/', '', $telefone)]);
        }
    }

    public function attributes(): array
    {
        return ['telefone' => __('Telefone (WhatsApp)')];
    }

    public function messages(): array
    {
        return ['telefone.regex' => __('Informe um telefone válido, com DDD.')];
    }
}
