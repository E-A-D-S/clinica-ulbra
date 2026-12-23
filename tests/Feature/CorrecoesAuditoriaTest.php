<?php

namespace Tests\Feature;

use App\Models\Atendimento;
use App\Models\AuthorizedUser;
use App\Models\Patient;
use App\Models\User;
use App\Support\Acesso;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class CorrecoesAuditoriaTest extends TestCase
{
    use RefreshDatabase;

    private const SENSIVEIS = ['cpf' => '987.654.321-00', 'rg' => '12.345.678-9', 'consultation' => 'Motivo sigiloso inventado'];

    // ---------- 1. cadastro recusado e sessao ----------

    private function cadastroRecusado(): array
    {
        return self::SENSIVEIS + [
            'name' => 'Pessoa Inventada Recusada', 'email' => 'pessoa@clinica.test', 'birth_date' => 'nao-e-data',
            'telephone' => '(00) 90000-0000', 'address' => 'Rua Um', 'Complement' => 'x', 'house_number' => '1',
            'city' => 'Cidade', 'district' => 'Bairro', 'time_service' => '14:00', 'consentimento' => '1',
        ];
    }

    private function sessaoGravada(): string
    {
        return base64_decode((string) DB::table('sessions')->value('payload'));
    }

    public function test_cadastro_recusado_nao_leva_cpf_rg_nem_motivo_para_a_sessao(): void
    {
        config(['session.driver' => 'database']);

        $r = $this->from('/form')->post('/paciente/store', $this->cadastroRecusado())->assertRedirect('/form');

        $gravado = $this->sessaoGravada();
        $this->assertNotSame('', $gravado);
        foreach ([...array_values(self::SENSIVEIS), 'Pessoa Inventada Recusada'] as $texto) {
            $this->assertStringNotContainsString($texto, $gravado, 'sessao legivel no banco');
        }
        $aberto = decrypt($gravado);
        $this->assertStringContainsString('Pessoa Inventada Recusada', $aberto); // controle: o resto volta
        foreach (self::SENSIVEIS as $texto) {
            $this->assertStringNotContainsString($texto, $aberto, 'nem cifrado o dado sensivel fica na sessao');
        }

        $html = $this->withCookie(config('session.cookie'), $r->getCookie(config('session.cookie'))->getValue())
            ->get('/form')->assertOk()->getContent();
        $this->assertStringContainsString('value="Pessoa Inventada Recusada"', $html);
        $this->assertStringContainsString('Por segurança, preencha de novo o CPF, o RG e o motivo da consulta.', $html);
        foreach (self::SENSIVEIS as $texto) {
            $this->assertStringNotContainsString($texto, $html);
        }
    }

    public function test_primeira_conferencia_o_endereco_e_o_json_tambem_nao_devolvem(): void
    {
        // recusa ja na primeira conferencia (consentimento), com o dado no corpo e no endereco
        $dados = $this->cadastroRecusado();
        unset($dados['consentimento']);
        $this->from('/form')->post('/paciente/store?'.http_build_query(self::SENSIVEIS), $dados)->assertSessionHasErrors('consentimento');
        $this->assertSame([], array_intersect_key(session()->getOldInput(), self::SENSIVEIS));

        $this->flushSession();
        $this->from('/form')->call('POST', '/paciente/store', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_ACCEPT' => 'text/html'], json_encode($this->cadastroRecusado()))
            ->assertRedirect('/form');
        $this->assertSame('Pessoa Inventada Recusada', session()->getOldInput('name'));
        $this->assertSame([], array_intersect_key(session()->getOldInput(), self::SENSIVEIS));
    }

    public function test_sem_erro_a_frase_de_preencher_de_novo_nao_aparece(): void
    {
        $this->get('/form')->assertOk()->assertDontSee('preencha de novo')->assertDontSee('Preencha de novo');
        $this->from('/form')->post('/paciente/store', [])->assertSessionHasErrors()->assertSessionMissing('preencher_de_novo');
    }

    public function test_sessao_antiga_sem_cifra_so_pede_para_entrar_de_novo(): void
    {
        $this->assertTrue(config('session.encrypt'));
        config(['session.driver' => 'database']);
        Rbac::sincronizar();
        $dono = User::factory()->create();
        $dono->syncRoles(['dono']);
        $dados = serialize(['_token' => Str::random(40), Auth::guard('web')->getName() => $dono->id]);

        $grava = function (string $conteudo) {
            $id = Str::random(40);
            DB::table('sessions')->insert(['id' => $id, 'payload' => base64_encode($conteudo), 'last_activity' => time()]);

            return $id;
        };

        // como a versao no ar gravava (sem cifra): vira sessao vazia, sem erro 500
        $this->withCookie(config('session.cookie'), $grava($dados))->get('/paciente')->assertRedirect('/login');

        // controle: a mesma sessao cifrada continua valendo, entao o teste acima mede a cifra
        $this->app['session']->forgetDrivers();
        $this->app->forgetInstance('session.store');
        Auth::forgetGuards();
        $this->withCookie(config('session.cookie'), $grava(encrypt($dados)))->get('/paciente')->assertOk();
    }

    // ---------- 2. telas de senha sem codigo de outro site ----------

    public function test_telas_de_senha_e_codigo_sem_vlibras_nem_unsafe_eval(): void
    {
        Rbac::sincronizar();
        $conta = User::factory()->create();

        $visitas = [
            '/login' => fn () => $this->get('/login'),
            '/forgot-password' => fn () => $this->get('/forgot-password'),
            '/reset-password' => fn () => $this->get('/reset-password/qualquer?email=pessoa%40clinica.test'),
            '/two-factor-challenge' => fn () => $this->withSession(['login.id' => $conta->id])->get('/two-factor-challenge'),
            '/user/confirm-password' => fn () => $this->actingAs($conta)->get('/user/confirm-password'),
            '/seguranca' => fn () => $this->actingAs($conta)->get('/seguranca'),
        ];
        foreach ($visitas as $tela => $abrir) {
            $r = $abrir()->assertOk();
            $csp = (string) $r->headers->get('Content-Security-Policy');
            $this->assertStringNotContainsString('vlibras', strtolower($r->getContent()), $tela);
            $this->assertStringNotContainsString('vlibras', $csp, $tela);
            $this->assertStringNotContainsString("'unsafe-eval'", $csp, $tela);
            $this->assertStringContainsString("script-src 'self';", $csp, $tela);
        }
    }

    // ---------- 3. erro 500 com cabecalhos ----------

    public function test_erro_500_com_a_tabela_de_contas_fora_leva_csp_e_no_store(): void
    {
        Rbac::sincronizar();
        $dono = User::factory()->create();
        Schema::rename('users', 'users_fora');

        foreach (['/paciente', '/privacidade'] as $url) {
            Auth::forgetGuards();
            DB::beginTransaction(); // no PostgreSQL, a consulta que falha trava a transacao ate voltar ao ponto
            $r = $this->withSession([Auth::guard('web')->getName() => $dono->id])->get($url);
            $r->assertStatus(500);
            $this->assertStringContainsString("default-src 'self'", (string) $r->headers->get('Content-Security-Policy'), $url);
            $this->assertStringContainsString('no-store', (string) $r->headers->get('Cache-Control'), $url);
            $this->assertSame('DENY', $r->headers->get('X-Frame-Options'), $url);
            DB::rollBack();
        }
        // a tabela volta sozinha: o RefreshDatabase desfaz a transacao do teste
    }

    // ---------- 4. donos fora do codigo ----------

    private function contaVerificada(string $email): User
    {
        return User::factory()->create(['email' => $email, 'email_verified_at' => now()]);
    }

    /** banco como o seeder da versao no ar deixa: donos gravados na lista e nas contas */
    private function donoNoBanco(string $email): User
    {
        Rbac::sincronizar();
        AuthorizedUser::create(['email' => $email, 'role' => 'dono', 'active' => true, 'is_demo' => false]);
        $u = $this->contaVerificada($email);
        Acesso::aplicar($u, 'dono');

        return $u;
    }

    private function donosReais(): array
    {
        return AuthorizedUser::withoutGlobalScope('isola_demo')->where('role', 'dono')->where('is_demo', false)
            ->orderBy('email')->pluck('email')->all();
    }

    public function test_sem_a_variavel_o_dono_atual_continua_e_ninguem_novo_ganha(): void
    {
        config(['seguranca.donos' => '']);
        $dono = $this->donoNoBanco('dono@clinica.test');
        $solto = $this->contaVerificada('solto@clinica.test');

        $this->seed();
        $this->seed();

        $this->assertSame(['dono'], $dono->fresh()->getRoleNames()->all());
        $this->assertTrue($dono->fresh()->can('admin'));
        $this->assertSame(['dono@clinica.test'], $this->donosReais());
        $this->assertSame([], $solto->fresh()->getRoleNames()->all());
    }

    public function test_variavel_so_acrescenta_e_ignora_demo_ficticios_e_lixo(): void
    {
        $antigo = $this->donoNoBanco('dono@clinica.test');
        $novo = $this->contaVerificada('nova@clinica.test');
        config(['seguranca.donos' => ' "Nova@Clinica.test" ; admin@demo.com, tutora.demo@example.com nao-e-email ']);

        $this->assertSame(['nova@clinica.test'], Acesso::donosConfigurados());
        $this->seed();

        $this->assertSame(['dono@clinica.test', 'nova@clinica.test'], $this->donosReais());
        $this->assertSame(['dono'], $antigo->fresh()->getRoleNames()->all());
        $this->assertSame(['dono'], $novo->fresh()->getRoleNames()->all());
        $this->assertSame(['demo'], User::where('email', 'admin@demo.com')->first()->getRoleNames()->all());
    }

    public function test_banco_novo_sem_a_variavel_nao_cria_dono_nenhum(): void
    {
        $this->seed();
        $this->assertSame([], $this->donosReais());
        $this->assertSame(0, User::role('dono')->count());
    }

    public function test_dono_continua_protegido_na_tela_de_equipe_sem_a_variavel(): void
    {
        config(['seguranca.donos' => '']);
        $dono = $this->donoNoBanco('dono@clinica.test');
        $outro = $this->donoNoBanco('outro@clinica.test');
        $linha = AuthorizedUser::withoutGlobalScope('isola_demo')->where('email', 'outro@clinica.test')->first();

        $this->actingAs($dono)->post('/paciente/usuarios', ['email' => 'OUTRO@clinica.test', 'role' => 'estagiario']);
        $this->actingAs($dono)->put("/paciente/usuarios/{$linha->id}/status");
        $this->actingAs($dono)->delete("/paciente/usuarios/{$linha->id}");

        $this->assertSame(['dono', true], [$linha->fresh()->role, (bool) $linha->fresh()->active]);
        $this->assertSame(['dono'], $outro->fresh()->getRoleNames()->all());
        $this->actingAs($dono)->get('/paciente/usuarios')->assertOk()->assertSee('Dono principal (protegido)');
    }

    public function test_dono_da_configuracao_nao_pode_ser_convidado_com_papel_menor(): void
    {
        $dono = $this->donoNoBanco('dono@clinica.test');
        config(['seguranca.donos' => 'futuro@clinica.test']);

        $this->actingAs($dono)->post('/paciente/usuarios', ['email' => 'futuro@clinica.test', 'role' => 'estagiario']);

        $this->assertFalse(AuthorizedUser::where('email', 'futuro@clinica.test')->exists());
    }

    public function test_nenhum_email_de_pessoa_no_codigo_fora_da_privacidade(): void
    {
        $achados = [];
        foreach (['app', 'config', 'database', 'routes', 'resources/views', 'bootstrap/app.php'] as $lugar) {
            $arquivos = is_file(base_path($lugar)) ? [base_path($lugar)] : \Illuminate\Support\Facades\File::allFiles(base_path($lugar));
            foreach ($arquivos as $arquivo) {
                $caminho = (string) $arquivo;
                if (str_ends_with($caminho, 'privacidade.blade.php')) {
                    continue; // contato publicado da clinica: decisao do responsavel
                }
                preg_match_all('/[a-z0-9._+-]+@(gmail|hotmail|outlook|yahoo)\.[a-z.]+/i', file_get_contents($caminho), $m);
                foreach ($m[0] as $email) {
                    if ($email !== 'pessoa@gmail.com') { // exemplo do campo
                        $achados[] = basename($caminho);
                    }
                }
            }
        }
        $this->assertSame([], $achados);
    }

    // ---------- 6. anotacoes de demonstracao sem acento ----------

    private const ANTIGAS = [
        'Sessao inicial (dados de demonstracao). Anotacoes ficticias apenas para ilustrar o sistema.',
        'Segunda sessao (dados de demonstracao). Conteudo ficticio, sem relacao com pessoas reais.',
    ];

    public function test_seeder_acentua_so_os_dois_registros_antigos_da_ficha_ficticia(): void
    {
        $ficha = fn (bool $demo) => Patient::create([
            'name' => $demo ? 'Fulano de Tal' : 'Paciente Real Inventado', 'birth_date' => '1990-01-01', 'telephone' => '0', 'rg' => '0',
            'cpf' => '111.222.333-44', 'address' => 'x', 'Complement' => 'x', 'house_number' => '1', 'city' => 'x', 'district' => 'x',
            'time_service' => 'x', 'consultation' => 'x', 'is_demo' => $demo,
        ]);
        $nota = fn (Patient $p, string $texto, string $prof = 'Estagiaria Exemplo') => $p->atendimentos()->create([
            'data_hora' => '2026-01-10 14:00:00', 'profissional' => $prof, 'anotacoes' => $texto,
        ]);
        $real = $ficha(false);
        $demo = $ficha(true);
        $antigos = [$nota($demo, self::ANTIGAS[0]), $nota($demo, self::ANTIGAS[1])];
        // armadilhas: as mesmas notas num paciente real com o mesmo CPF, nota parecida e outro profissional
        $intocaveis = [
            $nota($real, self::ANTIGAS[0]), $nota($real, self::ANTIGAS[1]),
            $nota($demo, self::ANTIGAS[0].' Complemento.'), $nota($demo, self::ANTIGAS[1], 'Outra Pessoa'),
        ];
        $foto = fn () => Atendimento::orderBy('id')->get()->map->getAttributes()->all();
        $antes = $foto();

        $this->travel(1)->minutes();
        $this->seed();

        $this->assertSame(
            ['Estagiária Exemplo', 'Sessão inicial (dados de demonstração). Anotações fictícias apenas para ilustrar o sistema.'],
            [$antigos[0]->fresh()->profissional, $antigos[0]->fresh()->anotacoes]
        );
        $this->assertSame(
            ['Estagiária Exemplo', 'Segunda sessão (dados de demonstração). Conteúdo fictício, sem relação com pessoas reais.'],
            [$antigos[1]->fresh()->profissional, $antigos[1]->fresh()->anotacoes]
        );
        $this->assertEquals($antigos[0]->data_hora, $antigos[0]->fresh()->data_hora);
        $depois = $foto();
        foreach ($intocaveis as $nao) {
            $this->assertSame(collect($antes)->firstWhere('id', $nao->id), collect($depois)->firstWhere('id', $nao->id));
        }
        $this->assertCount(6, $depois);

        $this->travel(1)->minutes();
        $this->seed();
        $this->assertSame($depois, $foto(), 'a segunda rodada muda 0');
    }
}
