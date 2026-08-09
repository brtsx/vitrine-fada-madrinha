<?php

use App\Console\Commands\BackupDatabase;
use App\Console\Commands\BackupFiles;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Agendamento de backups (Fase 6, PRD §10 "Backup configurado")
|--------------------------------------------------------------------------
|
| Requer um único cron na Hostinger apontando para `schedule:run` a cada
| minuto (ver docs/DEPLOY.md) — o Laravel decide quando cada tarefa
| abaixo deve de fato executar, sem precisar de múltiplas entradas de
| cron nem de um worker persistente (incompatível com hospedagem
| compartilhada).
*/
Schedule::command(BackupDatabase::class)->dailyAt('03:00');
Schedule::command(BackupFiles::class)->dailyAt('03:10');
