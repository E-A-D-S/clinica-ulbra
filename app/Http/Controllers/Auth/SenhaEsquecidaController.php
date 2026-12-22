<?php

namespace App\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Timebox;
use Laravel\Fortify\Contracts\RequestPasswordResetLinkViewResponse;

/**
 * "Esqueci a senha" que nao revela quem tem conta: a resposta e SEMPRE a mesma, exista o
 * e-mail ou nao, e o tempo de resposta e fixo (o tempo nao denuncia o e-mail).
 * Limite por IP. A conta de demonstracao nunca recebe link.
 */
class SenhaEsquecidaController extends Controller
{
    public function create(Request $request): RequestPasswordResetLinkViewResponse
    {
        return app(RequestPasswordResetLinkViewResponse::class);
    }

    public function store(Request $request)
    {
        $dados = $request->validate(['email' => 'required|email|max:120']);

        $chave = 'esqueci-senha:' . $request->ip();
        if (RateLimiter::tooManyAttempts($chave, 5)) {
            return back()->withErrors(['email' => 'Muitas tentativas. Aguarde um minuto e tente de novo.']);
        }
        RateLimiter::hit($chave, 60);

        $email = strtolower(trim($dados['email']));

        // Tempo fixo (Timebox): com envio de e-mail so para conta existente, a resposta demoraria
        // mais. (Mandar "depois da resposta" nao serve: no Apache a conexao so fecha ao fim.)
        (new Timebox)->call(function () use ($email) {
            try {
                $user = User::whereRaw('lower(email) = ?', [$email])->first();
                if ($user && !$user->ehDemo()) {
                    Password::broker(config('fortify.passwords'))->sendResetLink(['email' => $user->email]);
                }
            } catch (\Throwable $e) {
                Log::warning('Falha ao enviar link de redefinicao de senha', ['erro' => class_basename($e)]);
            }
        }, (int) config('seguranca.esqueci_tempo_ms') * 1000);

        return back()->with('status', trans('passwords.sent'));
    }
}
