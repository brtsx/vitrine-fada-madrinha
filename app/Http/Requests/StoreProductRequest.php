<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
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
     * Regras centralizadas para criação de produto (PRD §5.5, §6, §9.4).
     *
     * Reaproveitadas diretamente pelos componentes Livewire, que nunca
     * devem declarar regras de validação inline. Todo produto é criado
     * ativo, portanto a foto é sempre obrigatória na criação.
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'gt:0'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:51200'],
        ];
    }
}
