<?php

namespace App\Console\Commands\Concerns;

use Illuminate\Contracts\Filesystem\Filesystem;

/**
 * Política de retenção compartilhada pelos comandos de backup (Fase 6):
 * remove arquivos mais antigos que o número de dias configurado,
 * evitando que o disco de armazenamento cresça indefinidamente.
 */
trait AppliesBackupRetention
{
    private function applyRetention(Filesystem $disk, string $directory, int $keepDays): int
    {
        $cutoffTimestamp = now()->subDays($keepDays)->timestamp;
        $removed = 0;

        foreach ($disk->files($directory) as $file) {
            if ($disk->lastModified($file) < $cutoffTimestamp) {
                $disk->delete($file);
                $removed++;
            }
        }

        return $removed;
    }
}
