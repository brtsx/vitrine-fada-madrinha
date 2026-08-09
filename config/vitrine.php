<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Domínios da aplicação (PRD §3.3)
    |--------------------------------------------------------------------------
    |
    | A Vitrine On-line é servida em dois subdomínios distintos a partir da
    | mesma aplicação Laravel:
    |
    |   - painel_domain: painel administrativo (Administrador e Operador)
    |   - vitrine_domain: vitrine pública (cliente)
    |
    | Em desenvolvimento local, os valores padrão usam o TLD reservado
    | ".localhost" (RFC 6761), que resolve para 127.0.0.1 sem configuração
    | adicional de DNS ou /etc/hosts.
    |
    */

    'painel_domain' => env('APP_PANEL_DOMAIN', 'painel.localhost'),

    'vitrine_domain' => env('APP_VITRINE_DOMAIN', 'vitrine.localhost'),

    /*
    |--------------------------------------------------------------------------
    | Nome do estabelecimento (fallback)
    |--------------------------------------------------------------------------
    |
    | Usado apenas como valor padrão do seeder de configurações da vitrine
    | (App\Models\VitrineSetting). O valor real é editável pelo Administrador
    | pelo painel (PRD §5.7).
    |
    */

    'establishment_name' => env('APP_ESTABLISHMENT_NAME', 'Fada Madrinha'),

];
