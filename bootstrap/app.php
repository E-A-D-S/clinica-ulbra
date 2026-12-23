<?php

use App\Http\Middleware\ConfiaNoHost;
use App\Http\Middleware\IgualaRedefinicaoDeSenha;
use App\Http\Middleware\ProtegeContaDemo;
use App\Http\Middleware\SecurityHeaders;
use App\Support\ProxiesConfiaveis;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Render termina o HTTPS antes do app. Confia so nos intermediarios do Render/Cloudflare
        // (App\Support\ProxiesConfiaveis) para IP, porta e protocolo, e NUNCA no cabecalho
        // X-Forwarded-Host: o host vem so da configuracao.
        $middleware->trustProxies(
            at: ProxiesConfiaveis::lista(),
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        // so o host do APP_URL (menos em /up e em ambiente local)
        $middleware->prepend(ConfiaNoHost::class);

        // trocar a senha encerra as outras sessoes da conta
        $middleware->authenticateSessions();

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/paciente');

        // cabecalhos de seguranca em TODA resposta (inclusive erros e paginas publicas). Vai por fora de
        // tudo: assim a pagina de manutencao (503), que responde antes dos outros, tambem leva os cabecalhos
        $middleware->prepend(SecurityHeaders::class);

        // conta de demonstracao: somente leitura
        $middleware->web(append: [ProtegeContaDemo::class, IgualaRedefinicaoDeSenha::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'two_factor_secret']);
    })
    ->create();
