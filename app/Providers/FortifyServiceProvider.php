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

        // Entrada: confere a senha SEMPRE (com um hash falso quando o e-mail nao existe),
        // para o tempo de resposta nao revelar quais e-mails tem conta.
        Fortify::authenticateUsing(function (Request $request) {
            $email = strtolower(trim((string) $request->input('email')));
            $senha = (string) $request->input('password');
            $user = $email === '' ? null : User::whereRaw('lower(email) = ?', [$email])->first();

            $confere = Hash::check($senha, $user?->password ?? self::hashFalso());

            return ($user && $confere) ? $user : null;
        });

        // limite por e-mail+IP e tambem por IP (varrer e-mails de um IP so)
        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return [
                Limit::perMinute(5)->by($email.$request->ip()),
                Limit::perMinute(20)->by('ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });
    }

    private static ?string $hashFalso = null;

    // hash do mesmo algoritmo e custo das senhas reais, gerado uma vez por processo
    private static function hashFalso(): string
    {
        return self::$hashFalso ??= Hash::make(bin2hex(random_bytes(16)));
    }
}
