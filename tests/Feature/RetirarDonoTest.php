<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\AuthorizedUser;
use App\Models\User;
use App\Support\Acesso;
use App\Support\Donos;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class RetirarDonoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Rbac::sincronizar();
    }

    private function dono(string $email, bool $comConta = true): ?User
    {
        AuthorizedUser::create(['email' => $email, 'role' => 'dono', 'active' => true, 'is_demo' => false]);
        if (! $comConta) {
            return null;
        }
        $u = User::factory()->create(['email' => $email, 'email_verified_at' => now()]);
        Acesso::aplicar($u, 'dono');

        return $u->fresh();
    }

    private function sessaoDe(User $u, string $id): void
    {
        DB::table('sessions')->insert(['id' => $id, 'user_id' => $u->id, 'payload' => '', 'last_activity' => time()]);
    }

    private function ehDonoNaLista(string $email): bool
    {
        return AuthorizedUser::withoutGlobalScope('isola_demo')->where('email', $email)->where('role', 'dono')->exists();
    }

    public function test_retirar_tira_acesso_sessoes_e_lembrar_e_registra_sem_o_email_inteiro(): void
    {
        $fica = $this->dono('principal@clinica.test');
        $sai = $this->dono('digitado.errado@clinica.test');
        $sai->forceFill(['remember_token' => 'token-antigo'])->save();
        $this->sessaoDe($sai, 'sessao-de-quem-sai');
        $this->sessaoDe($fica, 'sessao-de-quem-fica');

        $this->artisan('donos:retirar', ['email' => 'Digitado.Errado@clinica.test', '--force' => true])->assertExitCode(0);

        $this->assertFalse($this->ehDonoNaLista('digitado.errado@clinica.test'));
        $this->assertSame([], $sai->fresh()->getRoleNames()->all());
        $this->assertFalse($sai->fresh()->can('admin'));
        $this->assertNotSame('token-antigo', $sai->fresh()->remember_token);
        $this->assertSame(['sessao-de-quem-fica'], DB::table('sessions')->pluck('id')->all());
        $this->assertSame(['dono'], $fica->fresh()->getRoleNames()->all());

        $registro = AuditLog::where('action', 'usuario.retirar_dono')->sole();
        $this->assertStringContainsString('di***do@clinica.test', $registro->description);
        $this->assertStringNotContainsString('digitado.errado', json_encode($registro->getAttributes()));

        $this->seed(); // a proxima publicacao nao devolve o papel
        $this->assertSame([], $sai->fresh()->getRoleNames()->all());
        $this->actingAs($fica)->get('/paciente/auditoria')->assertOk()->assertSee('Retirou um dono');
    }

    public function test_com_confirmacao_e_sem_resposta_nada_muda(): void
    {
        $this->dono('principal@clinica.test');
        $outro = $this->dono('outro@clinica.test');

        $this->artisan('donos:retirar', ['email' => 'outro@clinica.test'])
            ->expectsConfirmation('Retirar o dono o***@clinica.test? Ele perde o acesso e sai de todas as sessões.', 'no')
            ->assertExitCode(1);
        $this->assertSame(1, Artisan::call('donos:retirar', ['email' => 'outro@clinica.test', '--no-interaction' => true]));

        $this->assertSame(['dono'], $outro->fresh()->getRoleNames()->all());
        $this->assertTrue($this->ehDonoNaLista('outro@clinica.test'));
    }

    public function test_nunca_deixa_sem_dono(): void
    {
        $unico = $this->dono('principal@clinica.test');
        $this->artisan('donos:retirar', ['email' => 'principal@clinica.test', '--force' => true])
            ->expectsOutputToContain('único dono')->assertExitCode(1);

        // o outro "dono" e um endereco digitado errado, sem conta: tambem nao deixa trancar
        $this->dono('ninguem@clinica.test', comConta: false);
        $this->artisan('donos:retirar', ['email' => 'principal@clinica.test', '--force' => true])
            ->expectsOutputToContain('Nenhum outro dono tem conta')->assertExitCode(1);
        $this->assertSame(['dono'], $unico->fresh()->getRoleNames()->all());

        // e o endereco errado, esse sai
        $this->artisan('donos:retirar', ['email' => 'ninguem@clinica.test', '--force' => true])->assertExitCode(0);
        $this->assertSame(['principal@clinica.test'], Donos::todos());
    }

    public function test_recusa_demo_quem_esta_na_variavel_e_quem_nao_e_dono(): void
    {
        $this->seed();
        $this->dono('principal@clinica.test');
        $naVariavel = $this->dono('configurado@clinica.test');
        config(['seguranca.donos' => 'Configurado@clinica.test']);

        foreach ([
            'admin@demo.com' => 'demonstração',
            'tutora.demo@example.com' => 'demonstração',
            'configurado@clinica.test' => 'Tire de lá primeiro',
            'desconhecido@clinica.test' => 'Não há dono',
        ] as $email => $motivo) {
            $this->artisan('donos:retirar', ['email' => $email, '--force' => true])->expectsOutputToContain($motivo)->assertExitCode(1);
        }

        $this->assertSame(['dono'], $naVariavel->fresh()->getRoleNames()->all());
        $this->assertSame(['demo'], User::where('email', 'admin@demo.com')->first()->getRoleNames()->all());
        $this->assertSame(0, AuditLog::where('action', 'usuario.retirar_dono')->count());
    }

    public function test_listar_mostra_o_email_mascarado(): void
    {
        $this->dono('maria.silva@clinica.test');
        Artisan::call('donos:listar');
        $saida = Artisan::output();

        $this->assertStringContainsString('ma***va@clinica.test', $saida);
        $this->assertStringNotContainsString('maria.silva', $saida);
    }

    public function test_apostrofo_fica_no_meio_e_item_invalido_e_ignorado_inteiro(): void
    {
        Log::spy();
        config(['seguranca.donos' => "o'fulano@clinica.test, \"'aspas@clinica.test'\" ; maria silva@clinica.test,<x@clinica.test>,\nlinha@clinica.test"]);

        $this->assertSame(["o'fulano@clinica.test", 'aspas@clinica.test', 'linha@clinica.test'], Acesso::donosConfigurados());

        Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $mensagem, array $dados) => $dados === ['quantidade' => 2]
            && ! str_contains($mensagem, '@'));
    }

    public function test_so_um_false_escrito_desliga_a_cifra_da_sessao(): void
    {
        $antes = $_SERVER['SESSION_ENCRYPT'] ?? null;
        try {
            foreach (['' => true, '0' => true, 'nao' => true, 'true' => true, 'false' => false, 'FALSE' => false, '(false)' => false] as $valor => $cifra) {
                $_SERVER['SESSION_ENCRYPT'] = (string) $valor;
                $this->assertSame($cifra, (require config_path('session.php'))['encrypt'], "SESSION_ENCRYPT={$valor}");
            }
            unset($_SERVER['SESSION_ENCRYPT']);
            $this->assertTrue((require config_path('session.php'))['encrypt']);
        } finally {
            if ($antes !== null) {
                $_SERVER['SESSION_ENCRYPT'] = $antes;
            }
        }
    }
}
