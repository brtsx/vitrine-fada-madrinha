<?php

namespace Database\Seeders;

use App\Models\VitrineSetting;
use Illuminate\Database\Seeder;

/**
 * Configuração inicial da vitrine (PRD §5.7): tabela singleton. Logo e
 * foto de capa são enviadas pelo Administrador via painel a partir da
 * Fase 3, quando os arquivos de identidade visual forem incorporados.
 */
class VitrineSettingSeeder extends Seeder
{
    public function run(): void
    {
        if (VitrineSetting::query()->exists()) {
            return;
        }

        VitrineSetting::create([
            'establishment_name' => config('vitrine.establishment_name'),
            'logo_path' => null,
            'cover_photo_path' => null,
            'welcome_message' => 'Confira o que está fresquinho no balcão hoje!',
        ]);
    }
}
