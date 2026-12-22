<?php

namespace App\Actions\Fortify;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  mixed  $user
     * @param  array  $input
     * @return void
     */
    public function reset($user, array $input)
    {
        // a senha da conta publica de demonstracao nunca muda
        if ($user->ehDemo()) {
            throw ValidationException::withMessages(['email' => trans('passwords.token')]);
        }

        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        // quem recebeu o link no e-mail prova que a caixa e dele: conta antiga sem verificacao
        // (senha, 2FA e sessoes de outra pessoa) e assumida antes de gravar a senha nova
        \App\Support\Acesso::assumirContaNaoVerificada($user);

        $user->forceFill([
            'password' => Hash::make($input['password']),
        ])->save();

        // agora com e-mail verificado, recebe o papel que a lista de autorizados da
        \App\Support\Acesso::sincronizar($user);
    }
}
