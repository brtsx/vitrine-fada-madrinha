<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCategoryRequest extends FormRequest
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
     * Regras centralizadas para edição de categoria (PRD §5.6).
     *
     * Idênticas às de criação no MVP — mantidas em classe própria para
     * seguir a convenção do projeto e permitir divergência futura sem
     * impacto no fluxo de criação.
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
