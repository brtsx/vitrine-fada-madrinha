<?php

namespace App\Http\Requests;

use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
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
        return static::rulesFor($this->route('user')?->id);
    }

    /**
     * Regras centralizadas para edição de usuário (PRD §5.8).
     *
     * A senha não é editada aqui — ver `ResetPasswordRequest`, um fluxo
     * separado e explícito, já que a redefinição de senha não exige os
     * demais campos do cadastro.
     *
     * @return array<string, mixed>
     */
    public static function rulesFor(?int $ignoreUserId = null): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($ignoreUserId),
            ],
            'role' => ['required', Rule::enum(UserRole::class)],
        ];
    }
}
