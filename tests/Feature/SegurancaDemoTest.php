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
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Um teste para cada achado da auditoria de seguranca. A conta de demonstracao nunca
 * enxerga dado real nem vira conta real; a equipe real nunca enxerga dado ficticio.
 */
class SegurancaDemoTest extends TestCase
{
    use RefreshDatabase;

    private User $demo;
    private User $dono;

    protected function setUp(): void
    {
        parent::setUp();
        Rbac::sincronizar();
        $this->demo = User::factory()->create(['email' => 'admin@demo.com', 'password' => Hash::make('senha1234')]);
        $this->demo->syncRoles(['demo']);
        $this->dono = $this->usuario('dono', 'dono@clinica.test');
        AuthorizedUser::create(['email' => 'dono@clinica.test', 'role' => 'dono', 'active' => true, 'is_demo' => false]);
    }

    private function usuario(string $papel, string $email): User
    {
        $u = User::factory()->create(['email' => $email, 'password' => Hash::make('Senha#Forte2026')]);
        $u->syncRoles([$papel]);

        return $u->fresh();
    }

    private function paciente(string $nome, bool $demo, string $cpf): Patient
    {
        return Patient::create([
            'name' => $nome, 'email' => 'p@clinica.test', 'birth_date' => '1990-01-01', 'telephone' => '0', 'rg' => '0', 'cpf' => $cpf,
            'address' => 'x', 'Complement' => 'x', 'house_number' => '1', 'city' => 'x', 'district' => 'x',
            'time_service' => 'x', 'consultation' => 'x', 'is_demo' => $demo,
        ]);
    }

    private function google(string $email, array $cru = ['email_verified' => true]): void
    {
        $u = (new SocialUser())->map(['id' => '1', 'name' => 'Pessoa Google', 'email' => $email])->setRaw($cru);
        $provedor = \Mockery::mock();
        $provedor->shouldReceive('user')->andReturn($u);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provedor);
    }

    // ---------- 1. Google e seeder: papel so com linha real ----------

    public function test_google_com_o_email_da_demo_e_recusado(): void
    {
        $this->google('Admin@Demo.com');
        $this->get('/auth/google/callback')->assertRedirect('/login');
        $this->assertGuest();
        $this->assertSame(['demo'], $this->demo->fresh()->getRoleNames()->all());
    }

    #[DataProvider('emailsFicticios')]
    public function test_google_com_email_ficticio_da_equipe_demo_nao_ganha_papel(string $email): void
    {
        $this->seed();
        $this->assertTrue(AuthorizedUser::where('email', 'tutora.demo@example.com')->where('is_demo', true)->exists());

        $this->google($email);
        $this->get('/auth/google/callback')->assertRedirect(route('paciente.homeScreen'));

        $u = User::whereRaw('lower(email) = ?', [strtolower($email)])->first();
        $this->assertNotNull($u);
        $this->assertSame([], $u->getRoleNames()->all());
        $this->assertCount(0, $u->getAllPermissions());
        $this->actingAs($u)->get('/paciente')->assertForbidden();
    }

    public static function emailsFicticios(): array
    {
        return [
            'tutora' => ['tutora.demo@example.com'],
            'estagiaria' => ['estagiaria.demo@example.com'],
            'maiusculas' => ['Tutora.Demo@Example.com'],
        ];
    }

    public function test_linha_ficticia_nunca_concede_papel_mesmo_com_email_qualquer(): void
    {
        AuthorizedUser::create(['email' => 'alguem@gmail.test', 'role' => 'tutor', 'active' => true, 'is_demo' => true]);
        $this->google('alguem@gmail.test');
        $this->get('/auth/google/callback');
        $this->assertSame([], User::where('email', 'alguem@gmail.test')->first()->getRoleNames()->all());
    }

    public function test_google_com_email_real_autorizado_recebe_o_papel(): void
    {
        AuthorizedUser::create(['email' => 'tutor@clinica.test', 'role' => 'tutor', 'active' => true, 'is_demo' => false]);
        $this->google('Tutor@Clinica.test');
        $this->get('/auth/google/callback')->assertRedirect(route('paciente.index'));
        $this->assertSame(['tutor'], User::where('email', 'tutor@clinica.test')->first()->getRoleNames()->all());
    }

    public function test_google_com_email_nao_verificado_e_recusado(): void
    {
        AuthorizedUser::create(['email' => 'tutor@clinica.test', 'role' => 'tutor', 'active' => true, 'is_demo' => false]);
        $this->google('tutor@clinica.test', ['email_verified' => false]);
        $this->get('/auth/google/callback')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_seeder_usa_example_com_e_tira_o_acesso_das_linhas_antigas(): void
    {
        // estado antigo: equipe ficticia em @exemplo.com, com conta e papel
        AuthorizedUser::create(['email' => 'tutora.demo@exemplo.com', 'role' => 'tutor', 'active' => true, 'is_demo' => true]);
        AuthorizedUser::create(['email' => 'estagiaria.demo@exemplo.com', 'role' => 'estagiario', 'active' => true, 'is_demo' => true]);
        $velha = $this->usuario('tutor', 'Tutora.Demo@exemplo.com');
        Log::spy();

        $this->seed();

        $this->assertSame(0, AuthorizedUser::whereRaw("lower(email) like '%@exemplo.com'")->count());
        $this->assertSame(0, Patient::whereRaw("lower(email) like '%@exemplo.com'")->count());
        $this->assertSame([], $velha->fresh()->getRoleNames()->all());
        $this->assertTrue(AuthorizedUser::where('email', 'tutora.demo@example.com')->where('is_demo', true)->exists());
        Log::shouldHaveReceived('warning')->withArgs(fn ($msg, $ctx = []) => $msg === 'Usuario perdeu acesso' && ($ctx['user_id'] ?? null) === $velha->id)->once();
    }

    public function test_seeder_compara_email_sem_diferenciar_maiusculas(): void
    {
        AuthorizedUser::create(['email' => 'tutor@clinica.test', 'role' => 'tutor', 'active' => true, 'is_demo' => false]);
        $autorizado = $this->usuario('tutor', 'TUTOR@Clinica.test'); // conta guardada com maiusculas
        $solto = $this->usuario('dono', 'SOLTO@Clinica.test');

        $this->seed();

        $this->assertSame(['tutor'], $autorizado->fresh()->getRoleNames()->all());
        $this->assertSame([], $solto->fresh()->getRoleNames()->all());
    }

    public function test_seeder_nao_toca_paciente_real_com_o_mesmo_cpf_do_ficticio(): void
    {
        $real = $this->paciente('Paciente Real Intocavel', false, '111.222.333-44');

        $this->seed();

        $this->assertSame('Paciente Real Intocavel', $real->fresh()->name);
        $this->assertFalse((bool) $real->fresh()->is_demo);
        $this->assertSame(1, Patient::where('cpf', '111.222.333-44')->where('is_demo', true)->count());
        // o historico de demonstracao foi para o ficticio, nunca para o real
        $this->assertSame(0, $real->atendimentos()->count());
    }

    public function test_seeder_so_da_papel_a_linha_real_ativa(): void
    {
        $this->seed();
        $this->assertSame(['demo'], $this->demo->fresh()->getRoleNames()->all());
        $this->assertFalse($this->demo->fresh()->can('admin'));
    }

    // ---------- 2. Proxy ----------

    public function test_cabecalho_x_forwarded_host_nao_muda_o_host(): void
    {
        Route::get('/_host', fn () => request()->getHost() . '|' . (request()->isSecure() ? 'https' : 'http'));

        $r = $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])
            ->withHeaders(['X-Forwarded-Host' => 'malicioso.test', 'X-Forwarded-Proto' => 'https'])
            ->get('/_host');

        $this->assertSame('localhost|https', $r->getContent()); // o host nao muda; o https do proxy continua valendo
    }

    // ---------- 3. Isolamento nos dois sentidos (escopo direto) ----------

    public function test_escopo_nos_dois_sentidos_em_todos_os_modelos(): void
    {
        $real = $this->paciente('Real', false, 'r1');
        $fic = $this->paciente('Ficticio', true, 'f1');
        AuthorizedUser::create(['email' => 'real@clinica.test', 'role' => 'tutor', 'active' => true, 'is_demo' => false]);
        AuthorizedUser::create(['email' => 'fic@example.com', 'role' => 'tutor', 'active' => true, 'is_demo' => true]);
        AuditLog::create(['user_email' => 'real@clinica.test', 'action' => 'x', 'is_demo' => false]);
        AuditLog::create(['user_email' => 'fic@example.com', 'action' => 'x', 'is_demo' => true]);

        // visitante sem login (cadastro publico, console): sem filtro
        $this->assertSame(2, Patient::count());

        $this->actingAs($this->demo);
        $this->assertSame([$fic->id], Patient::pluck('id')->all());
        $this->assertSame(['fic@example.com'], AuthorizedUser::pluck('email')->all());
        $this->assertSame(['fic@example.com'], AuditLog::pluck('user_email')->all());

        $this->actingAs($this->dono);
        $this->assertSame([$real->id], Patient::pluck('id')->all());
        $this->assertFalse(AuthorizedUser::where('is_demo', true)->exists());
        $this->assertFalse(AuditLog::where('is_demo', true)->exists());
        $this->assertTrue(AuthorizedUser::where('email', 'real@clinica.test')->exists()); // controle: o real aparece
    }

    public function test_equipe_real_nao_ve_ficticio_nas_telas_e_o_dono_ve_o_real(): void
    {
        $this->paciente('Maria Real Da Clinica', false, 'r1');
        $this->paciente('Fulano Ficticio Demo', true, 'f1');
        AuditLog::create(['user_email' => 'fic@example.com', 'action' => 'acao.ficticia', 'is_demo' => true]);

        $corpo = $this->actingAs($this->dono)->get('/paciente')->assertOk()->getContent();
        $this->assertStringContainsString('Maria Real Da Clinica', $corpo); // controle positivo
        $this->assertStringNotContainsString('Fulano Ficticio Demo', $corpo);
        $this->actingAs($this->dono)->get('/paciente/auditoria')->assertOk()->assertDontSee('fic@example.com');

        $corpoDemo = $this->actingAs($this->demo)->get('/paciente')->assertOk()->getContent();
        $this->assertStringContainsString('Fulano Ficticio Demo', $corpoDemo);
        $this->assertStringNotContainsString('Maria Real Da Clinica', $corpoDemo);
    }

    public function test_equipe_real_recebe_404_no_pdf_de_paciente_ficticio(): void
    {
        $fic = $this->paciente('Ficticio', true, 'f1');
        $this->actingAs($this->dono)->get("/paciente/generatePdf/{$fic->id}")->assertNotFound();
        $this->actingAs($this->dono)->get("/paciente/historico/{$fic->id}")->assertNotFound();
    }

    // ---------- PDFs: 404 para a demo, controle positivo para o dono ----------

    public function test_demo_recebe_404_nos_pdfs_de_paciente_real(): void
    {
        $real = $this->paciente('Real', false, 'r1');
        $this->actingAs($this->demo)->get("/paciente/generatePdf/{$real->id}")->assertNotFound();
        $this->actingAs($this->demo)->get("/paciente/historico/{$real->id}")->assertNotFound();
    }

    public function test_demo_recebe_404_nos_pdfs_de_paciente_real_arquivado(): void
    {
        $real = $this->paciente('Real Arquivado', false, 'r1');
        $real->delete();
        $this->actingAs($this->demo)->get("/paciente/generatePdf/{$real->id}")->assertNotFound();
        $this->actingAs($this->demo)->get("/paciente/historico/{$real->id}")->assertNotFound();
        $this->actingAs($this->demo)->get('/paciente/arquivados')->assertOk()->assertDontSee('Real Arquivado');
    }

    public function test_dono_gera_os_pdfs_do_real_inclusive_arquivado(): void
    {
        $real = $this->paciente('Real', false, 'r1');
        $arq = $this->paciente('Arquivado', false, 'r2');
        $arq->delete();
        foreach ([$real, $arq] as $p) {
            $this->actingAs($this->dono)->get("/paciente/generatePdf/{$p->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->actingAs($this->dono)->get("/paciente/historico/{$p->id}")->assertOk()->assertHeader('content-type', 'application/pdf');
        }
    }

    public function test_pdfs_tem_limite_de_pedidos(): void
    {
        $p = $this->paciente('Real', false, 'r1');
        $this->actingAs($this->dono);
        for ($i = 0; $i < 20; $i++) {
            $this->get("/paciente/historico/{$p->id}")->assertOk();
        }
        $this->get("/paciente/historico/{$p->id}")->assertStatus(429);
        $this->get("/paciente/generatePdf/{$p->id}")->assertStatus(429); // o limite e do usuario, nos dois PDFs
    }

    // ---------- 5. Sem revelar contas ----------

    public function test_esqueci_a_senha_responde_igual_e_so_envia_para_conta_existente(): void
    {
        Notification::fake();
        $this->usuario('estagiario', 'existe@clinica.test');

        $a = $this->post('/forgot-password', ['email' => 'existe@clinica.test']);
        $b = $this->post('/forgot-password', ['email' => 'naoexiste@clinica.test']);

        $this->assertSame($a->getStatusCode(), $b->getStatusCode());
        $this->assertSame($a->headers->get('Location'), $b->headers->get('Location'));
        $a->assertSessionHas('status', trans('passwords.sent'));
        $b->assertSessionHas('status', trans('passwords.sent'));
        Notification::assertSentToTimes(User::where('email', 'existe@clinica.test')->first(), \Illuminate\Auth\Notifications\ResetPassword::class, 1);
        Notification::assertSentTimes(\Illuminate\Auth\Notifications\ResetPassword::class, 1);
    }

    public function test_esqueci_a_senha_tem_limite_por_ip(): void
    {
        RateLimiter::clear('esqueci-senha:127.0.0.1');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot-password', ['email' => "x{$i}@clinica.test"])->assertSessionHasNoErrors();
        }
        $this->post('/forgot-password', ['email' => 'x9@clinica.test'])->assertSessionHasErrors('email');
    }

    public function test_demo_nao_recebe_link_de_senha_nem_redefine(): void
    {
        Notification::fake();
        $this->post('/forgot-password', ['email' => 'admin@demo.com'])->assertSessionHas('status', trans('passwords.sent'));
        Notification::assertNothingSent();

        // mesmo com um token valido nas maos, a senha publica nao muda
        $token = Password::broker()->createToken($this->demo);
        $this->post('/reset-password', [
            'token' => $token, 'email' => 'admin@demo.com',
            'password' => 'Outra#Senha2026x', 'password_confirmation' => 'Outra#Senha2026x',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('senha1234', $this->demo->fresh()->password));
    }

    public function test_redefinir_com_email_inexistente_da_a_mesma_mensagem_do_link_invalido(): void
    {
        $existe = $this->usuario('estagiario', 'existe@clinica.test');
        $dados = ['password' => 'Outra#Senha2026x', 'password_confirmation' => 'Outra#Senha2026x'];

        $a = $this->post('/reset-password', $dados + ['token' => 'invalido', 'email' => 'existe@clinica.test']);
        $b = $this->post('/reset-password', $dados + ['token' => 'invalido', 'email' => 'nao@clinica.test']);

        $a->assertSessionHasErrors(['email' => trans('passwords.token')]);
        $b->assertSessionHasErrors(['email' => trans('passwords.token')]);
        $this->assertTrue(Hash::check('Senha#Forte2026', $existe->fresh()->password));
    }

    public function test_login_com_email_inexistente_da_o_mesmo_erro_em_portugues(): void
    {
        $this->usuario('estagiario', 'existe@clinica.test');
        $a = $this->post('/login', ['email' => 'existe@clinica.test', 'password' => 'errada']);
        $b = $this->post('/login', ['email' => 'nao@clinica.test', 'password' => 'errada']);

        $a->assertSessionHasErrors(['email' => trans('auth.failed')]);
        $b->assertSessionHasErrors(['email' => trans('auth.failed')]);
        $this->assertSame('E-mail ou senha incorretos.', trans('auth.failed'));
    }

    public function test_login_com_email_inexistente_leva_tempo_parecido(): void
    {
        $this->usuario('estagiario', 'existe@clinica.test');
        $this->post('/login', ['email' => 'aquecer@clinica.test', 'password' => 'x']); // aquece o hash falso

        $medir = function (string $email): float {
            RateLimiter::clear('login');
            $melhor = INF;
            foreach (range(1, 3) as $i) {
                $t = hrtime(true);
                $this->post('/login', ['email' => $email, 'password' => 'errada']);
                $melhor = min($melhor, (hrtime(true) - $t) / 1e6);
            }

            return $melhor;
        };
        $existe = $medir('existe@clinica.test');
        $falta = $medir('nao.existe@clinica.test');

        // sem a conta falsa, o inexistente seria dezenas de vezes mais rapido
        $this->assertGreaterThan($existe * 0.5, $falta, "existe={$existe}ms inexistente={$falta}ms");
    }

    public function test_login_tem_limite_por_ip_mesmo_trocando_de_email(): void
    {
        $r = null;
        for ($i = 0; $i < 21; $i++) {
            $r = $this->post('/login', ['email' => "u{$i}@clinica.test", 'password' => 'x']);
        }
        $r->assertStatus(429);
    }

    // ---------- 6. Demo nao envia o formulario publico ----------

    public function test_demo_nao_envia_o_formulario_publico(): void
    {
        $r = $this->actingAs($this->demo)->from('/form')->post('/paciente/store', [
            'name' => 'Cadastro Pela Demo', 'email' => 'a@b.test', 'consentimento' => '1',
        ]);
        $r->assertRedirect('/form');
        $this->assertStringContainsString('saia da demonstração', session('paciente'));
        $this->assertSame(0, Patient::withoutGlobalScopes()->where('name', 'Cadastro Pela Demo')->count());
    }

    // ---------- 7. Baixos ----------

    public function test_busca_com_lista_nao_da_erro_500(): void
    {
        $this->paciente('Maria', false, 'r1');
        $this->actingAs($this->dono)->get('/paciente?search[]=a')->assertOk();
        $this->actingAs($this->dono)->get('/paciente?search[a]=b')->assertOk();
        $this->actingAs($this->dono)->get('/paciente?search=Mar')->assertOk()->assertSee('Maria');
    }

    public function test_google_por_cima_da_sessao_demo_troca_de_sessao_limpa(): void
    {
        AuthorizedUser::create(['email' => 'tutor@clinica.test', 'role' => 'tutor', 'active' => true, 'is_demo' => false]);
        $this->google('tutor@clinica.test');

        $this->withSession(['visto_na_demo' => 'sim'])->actingAs($this->demo)->get('/auth/google/callback');

        $this->assertAuthenticatedAs(User::where('email', 'tutor@clinica.test')->first());
        $this->assertNull(session('visto_na_demo'));
    }

    public function test_tutor_nao_rebaixa_nem_altera_outro_tutor(): void
    {
        $a = $this->usuario('tutor', 'a@clinica.test');
        $b = $this->usuario('tutor', 'b@clinica.test');
        AuthorizedUser::create(['email' => 'a@clinica.test', 'role' => 'tutor', 'active' => true, 'is_demo' => false]);
        AuthorizedUser::create(['email' => 'b@clinica.test', 'role' => 'tutor', 'active' => true, 'is_demo' => false, 'invited_by' => $this->dono->id]);
        AuthorizedUser::create(['email' => 'e-do-b@clinica.test', 'role' => 'estagiario', 'active' => true, 'is_demo' => false, 'invited_by' => $b->id]);

        $this->actingAs($a)->post('/paciente/usuarios', ['email' => 'b@clinica.test', 'role' => 'estagiario']);
        $this->actingAs($a)->post('/paciente/usuarios', ['email' => 'e-do-b@clinica.test', 'role' => 'estagiario']);

        $this->assertSame('tutor', AuthorizedUser::where('email', 'b@clinica.test')->value('role'));
        $this->assertSame(['tutor'], $b->fresh()->getRoleNames()->all());
        $this->assertSame($b->id, (int) AuthorizedUser::where('email', 'e-do-b@clinica.test')->value('invited_by'));
    }

    public function test_tutor_ainda_convida_e_reativa_o_proprio_estagiario(): void
    {
        $a = $this->usuario('tutor', 'a@clinica.test');
        $this->actingAs($a)->post('/paciente/usuarios', ['email' => 'Novo@Clinica.test', 'role' => 'tutor']);
        $linha = AuthorizedUser::where('email', 'novo@clinica.test')->first();
        $this->assertSame('estagiario', $linha->role); // tutor nao concede papel acima do seu
        $this->assertSame($a->id, (int) $linha->invited_by);

        $this->actingAs($a)->post('/paciente/usuarios', ['email' => 'novo@clinica.test', 'role' => 'estagiario'])->assertRedirect();
        $this->assertSame(1, AuthorizedUser::where('email', 'novo@clinica.test')->count());
    }

    public function test_dono_nao_muda_quem_convidou_ao_reconvidar(): void
    {
        $a = $this->usuario('tutor', 'a@clinica.test');
        AuthorizedUser::create(['email' => 'e@clinica.test', 'role' => 'estagiario', 'active' => true, 'is_demo' => false, 'invited_by' => $a->id]);
        $this->actingAs($this->dono)->post('/paciente/usuarios', ['email' => 'e@clinica.test', 'role' => 'tutor']);
        $this->assertSame($a->id, (int) AuthorizedUser::where('email', 'e@clinica.test')->value('invited_by'));
    }

    public function test_equipe_real_nao_autoriza_email_ficticio(): void
    {
        $this->actingAs($this->dono)->post('/paciente/usuarios', ['email' => 'qualquer@example.com', 'role' => 'tutor']);
        $this->assertFalse(AuthorizedUser::withoutGlobalScopes()->where('email', 'qualquer@example.com')->exists());
    }
}
