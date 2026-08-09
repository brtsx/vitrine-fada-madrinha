<?php

namespace App\Enums;

/**
 * Perfis de acesso ao painel administrativo (PRD §5.2).
 */
enum UserRole: string
{
    case Admin = 'admin';
    case Operator = 'operator';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::Operator => 'Operador',
        };
    }
}
