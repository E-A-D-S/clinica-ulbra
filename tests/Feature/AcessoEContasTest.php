<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\AuthorizedUser;
use App\Models\Patient;
use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class AcessoEContasTest extends TestCase
{
    use RefreshDatabase;

    private ?SocialUser $socialAtual = null;
    private bool $socialSimulado = false;

    private function google(string $email): void
    {
        $this->socialAtual = (new SocialUser())->map(['id' => '1', 'name' => 'Pessoa', 'email' => $email])->setRaw(['email_verified' => true]);
        if (! $this->socialSimulado) { // simula uma vez; cada chamada so troca quem o Google "devolve"
            $provedor = \Mockery::mock();
            $provedor->shouldReceive('user')->andReturnUsing(fn () => $this->socialAtual);
            Socialite::shouldReceive('driver')->with('google')->andReturn($provedor);
            $this->socialSimulado = true;
        }
    }

    /** conta como a versao ANTIGA gravava no Google: e-mail_verified_at se perdia (campo nao era preenchivel) */
    private function contaDaVersaoAntiga(string $email, ?string $papel): User
    {
        Rbac::sincronizar();
        $u = User::create(['name' => 'Equipe', 'email' => $email, 'password' => bcrypt(Str::random(40))]);
        $this->assertNull($u->fresh()->email_verified_at, 'a versao antiga deixava o e-mail como nao verificado');
        if ($papel) {
            $u->syncRoles([$papel]);
        }

        return $u->fresh();
    }

    private function autorizar(string $email, string $papel): void
    {
        AuthorizedUser::updateOrCreate(['email' => $email], ['role' => $papel, 'active' => true, 'is_demo' => false]);
    }

    // ---------- 4. papel so com e-mail verificado, sem trancar a equipe de hoje ----------

    public function test_atualizacao_do_banco_no_ar_nao_tranca_a_equipe_atual(): void
    {
        // banco da versao no ar: equipe criada pelo Google (sem verificacao) e com papel
        $dono = $this->contaDaVersaoAntiga('dono@clinica.test', 'dono');
        $tutora = $this->contaDaVersaoAntiga('tutora@clinica.test', 'tutor');
        $estagiaria = $this->contaDaVersaoAntiga('estagiaria@clinica.test', 'estagiario');
        $this->autorizar('dono@clinica.test', 'dono');
        $this->autorizar('tutora@clinica.test', 'tutor');
        $this->autorizar('estagiaria@clinica.test', 'estagiario');
        $semPapel = $this->contaDaVersaoAntiga('visitante@clinica.test', null);

        $this->seed(); // o deploy roda o seeder

        // 1) ninguem perdeu o papel que ja tinha
        $this->assertSame(['dono'], $dono->fresh()->getRoleNames()->all());
        $this->assertSame(['tutor'], $tutora->fresh()->getRoleNames()->all());
        $this->assertSame(['estagiario'], $estagiaria->fresh()->getRoleNames()->all());
        $this->assertSame([], $semPapel->fresh()->getRoleNames()->all());

        // 2) e todos entram: o Google confirma o e-mail e a conta passa a ser verificada
        foreach (['dono@clinica.test' => 'paciente.index', 'tutora@clinica.test' => 'paciente.index', 'estagiaria@clinica.test' => 'paciente.index'] as $email => $rota) {
            $this->flushSession();
            $this->google($email);
            $this->get('/auth/google/callback')->assertRedirect(route($rota));
            $u = User::where('email', $email)->first();
            $this->assertNotNull($u->email_verified_at, $email);
            $this->get('/paciente')->assertOk();
            auth()->logout();
        }
        $this->assertSame(['dono'], $dono->fresh()->getRoleNames()->all());
        $this->assertTrue($dono->fresh()->can('admin'));
    }

    public function test_conta_antiga_nao_verificada_nao_herda_o_papel_quando_o_email_e_autorizado(): void
    {
        Rbac::sincronizar();
        $dono = User::factory()->create(['email' => 'dono@clinica.test']);
        $dono->syncRoles(['dono']);
        // alguem criou antes uma conta com o e-mail da futura tutora, com senha que so ele sabe
        $invasor = User::factory()->create(['email' => 'prof@clinica.test', 'password' => Hash::make('SenhaDoInvasor#1'), 'email_verified_at' => null]);

        $this->actingAs($dono)->post('/paciente/usuarios', ['email' => 'Prof@Clinica.test', 'role' => 'tutor']);
        $this->flushSession();
        auth()->logout();
        $this->assertSame([], $invasor->fresh()->getRoleNames()->all());
        $this->post('/login', ['email' => 'prof@clinica.test', 'password' => 'SenhaDoInvasor#1']);
        $this->get('/paciente')->assertForbidden(); // entra, mas sem acesso a nada

        // o seeder tambem nao da
        $this->seed();
        $this->assertSame([], $invasor->fresh()->getRoleNames()->all());

        // a pessoa de verdade entra pelo Google: assume a conta, a senha do invasor morre e ganha o papel
        $this->flushSession();
        auth()->logout();
        $this->google('prof@clinica.test');
        $this->get('/auth/google/callback')->assertRedirect(route('paciente.index'));
        $this->assertSame(['tutor'], $invasor->fresh()->getRoleNames()->all());
        $this->assertNotNull($invasor->fresh()->email_verified_at);
        $this->assertFalse(Hash::check('SenhaDoInvasor#1', $invasor->fresh()->password));
        auth()->logout();
        $this->flushSession();
        $this->post('/login', ['email' => 'prof@clinica.test', 'password' => 'SenhaDoInvasor#1'])->assertSessionHasErrors('email');
    }

    public function test_conta_assumida_perde_a_senha_e_as_sessoes_antigas_mas_mantem_o_2fa(): void
    {
        // o 2FA fica: contas legitimas criadas pelo Google (que a versao antiga deixava "nao verificadas") podem te-lo
        $u = User::factory()->create(['email' => 'prof@clinica.test', 'password' => Hash::make('SenhaDoInvasor#1'), 'email_verified_at' => null]);
        $u->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();
        $this->autorizar('prof@clinica.test', 'tutor');
        \Illuminate\Support\Facades\DB::table('sessions')->insert(['id' => 'velha', 'user_id' => $u->id, 'payload' => 'x', 'last_activity' => time()]);

        $this->google('prof@clinica.test');
        $this->get('/auth/google/callback')->assertRedirect(route('two-factor.login'));

        $this->assertNotNull($u->fresh()->two_factor_secret);
        $this->assertFalse(Hash::check('SenhaDoInvasor#1', $u->fresh()->password));
        $this->assertSame(0, \Illuminate\Support\Facades\DB::table('sessions')->where('user_id', $u->id)->count());
    }

    public function test_esqueci_a_senha_prova_o_email_e_o_membro_real_nao_verificado_entra(): void
    {
        $membro = User::factory()->create(['email' => 'membro@clinica.test', 'password' => Hash::make('SenhaAntiga#1x'), 'email_verified_at' => null]);
        $this->autorizar('membro@clinica.test', 'estagiario');
        Rbac::sincronizar();
        $this->assertSame([], $membro->fresh()->getRoleNames()->all());

        $token = Password::broker()->createToken($membro);
        $this->post('/reset-password', [
            'token' => $token, 'email' => 'membro@clinica.test',
            'password' => 'NovaSenha#2026xyz', 'password_confirmation' => 'NovaSenha#2026xyz',
        ])->assertSessionHasNoErrors();

        $this->assertNotNull($membro->fresh()->email_verified_at);
        $this->assertSame(['estagiario'], $membro->fresh()->getRoleNames()->all());
        $this->assertTrue(Hash::check('NovaSenha#2026xyz', $membro->fresh()->password));
    }

    public function test_papel_nao_concedido_fica_no_log(): void
    {
        Log::spy();
        $u = User::factory()->create(['email' => 'nv@clinica.test', 'email_verified_at' => null]);
        $this->autorizar('nv@clinica.test', 'tutor');
        $this->seed();
        $this->assertSame([], $u->fresh()->getRoleNames()->all());
        Log::shouldHaveReceived('notice')->withArgs(fn ($m, $c = []) => str_contains($m, 'nao verificado') && ($c['user_id'] ?? null) === $u->id)->atLeast()->once();
    }

    // ---------- 5. trocar a senha encerra as outras sessoes ----------

    public function test_trocar_a_senha_encerra_as_outras_sessoes_e_mantem_a_atual(): void
    {
        $u = User::factory()->create(['email' => 'u@clinica.test', 'password' => Hash::make('Senha#Forte2026')]);
        $this->post('/login', ['email' => 'u@clinica.test', 'password' => 'Senha#Forte2026']);
        $outraSessao = session()->all(); // "outro navegador" com a sessao de antes da troca
        $this->get('/seguranca')->assertOk();

        $this->putJson('/user/password', [
            'current_password' => 'Senha#Forte2026', 'password' => 'Outra#Senha2026xy', 'password_confirmation' => 'Outra#Senha2026xy',
        ])->assertOk();

        $this->get('/seguranca')->assertOk(); // quem trocou continua logado

        $this->flushSession();
        \Illuminate\Support\Facades\Auth::forgetGuards(); // "outro navegador": nada da requisicao anterior fica na memoria
        $this->withSession($outraSessao)->get('/seguranca')->assertRedirect('/login'); // a outra caiu

        // controle positivo: sem trocar a senha, a mesma sessao antiga continuaria valendo
        $this->flushSession();
        \Illuminate\Support\Facades\Auth::forgetGuards();
        $this->withSession(array_merge($outraSessao, ['password_hash_web' => $u->fresh()->getAuthPassword()]))->get('/seguranca')->assertOk();
    }

    // ---------- 6. Google e 2FA ----------

    public function test_google_pede_o_codigo_do_2fa_quando_ele_esta_ativo(): void
    {
        $u = $this->contaDaVersaoAntiga('dono@clinica.test', 'dono');
        $this->autorizar('dono@clinica.test', 'dono');
        $u->forceFill(['two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'), 'two_factor_recovery_codes' => encrypt('[]'), 'two_factor_confirmed_at' => now()])->save();

        $this->google('dono@clinica.test');
        $r = $this->get('/auth/google/callback');
        $r->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $this->get('/paciente')->assertRedirect('/login');
        $this->assertEmpty(collect($r->headers->getCookies())->filter(fn ($c) => str_starts_with($c->getName(), 'remember_')));

        // so com o codigo entra
        $this->post('/two-factor-challenge', ['code' => (new Google2FA())->getCurrentOtp('JBSWY3DPEHPK3PXP')])->assertRedirect('/paciente');
        $this->assertAuthenticatedAs($u);
    }

    public function test_google_nunca_grava_lembrar_de_mim(): void
    {
        $this->contaDaVersaoAntiga('dono@clinica.test', 'dono');
        $this->autorizar('dono@clinica.test', 'dono');
        $this->google('dono@clinica.test');
        $r = $this->get('/auth/google/callback');
        $r->assertRedirect(route('paciente.index'));
        $this->assertAuthenticated();
        $this->assertEmpty(collect($r->headers->getCookies())->filter(fn ($c) => str_starts_with($c->getName(), 'remember_')));
    }

    // ---------- 7. auditoria de abertura, ids numericos ----------

    private function paciente(string $nome = 'Real', bool $demo = false): Patient
    {
        return Patient::create([
            'name' => $nome, 'email' => 'p@clinica.test', 'birth_date' => '1990-01-01', 'telephone' => '0', 'rg' => '0', 'cpf' => uniqid(),
            'address' => 'x', 'Complement' => 'x', 'house_number' => '1', 'city' => 'x', 'district' => 'x',
            'time_service' => 'x', 'consultation' => 'x', 'is_demo' => $demo,
        ]);
    }

    private function equipe(string $papel, string $email): User
    {
        Rbac::sincronizar();
        $u = User::factory()->create(['email' => $email]);
        $u->syncRoles([$papel]);

        return $u->fresh();
    }

    public function test_abrir_prontuario_e_ficha_fica_na_auditoria(): void
    {
        $p = $this->paciente();
        $u = $this->equipe('estagiario', 'e@clinica.test');
        $tutor = $this->equipe('tutor', 't@clinica.test');

        $this->actingAs($u)->get("/paciente/view/{$p->id}")->assertOk();
        $this->actingAs($tutor)->get("/paciente/edit/{$p->id}")->assertOk();

        $this->assertSame(1, AuditLog::where('action', 'paciente.visualizar')->where('user_email', 'e@clinica.test')->where('subject_id', $p->id)->count());
        $this->assertSame(1, AuditLog::where('action', 'paciente.abrir.edicao')->where('user_email', 't@clinica.test')->where('subject_id', $p->id)->count());
    }

    public function test_visita_da_demonstracao_nao_enche_a_trilha(): void
    {
        $f = $this->paciente('Ficticio', true);
        Rbac::sincronizar();
        $demo = User::factory()->create(['email' => 'admin@demo.com']);
        $demo->syncRoles(['demo']);
        $antes = AuditLog::withoutGlobalScopes()->count();
        $this->actingAs($demo)->get("/paciente/view/{$f->id}")->assertOk();
        $this->assertSame($antes, AuditLog::withoutGlobalScopes()->count());
    }

    public function test_id_que_nao_e_numero_da_404_em_todas_as_rotas(): void
    {
        $dono = $this->equipe('dono', 'd@clinica.test');
        foreach (['view', 'edit', 'generatePdf', 'historico'] as $r) {
            $this->actingAs($dono)->get("/paciente/{$r}/abc")->assertNotFound();
            $this->actingAs($dono)->get("/paciente/{$r}/1%20or%201=1")->assertNotFound();
        }
        $this->actingAs($dono)->delete('/paciente/abc')->assertNotFound();
        $this->actingAs($dono)->put('/paciente/restaurar/abc')->assertNotFound();
    }

    // ---------- 8. quebras que a suite nao pegava ----------

    public function test_tutor_nao_ve_a_auditoria_de_todos(): void
    {
        $tutor = $this->equipe('tutor', 't@clinica.test');
        $outro = $this->equipe('tutor', 'outro.tutor@clinica.test');
        AuthorizedUser::create(['email' => 'meu.estagiario@clinica.test', 'role' => 'estagiario', 'active' => true, 'is_demo' => false, 'invited_by' => $tutor->id]);
        AuthorizedUser::create(['email' => 'estagiario.do.outro@clinica.test', 'role' => 'estagiario', 'active' => true, 'is_demo' => false, 'invited_by' => $outro->id]);
        foreach (['t@clinica.test', 'meu.estagiario@clinica.test', 'outro.tutor@clinica.test', 'estagiario.do.outro@clinica.test', 'dono@clinica.test'] as $e) {
            AuditLog::create(['user_email' => $e, 'action' => 'acao.de.'.$e, 'is_demo' => false]);
        }

        $corpo = $this->actingAs($tutor)->get('/paciente/auditoria')->assertOk()->getContent();

        $this->assertStringContainsString('acao.de.t@clinica.test', $corpo);
        $this->assertStringContainsString('acao.de.meu.estagiario@clinica.test', $corpo);
        $this->assertStringNotContainsString('outro.tutor@clinica.test', $corpo);
        $this->assertStringNotContainsString('estagiario.do.outro@clinica.test', $corpo);
        $this->assertStringNotContainsString('dono@clinica.test', $corpo);

        // controle positivo: o dono ve tudo
        $this->flushSession();
        $dono = $this->equipe('dono', 'dono@clinica.test');
        $this->actingAs($dono)->get('/paciente/auditoria')->assertSee('acao.de.outro.tutor@clinica.test');
    }

    private const XSS = '<script>alert(1)</script><img src=x onerror=a>'; // cabe em colunas de 50

    public function test_texto_do_paciente_e_escapado_nas_telas_da_equipe(): void
    {
        $p = Patient::create([
            'name' => self::XSS, 'email' => 'p@clinica.test', 'birth_date' => '1990-01-01', 'telephone' => self::XSS, 'rg' => self::XSS, 'cpf' => '1',
            'address' => self::XSS, 'Complement' => self::XSS, 'house_number' => '1', 'city' => self::XSS, 'district' => self::XSS,
            'time_service' => self::XSS, 'consultation' => self::XSS, 'name_father' => self::XSS, 'is_demo' => false,
        ]);
        $p->atendimentos()->create(['data_hora' => now(), 'profissional' => self::XSS, 'anotacoes' => self::XSS]);
        $arq = Patient::create(array_merge($p->only(['birth_date', 'telephone', 'rg', 'address', 'Complement', 'house_number', 'city', 'district', 'time_service', 'consultation']), ['name' => self::XSS, 'cpf' => '2']));
        $arq->delete();
        $dono = $this->equipe('dono', 'd@clinica.test');

        foreach (['/paciente', "/paciente/view/{$p->id}", "/paciente/edit/{$p->id}", '/paciente/arquivados'] as $url) {
            $corpo = $this->actingAs($dono)->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('<script>alert(1)', $corpo, $url);
            $this->assertStringNotContainsString('<img src=x onerror', $corpo, $url);
        }
        // controle positivo: o texto aparece, so que escapado
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $this->actingAs($dono)->get("/paciente/view/{$p->id}")->getContent());
    }

    public function test_texto_do_paciente_e_escapado_nos_pdfs_e_nos_emails(): void
    {
        $p = Patient::create([
            'name' => self::XSS, 'email' => 'p@clinica.test', 'birth_date' => '1990-01-01', 'telephone' => self::XSS, 'rg' => self::XSS, 'cpf' => '1',
            'address' => self::XSS, 'Complement' => self::XSS, 'house_number' => self::XSS, 'city' => self::XSS, 'district' => self::XSS,
            'time_service' => self::XSS, 'consultation' => self::XSS, 'name_father' => self::XSS, 'address_father' => self::XSS, 'city_father' => self::XSS,
        ]);
        $p->atendimentos()->create(['data_hora' => now(), 'profissional' => self::XSS, 'anotacoes' => self::XSS]);

        $htmls = [
            view('pdf.dicePatient', ['data' => $p])->render(),
            view('pdf.historico', ['patient' => $p, 'atendimentos' => $p->atendimentos()->get()])->render(),
            view('emails.confirmacao', ['p' => $p])->render(),
            view('emails.admin-novo', ['p' => $p])->render(),
        ];
        foreach ($htmls as $i => $html) {
            $this->assertStringNotContainsString('<script>alert(1)', $html, "documento {$i}");
            $this->assertStringNotContainsString('<img src=x onerror', $html, "documento {$i}");
            $this->assertStringContainsString('&lt;script&gt;', $html, "documento {$i}");
        }
    }

    public function test_formulario_publico_nao_deixa_forcar_is_demo_nem_id(): void
    {
        config(['clinica.guardar_cadastro' => true]);
        $this->post('/paciente/store', [
            'consentimento' => '1', 'is_demo' => '1', 'id' => 999, 'deleted_at' => '2020-01-01',
            'name' => 'Pessoa', 'email' => 'a@b.test', 'birth_date' => '1990-01-01', 'telephone' => '1', 'rg' => '1', 'cpf' => '9',
            'address' => 'x', 'Complement' => 'x', 'house_number' => '1', 'city' => 'x', 'district' => 'x', 'time_service' => 'x', 'consultation' => 'x',
        ])->assertSessionHasNoErrors();

        $p = Patient::withoutGlobalScopes()->withTrashed()->where('cpf', '9')->first();
        $this->assertNotNull($p);
        $this->assertFalse((bool) $p->is_demo, 'cadastro de fora nunca vira ficticio');
        $this->assertNotSame(999, $p->id);
        $this->assertNull($p->deleted_at);

        // e a demonstracao nao enxerga esse cadastro real
        Rbac::sincronizar();
        $demo = User::factory()->create(['email' => 'admin@demo.com']);
        $demo->syncRoles(['demo']);
        $this->actingAs($demo)->get('/paciente')->assertOk()->assertDontSee('Pessoa');
    }
}
