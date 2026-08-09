<?php

namespace App\Console\Commands;

use App\Console\Commands\Concerns\AppliesBackupRetention;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Backup do banco (Fase 6, PRD §10 "Backup configurado"): dump lógico
 * em SQL puro, comprimido em .sql.gz, sem depender do binário
 * `mysqldump` nem de exec()/proc_open() — indisponíveis em parte dos
 * planos de hospedagem compartilhada (ver `config/backup.php`).
 *
 * Suporta MySQL (produção/homologação, ver PRD §7) e SQLite (usado
 * pela suíte de testes automatizados) — a única diferença entre os
 * dois é a forma de listar tabelas e obter o `CREATE TABLE` de cada
 * uma; o restante do dump (INSERTs) é gerado da mesma forma.
 */
class BackupDatabase extends Command
{
    use AppliesBackupRetention;

    protected $signature = 'backup:database';

    protected $description = 'Gera um dump comprimido do banco de dados e aplica a política de retenção configurada.';

    public function handle(): int
    {
        $disk = Storage::disk(config('backup.database.disk'));
        $directory = config('backup.database.path');
        $excludedTables = config('backup.database.exclude_tables', []);

        $sql = $this->buildDump($excludedTables);

        $filename = sprintf('%s/backup-%s.sql.gz', $directory, now()->format('Y-m-d_His'));
        $disk->put($filename, gzencode($sql, 9));

        $sizeKb = round($disk->size($filename) / 1024, 1);
        $this->info("Backup do banco criado: {$filename} ({$sizeKb} KB)");

        $removed = $this->applyRetention($disk, $directory, (int) config('backup.database.keep_days'));
        if ($removed > 0) {
            $this->info("{$removed} backup(s) antigos removidos pela política de retenção.");
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<int, string>  $excludedTables
     */
    private function buildDump(array $excludedTables): string
    {
        $sql = '-- Backup gerado por `php artisan backup:database` em '.now()->toDateTimeString().PHP_EOL;
        $sql .= $this->foreignKeyChecksStatement(enable: false).PHP_EOL.PHP_EOL;

        foreach ($this->tables() as $table) {
            if (in_array($table, $excludedTables, true)) {
                continue;
            }

            $sql .= $this->dumpTable($table);
        }

        return $sql.PHP_EOL.$this->foreignKeyChecksStatement(enable: true).PHP_EOL;
    }

    /**
     * @return array<int, string>
     */
    private function tables(): array
    {
        if (DB::getDriverName() === 'sqlite') {
            return collect(DB::select(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"
            ))->pluck('name')->all();
        }

        // `SHOW TABLES` retorna uma única coluna cujo nome varia com o
        // banco selecionado (`Tables_in_<database>`) — lida-se pelo
        // índice para não depender de montar esse nome dinamicamente.
        return collect(DB::select('SHOW TABLES'))
            ->map(fn ($row) => array_values((array) $row)[0])
            ->all();
    }

    private function createStatement(string $table): string
    {
        if (DB::getDriverName() === 'sqlite') {
            return DB::select(
                'SELECT sql FROM sqlite_master WHERE type = ? AND name = ?',
                ['table', $table],
            )[0]->sql;
        }

        return DB::select("SHOW CREATE TABLE `{$table}`")[0]->{'Create Table'};
    }

    private function foreignKeyChecksStatement(bool $enable): string
    {
        if (DB::getDriverName() === 'sqlite') {
            return 'PRAGMA foreign_keys = '.($enable ? 'ON' : 'OFF').';';
        }

        return 'SET FOREIGN_KEY_CHECKS='.($enable ? 1 : 0).';';
    }

    private function dumpTable(string $table): string
    {
        $sql = "DROP TABLE IF EXISTS `{$table}`;".PHP_EOL;
        $sql .= $this->createStatement($table).';'.PHP_EOL.PHP_EOL;
        $sql .= $this->dumpRows($table);

        return $sql.PHP_EOL;
    }

    /**
     * Lê as linhas com `cursor()` (uma por vez, sem carregar a tabela
     * inteira na memória) e agrupa em INSERTs de múltiplas linhas para
     * reduzir o tamanho do arquivo final.
     */
    private function dumpRows(string $table): string
    {
        $pdo = DB::connection()->getPdo();
        $columns = null;
        $batch = [];
        $sql = '';

        foreach (DB::table($table)->cursor() as $row) {
            $row = (array) $row;
            $columns ??= array_keys($row);

            $batch[] = '('.implode(', ', array_map(
                fn ($value) => $value === null ? 'NULL' : $pdo->quote((string) $value),
                $row,
            )).')';

            if (count($batch) >= 200) {
                $sql .= $this->buildInsert($table, $columns, $batch);
                $batch = [];
            }
        }

        if ($batch !== []) {
            $sql .= $this->buildInsert($table, $columns, $batch);
        }

        return $sql;
    }

    /**
     * @param  array<int, string>  $columns
     * @param  array<int, string>  $rows
     */
    private function buildInsert(string $table, array $columns, array $rows): string
    {
        $columnList = implode(', ', array_map(fn ($column) => "`{$column}`", $columns));

        return "INSERT INTO `{$table}` ({$columnList}) VALUES".PHP_EOL.implode(','.PHP_EOL, $rows).';'.PHP_EOL;
    }
}
