<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;

// A conta de demonstracao e somente leitura: nenhuma requisicao de escrita passa,
// com excecao de sair do sistema e do formulario publico de cadastro.
class ProtegeContaDemo
{
    private const PERMITIDAS = ['logout', 'paciente.store'];

    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user instanceof User && $user->ehDemo()
            && ! $request->isMethodSafe()
            && ! $request->routeIs(...self::PERMITIDAS)) {
            if ($request->expectsJson() || ! $request->is('paciente/*')) {
                abort(403, 'Modo demonstracao: acoes estao desabilitadas.');
            }

            return back()->with('paciente', 'Modo demonstracao: acoes estao desabilitadas.');
        }

        return $next($request);
    }
}
