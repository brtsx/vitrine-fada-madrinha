<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Backup do banco de dados
    |--------------------------------------------------------------------------
    |
    | Gerado em SQL puro (SHOW CREATE TABLE + INSERTs), sem depender do
    | binário `mysqldump` nem de exec()/proc_open() — indisponíveis em
    | parte dos planos de hospedagem compartilhada (Fase 6, PRD §10).
    |
    */
    'database' => [
        'disk' => env('BACKUP_DISK', 'local'),
        'path' => 'backups/database',
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),

        // Tabelas transitórias/de infraestrutura do próprio Laravel, sem
        // valor de negócio — excluídas para manter o dump pequeno e focado
        // nos dados que realmente precisam de recuperação.
        'exclude_tables' => [
            'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Backup de arquivos
    |--------------------------------------------------------------------------
    |
    | Compacta o disco `public` (fotos de produto, logo e capa da vitrine)
    | em um único .zip.
    |
    */
    'files' => [
        'disk' => env('BACKUP_DISK', 'local'),
        'path' => 'backups/files',
        'keep_days' => (int) env('BACKUP_KEEP_DAYS', 14),
    ],

];
