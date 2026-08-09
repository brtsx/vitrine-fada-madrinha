<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\AppliesBackupRetention;
use FilesystemIterator;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ZipArchive;

/**
 * Backup de arquivos (Fase 6, PRD §10 "Backup configurado"): compacta o
 * disco `public` (fotos de produto, logo e capa da vitrine — PRD §6,
 * §5.7) em um único .zip.
 */
class BackupFiles extends Command
{
    use AppliesBackupRetention;

    protected $signature = 'backup:files';

    protected $description = 'Compacta o storage de arquivos públicos (fotos, logo, capa) e aplica a política de retenção configurada.';

    public function handle(): int
    {
        $sourcePath = Storage::disk('public')->path('');

        if (! is_dir($sourcePath)) {
            $this->warn('Nenhum arquivo em storage/app/public ainda — backup de arquivos ignorado.');

            return self::SUCCESS;
        }

        $destinationDisk = Storage::disk(config('backup.files.disk'));
        $directory = config('backup.files.path');
        $filename = sprintf('%s/files-%s.zip', $directory, now()->format('Y-m-d_His'));

        $temporaryPath = tempnam(sys_get_temp_dir(), 'backup-files-');
        $fileCount = $this->compress($sourcePath, $temporaryPath);

        if ($fileCount === 0) {
            // O ZipArchive remove o próprio arquivo ao fechar um
            // "zip" sem nenhuma entrada — nada para persistir.
            $this->warn('Nenhum arquivo em storage/app/public ainda — backup de arquivos ignorado.');

            return self::SUCCESS;
        }

        $destinationDisk->writeStream($filename, fopen($temporaryPath, 'r'));
        unlink($temporaryPath);

        $sizeKb = round($destinationDisk->size($filename) / 1024, 1);
        $this->info("Backup de arquivos criado: {$filename} ({$sizeKb} KB)");

        $removed = $this->applyRetention($destinationDisk, $directory, (int) config('backup.files.keep_days'));
        if ($removed > 0) {
            $this->info("{$removed} backup(s) antigos removidos pela política de retenção.");
        }

        return self::SUCCESS;
    }

    private function compress(string $sourcePath, string $destinationPath): int
    {
        $zip = new ZipArchive;
        $zip->open($destinationPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($sourcePath, FilesystemIterator::SKIP_DOTS),
        );

        $count = 0;

        foreach ($files as $fileInfo) {
            if ($fileInfo->isDir()) {
                continue;
            }

            $relativePath = substr($fileInfo->getPathname(), strlen($sourcePath));
            $zip->addFile($fileInfo->getPathname(), $relativePath);
            $count++;
        }

        $zip->close();

        return $count;
    }
}
