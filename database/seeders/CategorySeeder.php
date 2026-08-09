<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Categorias sugeridas (PRD §4.7, §10). O Administrador pode renomear,
 * reordenar, ocultar ou criar novas categorias pelo painel a partir da
 * Fase 2.
 */
class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $suggested = [
            'Café da manhã',
            'Doces',
            'Salgados',
            'Bolos',
            'Tortas',
            'Bebidas',
        ];

        foreach ($suggested as $position => $name) {
            Category::firstOrCreate(
                ['name' => $name],
                ['position' => $position, 'is_visible' => true]
            );
        }
    }
}
