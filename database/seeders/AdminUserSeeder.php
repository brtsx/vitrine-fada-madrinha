<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Cria o Administrador principal na implantação (PRD §5.8): "o primeiro
 * usuário (Administrador principal) seja criado durante a implantação do
 * sistema, e só ele possa criar os demais usuários depois."
 *
 * As credenciais podem ser customizadas via variáveis de ambiente antes de
 * rodar `php artisan db:seed` em homologação/produção. Em ambiente local,
 * usa valores padrão para agilizar o desenvolvimento.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL', 'admin@fadamadrinha.com.br');

        if (User::withTrashed()->where('email', $email)->exists()) {
            return;
        }

        User::create([
            'name' => env('ADMIN_NAME', 'Administrador'),
            'email' => $email,
            'password' => env('ADMIN_PASSWORD', 'password'),
            'role' => UserRole::Admin,
            'is_active' => true,
        ]);

        $this->command?->warn(
            "Administrador principal criado: {$email}. Altere a senha padrão antes de ir para produção."
        );
    }
}
