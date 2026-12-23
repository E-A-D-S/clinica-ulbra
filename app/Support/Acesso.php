<?php

namespace App\Support;

use App\Models\AuthorizedUser;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Unico lugar que DA papel a uma conta. Regras:
 *  - a conta de demonstracao nunca recebe papel real;
 *  - so recebe papel conta com e-mail VERIFICADO (email_verified_at): uma conta antiga criada
 *    por outra pessoa com o e-mail alheio nao herda o acesso quando ele e autorizado;
 *  - retirar papel e sempre permitido.
 */
class Acesso
{
    /** Donos principais definidos na configuracao (CLINICA_DONOS), nunca no codigo. Ver App\Support\Donos. */
    public static function donosConfigurados(): array
    {
        return Donos::configurados();
    }

    /** Dono principal (protegido na tela de equipe): o da configuracao ou o gravado no banco como dono. */
    public static function ehDonoPrincipal(string $email): bool
    {
        $email = strtolower(trim($email));

        return in_array($email, self::donosConfigurados(), true)
            || AuthorizedUser::withoutGlobalScope('isola_demo')
                ->where('is_demo', false)->where('role', 'dono')->whereRaw('lower(email) = ?', [$email])->exists();
    }

    public static function aplicar(User $user, ?string $papel): bool
    {
        if ($user->ehDemo()) {
            return false;
        }
        if ($papel === null) {
            $user->syncRoles([]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return true;
        }
        if ($user->email_verified_at === null) {
            Log::notice('Papel nao concedido: e-mail da conta nao verificado', ['user_id' => $user->id, 'papel' => $papel]);

            return false;
        }
        Role::firstOrCreate(['name' => $papel, 'guard_name' => 'web']);
        $user->syncRoles([$papel]);
        if ($papel === 'dono') {
            $user->givePermissionTo('admin'); // compatibilidade
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return true;
    }

    /** Papel que a lista de autorizados REAIS e ativos da ao e-mail (ou null). */
    public static function papelAutorizado(string $email): ?string
    {
        $email = strtolower(trim($email));
        if (in_array($email, self::donosConfigurados(), true)) {
            return 'dono';
        }

        return AuthorizedUser::withoutGlobalScope('isola_demo')
            ->whereRaw('lower(email) = ?', [$email])->where('active', true)->where('is_demo', false)
            ->value('role');
    }

    /** Aplica o papel autorizado (ou tira o acesso) de acordo com a lista. */
    public static function sincronizar(User $user): ?string
    {
        $papel = self::papelAutorizado($user->email);
        if ($papel !== null && ! self::aplicar($user, $papel)) {
            return null;
        }
        if ($papel === null) {
            self::aplicar($user, null);
        }

        return $papel;
    }

    /**
     * Quem prova que e dono do e-mail (entrou pelo Google, que ja verificou) assume a conta que
     * ja existia SEM verificacao: a senha antiga (de quem a criou) e as sessoes dela deixam de valer.
     * So depois o e-mail passa a contar como verificado. O 2FA NAO e apagado: contas legitimas
     * criadas pelo Google (que a versao antiga deixava "nao verificadas") podem ter ativado o 2FA, e
     * apagar seria rebaixar a seguranca da equipe. Sem a senha antiga, o 2FA de quem a criou nao serve
     * para entrar.
     */
    public static function assumirContaNaoVerificada(User $user): void
    {
        if ($user->email_verified_at !== null) {
            return;
        }
        $user->forceFill([
            'password' => bcrypt(\Illuminate\Support\Str::random(40)),
            'remember_token' => \Illuminate\Support\Str::random(60),
            'email_verified_at' => now(),
        ])->save();
        try {
            DB::table('sessions')->where('user_id', $user->id)->delete();
        } catch (\Throwable $e) {
            // sessoes em arquivo (local/teste): nao ha tabela para limpar
        }
        Log::notice('Conta nao verificada assumida por quem prova o e-mail', ['user_id' => $user->id]);
    }
}
