<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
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
        $product = $this->route('product');

        return static::rulesFor(photoRequired: ! $product?->photo_path);
    }

    /**
     * Regras centralizadas para edição de produto (PRD §5.5, §6, §9.4).
     *
     * Reaproveitadas diretamente pelos componentes Livewire, que nunca
     * devem declarar regras de validação inline. A foto só é obrigatória
     * quando o produto ainda não possui nenhuma foto salva — caso já
     * exista uma, o Administrador pode salvar sem enviar uma nova.
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(bool $photoRequired = false): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'gt:0'],
            'category_id' => [
                'required',
                Rule::exists('categories', 'id')->whereNull('deleted_at'),
            ],
            'photo' => [
                $photoRequired ? 'required' : 'nullable',
                'image', 'mimes:jpg,jpeg,png,webp', 'max:51200',
            ],
        ];
    }
}
