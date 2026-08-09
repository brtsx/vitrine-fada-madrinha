<?php

use App\Livewire\Actions\Logout;
use App\Livewire\Admin\Categories\Manager as CategoryManager;
use App\Livewire\Admin\Products\Manager as ProductManager;
use App\Livewire\Admin\Settings\Manager as SettingsManager;
use App\Livewire\Admin\Users\Manager as UserManager;
use App\Livewire\Availability\Manager as AvailabilityManager;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

/*
|--------------------------------------------------------------------------
| Rotas do painel administrativo — painel.fadamadrinha.com.br (PRD §5)
|--------------------------------------------------------------------------
|
| Todas as rotas exigem autenticação, exceto o login. O redirecionamento
| pós-login e os itens de menu visíveis dependem do perfil do usuário
| (PRD §5.2, §5.3): Administrador acessa tudo; Operador acessa apenas a
| tela de Disponibilidade.
|
| Produtos, Categorias (Fase 2), Configurações (Fase 3), Disponibilidade
| (Fase 4) e Usuários (Fase 5) já possuem funcionalidade completa.
*/

Route::domain(config('vitrine.painel_domain'))->group(function () {

    Route::middleware('guest')->group(function () {
        Volt::route('login', 'pages.auth.login')->name('login');
    });

    Route::middleware('auth')->group(function () {
        Route::post('logout', function () {
            (new Logout)();

            return redirect()->route('login');
        })->name('logout');

        Route::get('/', function () {
            return redirect()->route(
                Auth::user()->isAdmin() ? 'panel.products.index' : 'panel.availability.index'
            );
        })->name('panel.home');

        Route::get('disponibilidade', AvailabilityManager::class)
            ->name('panel.availability.index')
            ->middleware('role:admin,operator');

        Route::middleware('role:admin')->group(function () {
            Route::get('produtos', ProductManager::class)->name('panel.products.index');

            Route::get('categorias', CategoryManager::class)->name('panel.categories.index');

            Route::get('usuarios', UserManager::class)->name('panel.users.index');

            Route::get('configuracoes', SettingsManager::class)->name('panel.settings.edit');
        });
    });
});
