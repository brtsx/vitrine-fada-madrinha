<?php

use App\Http\Controllers\VitrineController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas da vitrine pública — vitrine.fadamadrinha.com.br (PRD §4)
|--------------------------------------------------------------------------
|
| Página somente leitura, sem autenticação. Atualização em tempo real
| (Pusher/Echo) é implementada na Fase 4.
*/

Route::domain(config('vitrine.vitrine_domain'))->group(function () {
    Route::get('/', [VitrineController::class, 'show'])->name('vitrine.home');

    // Fallback de polling quando o Pusher está indisponível (PRD §4.8, Fase 4).
    Route::get('status', [VitrineController::class, 'status'])->name('vitrine.status');
});
