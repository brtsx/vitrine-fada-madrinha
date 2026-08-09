<?php

namespace App\Http\Requests;

use App\Models\VitrineSetting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateVitrineSettingsRequest extends FormRequest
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
        return static::rulesFor(logoRequired: ! VitrineSetting::current()->logo_path);
    }

    /**
     * Regras centralizadas para edição das configurações da vitrine
     * (PRD §4.2, §5.7).
     *
     * Reaproveitadas diretamente pelo componente Livewire, que nunca
     * deve declarar regras de validação inline. A logo só é obrigatória
     * quando ainda não existe nenhuma salva — a foto de capa é sempre
     * opcional (PRD §4.2).
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(bool $logoRequired = false): array
    {
        return [
            'establishment_name' => ['required', 'string', 'max:60'],
            'welcome_message' => ['nullable', 'string', 'max:150'],
            'logo' => [
                $logoRequired ? 'required' : 'nullable',
                'image', 'mimes:jpg,jpeg,png,webp', 'max:51200',
            ],
            'cover_photo' => ['nullable'],
        ];
    }
}
