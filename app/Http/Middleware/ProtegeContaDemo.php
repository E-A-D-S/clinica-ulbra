<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

// A conta de demonstracao e somente leitura: nenhuma requisicao de escrita passa,
// com excecao de sair do sistema. Nem o formulario publico de cadastro passa: quem esta
// na demonstracao precisa sair dela para se cadastrar.
class ProtegeContaDemo
{
    private const PERMITIDAS = ['logout'];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user instanceof User && $user->ehDemo()
            && ! $request->isMethodSafe()
            && ! $request->routeIs(...self::PERMITIDAS)) {
            $aviso = $request->routeIs('paciente.store')
                ? 'Modo demonstração: saia da demonstração para se cadastrar.'
                : 'Modo demonstração: ações estão desabilitadas.';

            if ($request->expectsJson() || ! $request->is('paciente/*')) {
                abort(403, $aviso);
            }

            return back()->with('paciente', $aviso);
        }

        return $next($request);
    }
}
