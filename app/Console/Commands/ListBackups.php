<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Lista os backups disponíveis (Fase 6) — útil para localizar o
 * argumento `{file}` de `backup:restore` sem precisar acessar o
 * gerenciador de arquivos da hospedagem.
 */
class ListBackups extends Command
{
    protected $signature = 'backup:list';

    protected $description = 'Lista os backups de banco de dados e de arquivos disponíveis.';

    public function handle(): int
    {
        $this->listGroup('Banco de dados', config('backup.database.disk'), config('backup.database.path'));
        $this->listGroup('Arquivos', config('backup.files.disk'), config('backup.files.path'));

        return self::SUCCESS;
    }

    private function listGroup(string $label, string $diskName, string $directory): void
    {
        $disk = Storage::disk($diskName);
        $files = collect($disk->files($directory))->sortDesc()->values();

        $this->line("<options=bold>{$label}</>");

        if ($files->isEmpty()) {
            $this->line('  Nenhum backup encontrado.');
            $this->newLine();

            return;
        }

        $this->table(
            ['Arquivo', 'Tamanho', 'Criado em'],
            $files->map(fn (string $file) => [
                $file,
                round($disk->size($file) / 1024, 1).' KB',
                date('d/m/Y H:i:s', $disk->lastModified($file)),
            ])->all(),
        );
    }
}
