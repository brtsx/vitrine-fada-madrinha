<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Restauração de um dump gerado por `backup:database` (Fase 6). Operação
 * destrutiva — recria as tabelas do dump com `DROP TABLE IF EXISTS`
 * seguido de `CREATE TABLE`, substituindo o conteúdo atual.
 */
class RestoreDatabase extends Command
{
    protected $signature = 'backup:restore
        {file : Caminho relativo ao disco de backups (ver `php artisan backup:list`)}
        {--force : Executa sem pedir confirmação — necessário em scripts não interativos}';

    protected $description = 'Restaura um backup do banco de dados a partir de um arquivo gerado por backup:database.';

    public function handle(): int
    {
        $disk = Storage::disk(config('backup.database.disk'));
        $file = $this->argument('file');

        if (! $disk->exists($file)) {
            $this->error("Arquivo de backup não encontrado: {$file}");

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm(
            'Isso vai APAGAR e recriar as tabelas do banco "'.DB::getDatabaseName()."\" com o conteúdo de \"{$file}\". Continuar?"
        )) {
            $this->warn('Restauração cancelada.');

            return self::SUCCESS;
        }

        $sql = gzdecode($disk->get($file));

        if ($sql === false) {
            $this->error('Não foi possível descomprimir o arquivo de backup. Ele pode estar corrompido.');

            return self::FAILURE;
        }

        DB::unprepared($sql);

        $this->info('Restauração concluída com sucesso.');

        return self::SUCCESS;
    }
}
