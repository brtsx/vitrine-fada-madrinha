<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class TestUsers extends Command
{
    protected $signature = 'app:test-users';

    protected $description = 'Cria um usuário administrador';

    public function handle()
    {
        $email = 'admin@fadamadrinha.com';

        $user = User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrador',
                'password' => Hash::make('Admin@123456'),
                'role' => 'admin',
                'is_active' => 1,
            ]
        );

        $this->info('Usuário criado com sucesso!');
        $this->info('E-mail: ' . $email);
        $this->info('Senha: Admin@123456');

        return Command::SUCCESS;
    }
}
