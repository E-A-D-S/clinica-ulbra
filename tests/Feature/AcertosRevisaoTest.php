<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Patient;
use App\Models\User;
use App\Support\Auditoria;
use App\Support\Hora;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/** Acertos da revisao do visual no sistema: portugues, rotulos da auditoria, hora de Sao Paulo, data da politica. */
class AcertosRevisaoTest extends TestCase
{
    use RefreshDatabase;

    private function dono(): User
    {
        Rbac::sincronizar();
        $dono = User::factory()->create();
        $dono->syncRoles(['dono']);

        return $dono;
    }

    private function paciente(array $mais = []): Patient
    {
        return Patient::create($mais + [
            'name' => 'Paciente Inventado', 'email' => 'p@example.com', 'birth_date' => '1990-01-01', 'telephone' => '0', 'rg' => '0', 'cpf' => '0',
            'address' => 'x', 'Complement' => 'x', 'house_number' => '1', 'city' => 'x', 'district' => 'x', 'time_service' => '14:00', 'consultation' => 'x',
        ]);
    }

    public function test_erros_de_senha_e_de_2fa_saem_em_portugues(): void
    {
        $u = User::factory()->create();
        $r = $this->actingAs($u)->putJson('/user/password', ['current_password' => 'errada', 'password' => 'Outra-senha-9876!', 'password_confirmation' => 'Outra-senha-9876!'])->assertStatus(422);
        $this->assertSame('A senha atual está incorreta.', $r->json('errors.current_password.0'));

        $r = $this->actingAs($u)->postJson('/user/confirm-password', ['password' => 'errada'])->assertStatus(422);
        $this->assertStringNotContainsString('The provided', $r->getContent());
        $this->assertSame('A senha informada está incorreta.', $r->json('errors.password.0'));

        $this->app['auth']->forgetGuards();
        $duas = User::factory()->create(['two_factor_secret' => encrypt((new Google2FA)->generateSecretKey()), 'two_factor_recovery_codes' => encrypt(json_encode(['aaaa-bbbb'])), 'two_factor_confirmed_at' => now()]);
        foreach (['code' => ['000000', 'O código do aplicativo está incorreto.'], 'recovery_code' => ['zzzz-zzzz', 'O código de recuperação está incorreto.']] as $campo => [$valor, $frase]) {
            $this->withSession(['login.id' => $duas->id])->post('/two-factor-challenge', [$campo => $valor])->assertSessionHasErrors([$campo => $frase]);
        }
    }

    public function test_toda_acao_gravada_tem_rotulo_em_portugues(): void
    {
        $fontes = file_get_contents(app_path('Http/Controllers/UserController.php')).file_get_contents(database_path('seeders/DatabaseSeeder.php'));
        preg_match_all("/'((?:paciente|atendimento|usuario)\.[a-z]+(?:\.[a-z]+)*)'\s*,/", $fontes, $m);
        preg_match_all("/(?:registrarAuditoria|auditarAbertura)\('([^']+)'|'action'\s*=>\s*'([^']+)'/", $fontes, $chamadas, PREG_SET_ORDER);
        $gravadas = array_values(array_unique(array_map(fn ($c) => $c[1] ?: $c[2], $chamadas)));
        $this->assertGreaterThanOrEqual(12, count($gravadas));
        foreach ($gravadas as $acao) {
            $this->assertArrayHasKey($acao, Auditoria::ROTULOS, "acao sem rotulo: {$acao}");
        }

        $dono = $this->dono();
        foreach ($gravadas as $acao) {
            AuditLog::create(['action' => $acao, 'user_email' => $dono->email, 'is_demo' => false]);
        }
        $texto = self::textoLimpo($this->actingAs($dono)->get('/paciente/auditoria')->getContent());
        foreach ($gravadas as $acao) {
            $this->assertStringNotContainsString($acao, $texto);
        }
    }

    public function test_registros_antigos_sem_acento_saem_corretos_sem_mudar_o_banco(): void
    {
        $dono = $this->dono();
        $antigas = ['Abriu a ficha para edicao', 'Abriu o prontuario', 'Impressao da ficha/contrato', 'Impressao do historico', 'Atendimento registrado no historico', 'Autorizou a@clinica.test como estagiario'];
        foreach ($antigas as $d) {
            AuditLog::create(['action' => 'paciente.editar', 'description' => $d, 'user_email' => $dono->email, 'is_demo' => false]);
        }
        $texto = self::textoLimpo($this->actingAs($dono)->get('/paciente/auditoria')->getContent());
        foreach (['ficha para edição', 'o prontuário', 'Impressão da ficha/contrato', 'Impressão do histórico', 'no histórico', 'como estagiário'] as $certo) {
            $this->assertStringContainsString($certo, $texto);
        }
        $this->assertSame($antigas, AuditLog::orderBy('id')->pluck('description')->all(), 'o que esta gravado nao muda');
    }

    public function test_mensagens_do_sistema_tem_acento_e_siglas_em_maiuscula(): void
    {
        $this->post('/paciente/store', [])->assertSessionHasErrors(['consentimento' => 'É necessário concordar com o uso dos dados para continuar.', 'email' => 'Informe um e-mail para receber a confirmação do cadastro.']);
        $this->post('/paciente/store', ['consentimento' => '1', 'email' => 'a@clinica.test'])->assertSessionHasErrors(['rg' => 'O campo RG é obrigatório.', 'cpf' => 'O campo CPF é obrigatório.']);
        foreach ([app_path('Http/Controllers/UserController.php'), database_path('seeders/DatabaseSeeder.php')] as $arquivo) {
            // linhas de log e a chamada de tirarAcesso (motivo que vai so para o log) ficam de fora: ninguem le na tela
            $fonte = preg_replace('/^.*(Log::|tirarAcesso\().*$/m', '', file_get_contents($arquivo));
            preg_match_all("/'[^'\n]*'|\"[^\"\n]*\"/", $fonte, $frases);
            foreach ($frases[0] as $frase) {
                $this->assertDoesNotMatchRegularExpression('/\b(nao|voce|acao|acoes|edicoes|edicao|historico|prontuario|confirmacao|necessario|demonstracao|Demonstracao|impressao|Impressao|sessao|Sessao|Manha|ficticio|Ficticio|Ficticia|invalido|permissao|Usuario)\b\s/', $frase.' ', basename($arquivo));
            }
        }
    }

    public function test_carimbos_aparecem_no_horario_de_sao_paulo_e_o_que_foi_digitado_nao_muda(): void
    {
        $this->assertSame('UTC', config('app.timezone'));
        Carbon::setTestNow(Carbon::parse('2026-03-11 01:20:00', 'UTC')); // 22h20 do dia 10 em Sao Paulo
        $dono = $this->dono();
        AuditLog::create(['action' => 'paciente.editar', 'user_email' => $dono->email, 'is_demo' => false]);
        $p = $this->paciente(['birth_date' => '1990-03-11']);
        $p->atendimentos()->create(['data_hora' => '2026-03-11 00:30:00', 'anotacoes' => 'x']);
        $arquivado = $this->paciente(['name' => 'Arquivado', 'cpf' => '1']);
        $arquivado->delete();

        $this->actingAs($dono)->get('/paciente/auditoria')->assertSee('10/03/2026 22:20')->assertDontSee('11/03/2026 01:20');
        $this->actingAs($dono)->get('/paciente/arquivados')->assertSee('10/03/2026')->assertSee('Arquivado em', false);
        $pdf = view('pdf.historico', ['patient' => $p, 'atendimentos' => $p->atendimentos])->render();
        $this->assertStringContainsString('Documento gerado em 10/03/2026 às 22:20', self::textoLimpo($pdf));
        $this->assertStringContainsString('11/03/2026 às 00:30', self::textoLimpo($pdf)); // data digitada: sem conversao
        $this->actingAs($dono)->get("/paciente/view/{$p->id}")->assertSee('11/03/2026 às 00:30')->assertSee('11/03/1990');
        $this->assertSame('2026-03-11 01:20:00', AuditLog::first()->created_at->format('Y-m-d H:i:s'));
        $this->assertSame('America/Sao_Paulo', Hora::local('2026-03-11 01:20:00')->timezoneName);
        Carbon::setTestNow();
    }

    public function test_data_da_politica_de_privacidade_e_fixa(): void
    {
        foreach (['2026-12-23', '2027-06-01'] as $dia) {
            Carbon::setTestNow(Carbon::parse($dia));
            $this->get('/privacidade')->assertSee('Última atualização: 24/08/2026.')->assertDontSee('Última atualização: '.now()->format('d/m/Y'));
        }
        Carbon::setTestNow();
    }

    public function test_manutencao_tambem_leva_os_cabecalhos_de_seguranca(): void
    {
        $this->app->maintenanceMode()->activate(['status' => 503]);
        try {
            $r = $this->get('https://localhost/home')->assertStatus(503);
            $r->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString("script-src 'self'", $r->headers->get('Content-Security-Policy'));
            $this->assertStringContainsString('noindex', $r->headers->get('X-Robots-Tag'));
            $this->assertStringContainsString('no-store', $this->get('/paciente')->assertStatus(503)->headers->get('Cache-Control'));
        } finally {
            $this->app->maintenanceMode()->deactivate();
        }
    }

    public function test_vlibras_desce_para_o_canto_sem_depender_de_a_caixa_existir(): void
    {
        $js = file_get_contents(public_path('js/vlibras.js'));
        $this->assertStringContainsString('window.VLibrasWidget && window.VLibrasWidget.access', $js);
        $this->assertStringContainsString('if (!caixa || !caixa.style) return false;', $js);
    }
}
