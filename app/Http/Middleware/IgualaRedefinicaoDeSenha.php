<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Timebox;

/**
 * POST /reset-password: limite por IP e tempo minimo de resposta. Sem isso, e-mail
 * existente (que confere o token no banco) demorava mais que e-mail inexistente.
 */
class IgualaRedefinicaoDeSenha
{
    public function handle(Request $request, Closure $next)
    {
        if (! ($request->isMethod('post') && $request->routeIs('password.update'))) {
            return $next($request);
        }

        $chave = 'redefinir-senha:' . $request->ip();
        if (RateLimiter::tooManyAttempts($chave, 10)) {
            throw new ThrottleRequestsException('Muitas tentativas. Aguarde um minuto.');
        }
        RateLimiter::hit($chave, 60);

        return (new Timebox)->call(fn () => $next($request), (int) config('seguranca.redefinir_tempo_ms') * 1000);
    }
}
