<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\AuthorizedUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

/** Donos da clínica: quem são e como se retira um (só pela linha de comando, nunca pela tela). */
class Donos
{
    /**
     * E-mails da variável CLINICA_DONOS, separados por vírgula, ponto e vírgula ou linha. Aspas e
     * apóstrofo saem só das pontas. Item que não é um e-mail inteiro é ignorado: nunca se aproveita
     * um pedaço dele, que poderia ser o endereço de outra pessoa. A conta demo e os endereços da
     * equipe fictícia também ficam de fora.
     */
    public static function configurados(): array
    {
        $validos = [];
        $invalidos = 0;
        foreach (preg_split('/[,;\r\n]+/', strtolower((string) config('seguranca.donos'))) as $item) {
            $email = trim($item, " \t\n\r\0\x0B\"'");
            if ($email === '') {
                continue;
            }
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $invalidos++;

                continue;
            }
            if ($email !== User::EMAIL_DEMO && ! str_ends_with($email, '@example.com')) {
                $validos[] = $email;
            }
        }
        if ($invalidos > 0) {
            Log::warning('CLINICA_DONOS tem item que nao e um e-mail valido: ignorado', ['quantidade' => $invalidos]);
        }

        return array_values(array_unique($validos));
    }

    public static function naVariavel(string $email): bool
    {
        return in_array(strtolower(trim($email)), self::configurados(), true);
    }

    private static function linhas(): Builder
    {
        return AuthorizedUser::withoutGlobalScope('isola_demo')->where('is_demo', false)->where('role', 'dono');
    }

    private static function contas(string $email): \Illuminate\Support\Collection
    {
        return User::whereRaw('lower(email) = ?', [$email])->get();
    }

    /** Donos ativos gravados no banco e contas que ainda têm o papel, em minúsculas. */
    public static function todos(): array
    {
        return self::linhas()->where('active', true)->pluck('email')
            ->merge(User::whereHas('roles', fn ($q) => $q->where('name', 'dono'))->pluck('email'))
            ->map(fn (string $e) => strtolower($e))->unique()->sort()->values()->all();
    }

    /** Há uma conta que entra hoje como dono? (linha só com e-mail digitado errado não tem) */
    public static function temContaComAcesso(string $email): bool
    {
        return self::contas($email)->contains(fn (User $u) => $u->email_verified_at !== null && ! $u->ehDemo() && $u->hasRole('dono'));
    }

    public static function motivoParaNaoRetirar(string $email): ?string
    {
        if ($email === User::EMAIL_DEMO
            || AuthorizedUser::withoutGlobalScope('isola_demo')->where('is_demo', true)->whereRaw('lower(email) = ?', [$email])->exists()
            || self::contas($email)->contains(fn (User $u) => $u->ehDemo())) {
            return 'A conta de demonstração não é alterada por este comando.';
        }
        if (self::naVariavel($email)) {
            return 'Este e-mail está em CLINICA_DONOS. Tire de lá primeiro (e publique de novo), senão o papel volta na próxima publicação.';
        }
        $todos = self::todos();
        if (! in_array($email, $todos, true) && ! self::linhas()->whereRaw('lower(email) = ?', [$email])->exists()) {
            return 'Não há dono com este e-mail.';
        }
        // quem fica precisa estar na lista de autorizados, senão o seeder tira o papel na publicação
        $ficam = self::linhas()->where('active', true)->pluck('email')->map(fn (string $e) => strtolower($e))
            ->reject(fn (string $e) => $e === $email);
        if ($ficam->isEmpty()) {
            return 'Este é o único dono. O sistema não pode ficar sem nenhum.';
        }
        if (self::temContaComAcesso($email) && ! $ficam->contains(fn (string $e) => self::temContaComAcesso($e))) {
            return 'Nenhum outro dono tem conta com acesso ainda. Peça para o outro entrar no sistema antes de retirar este.';
        }

        return null;
    }

    /**
     * Retira o dono: sai da lista, perde papéis e permissões, sessões e "lembrar de mim".
     * Devolve quantos acessos a conta retirada tinha liberado, ou null se uma trava recusou.
     */
    public static function retirar(string $email): ?int
    {
        $convites = DB::transaction(function () use ($email) {
            self::linhas()->lockForUpdate()->get(); // duas retiradas ao mesmo tempo não zeram os donos
            if (self::motivoParaNaoRetirar($email) !== null) {
                return null;
            }
            $contas = self::contas($email);
            $ids = $contas->modelKeys();
            $convites = AuthorizedUser::withoutGlobalScope('isola_demo')->whereIn('invited_by', $ids)->count();

            AuthorizedUser::withoutGlobalScope('isola_demo')->where('is_demo', false)->whereRaw('lower(email) = ?', [$email])->delete();
            foreach ($contas as $user) {
                $user->syncRoles([]);
                $user->syncPermissions([]);
                $user->forceFill(['remember_token' => Str::random(60)])->save();
            }
            $tabela = config('session.table');
            if ($ids !== [] && Schema::hasTable($tabela)) {
                DB::table($tabela)->whereIn('user_id', $ids)->delete();
            }
            AuditLog::create(['action' => 'usuario.retirar_dono', 'description' => 'Retirou o dono '.self::mascarar($email).' pela linha de comando', 'is_demo' => false]);

            return $convites;
        });
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return $convites;
    }

    /** "maria.silva@clinica.test" vira "ma***va@clinica.test": dá para reconhecer sem expor. */
    public static function mascarar(string $email): string
    {
        [$nome, $dominio] = array_pad(explode('@', $email, 2), 2, '');
        $visivel = mb_strlen($nome) > 5 ? mb_substr($nome, 0, 2).'***'.mb_substr($nome, -2) : mb_substr($nome, 0, 1).'***';

        return $visivel.'@'.$dominio;
    }
}
