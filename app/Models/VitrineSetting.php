<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Configuração da vitrine (PRD §5.7). Tabela singleton: sempre existe
 * exatamente um registro, criado pelo seeder na implantação inicial.
 */
#[Fillable(['establishment_name', 'logo_path', 'cover_photo_path', 'welcome_message'])]
class VitrineSetting extends Model
{
    use HasFactory;

    /**
     * Retorna o registro único de configuração, criando-o com valores
     * padrão caso ainda não exista (proteção extra além do seeder de
     * implantação — evita erro 404/500 em qualquer ambiente onde o
     * seeder não tenha sido executado, ex.: testes automatizados).
     */
    public static function current(): self
    {
        return static::query()->firstOrCreate([], [
            'establishment_name' => config('vitrine.establishment_name'),
        ]);
    }
}
