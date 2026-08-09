<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Broadcaster padrão (PRD §3.6, Fase 4)
    |--------------------------------------------------------------------------
    |
    | Pusher em homologação/produção; "log" em desenvolvimento local sem
    | credenciais configuradas (os eventos aparecem no log em vez de serem
    | enviados de fato — evita exigir uma conta Pusher só para desenvolver).
    |
    | Evolução futura prevista no PRD: migrar para Laravel Reverb (self-
    | hosted) sem reescrever a aplicação — basta adicionar a conexão
    | correspondente aqui quando for o caso.
    |
    */

    'default' => env('BROADCAST_CONNECTION', 'log'),

    'connections' => [

        'pusher' => [
            'driver' => 'pusher',
            'key' => env('PUSHER_APP_KEY'),
            'secret' => env('PUSHER_APP_SECRET'),
            'app_id' => env('PUSHER_APP_ID'),
            'options' => [
                'cluster' => env('PUSHER_APP_CLUSTER'),
                'host' => env('PUSHER_HOST') ?: 'api-'.env('PUSHER_APP_CLUSTER', 'mt1').'.pusher.com',
                'port' => env('PUSHER_PORT', 443),
                'scheme' => env('PUSHER_SCHEME', 'https'),
                'encrypted' => true,
                'useTLS' => env('PUSHER_SCHEME', 'https') === 'https',
            ],
        ],

        'log' => [
            'driver' => 'log',
        ],

        'null' => [
            'driver' => 'null',
        ],

    ],

];
