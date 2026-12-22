<?php

namespace App\Providers;

use App\Actions\Fortify\ResetUserPassword;
use App\Actions\Fortify\UpdateUserPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use App\Http\Controllers\Auth\SenhaEsquecidaController;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Timebox;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Controllers\PasswordResetLinkController;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        // "esqueci a senha" nao revela quais e-mails tem conta (e em lang/pt_BR/passwords.php
        // 'user' e 'token' dizem a mesma coisa, entao "redefinir" tambem nao revela)
        $this->app->bind(PasswordResetLinkController::class, SenhaEsquecidaController::class);
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        // telas proprias, em portugues (sem Jetstream)
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));
        Fortify::twoFactorChallengeView(fn () => view('auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('auth.confirm-password'));

        Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);

        // Entrada: confere a senha SEMPRE (com um hash falso quando o e-mail nao existe) e, se
        // falhar, espera ate o tempo minimo (Timebox): nem e-mail inexistente nem hash antigo
        // (lento) denunciam nada pelo tempo. Senha certa sai na hora e, se o hash for do perfil
        // antigo (ou bcrypt de conta do Google), e regravada no perfil atual.
        Fortify::authenticateUsing(function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));
            $senha = (string) $request->input('password');

            return (new Timebox)->call(function (Timebox $caixa) use ($email, $senha) {
                $user = $email === '' ? null : User::whereRaw('lower(email) = ?', [$email])->first();
                $confere = Hash::check($senha, $user?->password ?? self::HASH_FALSO);

                if (! ($user && $confere)) {
                    return null;
                }
                $caixa->returnEarly();
                if (Hash::needsRehash($user->password)) {
                    $user->forceFill(['password' => Hash::make($senha)])->save();
                }

                return $user;
            }, (int) config('seguranca.login_tempo_ms') * 1000);
        });

        // limite por e-mail+IP e tambem por IP (varrer e-mails de um IP so)
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email.$request->ip()),
                Limit::perMinute(10)->by('ip:'.$request->ip()),
                Limit::perMinute(20)->by('email:'.$email), // girar de IP nao burla o limite da conta
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }

    // Hash falso FIXO (a variavel estatica nao sobrevive entre pedidos no Apache). Mesmo
    // algoritmo e MESMOS parametros das senhas novas (m=19456, t=2, p=1): um teste confere que
    // isto continua igual a config/hashing.php. Nao e senha de ninguem.
    public const HASH_FALSO = '$argon2id$v=19$m=19456,t=2,p=1$UjhySVlHM3pEM1IwWXBtbA$g9+YEiVrpE7nPI/mSWBcJ3vqdIlB9kmuAgWH0vEjFSM';
}
