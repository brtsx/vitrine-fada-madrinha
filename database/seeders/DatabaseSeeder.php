<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            CategorySeeder::class,
            VitrineSettingSeeder::class,
        ]);

        // Usuário Operador de conveniência apenas em ambiente local, para
        // permitir testar o fluxo de autenticação/redirecionamento sem
        // depender da tela de gestão de usuários (implementada na Fase 5).
        if (app()->environment('local') && ! User::where('email', 'operador@fadamadrinha.com.br')->exists()) {
            User::factory()->operator()->create([
                'name' => 'Operador de Teste',
                'email' => 'operador@fadamadrinha.com.br',
                'password' => 'password',
            ]);
        }
    }
}
