<?php

namespace Database\Factories;

use App\Models\VitrineSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VitrineSetting>
 */
class VitrineSettingFactory extends Factory
{
    protected $model = VitrineSetting::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'establishment_name' => 'Fada Madrinha',
            'logo_path' => null,
            'cover_photo_path' => null,
            'welcome_message' => 'Confira o que está fresquinho no balcão hoje!',
        ];
    }
}
