<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rotas do domínio raiz
|--------------------------------------------------------------------------
|
| A aplicação é acessada por dois subdomínios dedicados: o painel
| administrativo (routes/panel.php) e a vitrine pública (routes/vitrine.php).
| Não há conteúdo funcional no domínio raiz — esta rota existe apenas como
| um fallback informativo para acessos diretos sem subdomínio.
*/

Route::get('/', function () {
    return view('root-fallback');
});
