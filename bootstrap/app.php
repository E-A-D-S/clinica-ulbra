<?php

use App\Http\Middleware\ProtegeContaDemo;
use App\Http\Middleware\SecurityHeaders;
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
        // Render termina o HTTPS antes do app. Confia no proxy para IP, porta e protocolo,
        // mas NUNCA no cabecalho X-Forwarded-Host: o host vem so da configuracao.
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO
                | Request::HEADER_X_FORWARDED_AWS_ELB,
        );

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/paciente');

        // cabecalhos de seguranca em TODA resposta (inclusive erros e paginas publicas)
        $middleware->append(SecurityHeaders::class);

        // conta de demonstracao: somente leitura
        $middleware->web(append: [ProtegeContaDemo::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['current_password', 'password', 'password_confirmation', 'two_factor_secret']);
    })
    ->create();
