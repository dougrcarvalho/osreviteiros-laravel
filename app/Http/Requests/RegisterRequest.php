<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Aceita o telefone com máscara; guarda só os dígitos (e o + do DDI) */
    protected function prepareForValidation(): void
    {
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

    public function rules(): array
    {
        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'string', 'lowercase', 'email:rfc', 'max:255', Rule::unique(User::class)],
            'telefone' => ['required', 'string', 'regex:/^\+?\d{10,15}$/'],
            'password' => ['required', 'confirmed', Password::defaults()],
            'plano'    => ['nullable', 'string', Rule::exists('planos', 'slug'), Rule::notIn([\App\Models\Plano::PLUS])],
        ];
    }
}
