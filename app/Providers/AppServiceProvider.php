<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // Sessoes no banco em producao: sobrevivem a reinicios do container
        // (no plano free do Render, dormir/deploy apagaria a sessao em arquivo e deslogaria).
        if ($this->app->environment('production')) {
            config(['session.driver' => 'database']);
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // @ativo('css/clinica.css'): endereco com a versao no nome (App\Support\Ativos)
        \Illuminate\Support\Facades\Blade::directive('ativo', fn (string $caminho) => "<?php echo e(\App\Support\Ativos::url({$caminho})); ?>");

        // @invalido('name', 'f-name'): marca o campo recusado pelo servidor e aponta para o aviso dele
        \Illuminate\Support\Facades\Blade::directive('invalido', fn (string $args) => "<?php [\$c, \$i] = [{$args}]; if (\$errors->has(\$c)) { echo 'aria-invalid=\"true\" aria-describedby=\"'.e(\$i).'-erro\"'; } ?>");

        // todo {id} das rotas e numero: texto no lugar do id vira 404, nunca consulta estranha
        \Illuminate\Support\Facades\Route::pattern('id', '[0-9]+');

        // PDFs sao pesados: limite por usuario (e por IP se nao houver usuario)
        RateLimiter::for('pdf', fn (Request $request) => Limit::perMinute(20)->by($request->user()?->id ?: $request->ip()));

        // Render (e outros proxies) terminam o HTTPS antes do app.
        // Sem isso o Laravel gera URLs http e o login quebra.
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }
    }
}
