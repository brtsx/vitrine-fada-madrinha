<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isAdmin();
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return static::rulesFor();
    }

    /**
     * Regras centralizadas para criação de categoria (PRD §5.6).
     *
     * Reaproveitadas diretamente pelos componentes Livewire, que nunca
     * devem declarar regras de validação inline.
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
        ];
    }
}
