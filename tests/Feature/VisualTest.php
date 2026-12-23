<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use App\Support\Ativos;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** O visual novo: arquivos com versao, paginas de erro, avisos por campo, nada de estilo ou CDN na pagina. */
class VisualTest extends TestCase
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

    /** @return array<string,string> endereco => HTML de cada tela do sistema */
    private function telas(): array
    {
        $visitante = [];
        foreach (['/home', '/form', '/login', '/forgot-password', '/reset-password/abc', '/privacidade', '/nao-existe'] as $url) {
            $visitante[$url] = $this->get($url)->getContent();
        }
        $dono = $this->dono();
        $p = $this->paciente();
        $p->atendimentos()->create(['data_hora' => now(), 'anotacoes' => 'x']);
        $this->paciente(['name' => 'Arquivado', 'cpf' => '1'])->delete();
        foreach (['/paciente', '/paciente/arquivados', '/paciente/usuarios', '/paciente/auditoria', '/seguranca', '/user/confirm-password', "/paciente/view/{$p->id}", "/paciente/edit/{$p->id}"] as $url) {
            $visitante[$url] = $this->actingAs($dono)->get($url)->assertOk()->getContent();
        }
        foreach ([401, 403, 404, 419, 429, 500, 503] as $codigo) {
            $visitante["erro {$codigo}"] = view("errors.{$codigo}")->render();
        }

        return $visitante;
    }

    public function test_css_js_imagens_e_fontes_tem_a_versao_no_endereco_e_existem(): void
    {
        $versao = config('clinica.versao_ativos');
        $this->assertMatchesRegularExpression('/^[0-9a-f]{10}$/', $versao);
        $this->assertSame($versao, Ativos::calcular());

        foreach ($this->telas() as $tela => $html) {
            $this->assertDoesNotMatchRegularExpression('#(src|href|srcset)="/?(css|js|img|fontes)/#', $html, "arquivo sem versao em {$tela}");
            preg_match_all('#/v-([0-9a-f]+)/((?:css|js|img|fontes)/[^"\s,)]+)#', $html, $achados, PREG_SET_ORDER);
            $this->assertNotEmpty($achados, $tela);
            foreach ($achados as [, $v, $arquivo]) {
                $this->assertSame($versao, $v, $tela);
                $this->assertFileExists(public_path($arquivo), "{$tela}: {$arquivo}");
            }
        }
    }

    public function test_so_o_endereco_com_versao_ganha_cache_longo(): void
    {
        $htaccess = file_get_contents(public_path('.htaccess'));
        $this->assertStringContainsString('RewriteRule ^v-[0-9a-f]{10}/((?:css|js|img|fontes)/.+)$ $1 [L]', $htaccess);
        $this->assertMatchesRegularExpression('#<If "%\{THE_REQUEST\} =~ m\#\^\(GET\|HEAD\) /v-\[0-9a-f\]\{10\}/#', $htaccess);
        $this->assertSame(1, substr_count($htaccess, 'immutable'));
        $this->assertStringContainsString('"expr=%{REQUEST_STATUS} == 200 || %{REQUEST_STATUS} == 304"', $htaccess); // 404 nao fica guardado
        $this->assertStringContainsString('KeepAlive Off', file_get_contents(base_path('Dockerfile'))); // 6 processos
        // paginas e fichas nao recebem cache longo
        foreach (['/home', '/form'] as $url) {
            $this->assertStringNotContainsString('max-age=31536000', (string) $this->get($url)->headers->get('Cache-Control'));
        }
        $p = $this->paciente();
        $this->assertStringContainsString('no-store', (string) $this->actingAs($this->dono())->get("/paciente/view/{$p->id}")->headers->get('Cache-Control'));
    }

    public function test_nenhuma_tela_tem_estilo_na_pagina_nem_arquivo_de_outro_site(): void
    {
        foreach ($this->telas() as $tela => $html) {
            $this->assertDoesNotMatchRegularExpression('/<style\b|\sstyle\s*=/i', $html, "estilo dentro da pagina: {$tela}");
            $this->assertStringNotContainsString('bootstrap', strtolower($html), $tela);
            preg_match_all('#<(?:script|link|img)\b[^>]*(?:src|href)="https?://(?!localhost)([^/"]+)#i', $html, $fora);
            $this->assertSame([], array_values(array_diff($fora[1], ['vlibras.gov.br'])), "arquivo de fora em {$tela}");
        }
    }

    /** Classe escrita na tela e sem regra no CSS passa em todos os testes de texto e sai sem estilo (aconteceu com a faixa). */
    public function test_toda_classe_das_telas_existe_no_css(): void
    {
        $css = file_get_contents(public_path('css/clinica.css')).file_get_contents(public_path('css/inicio.css'));
        preg_match_all('/\.([a-zA-Z][\w-]*)/', $css, $m);
        $definidas = array_flip($m[1]);
        $soMarcadores = ['inicio', 'enabled', 'active', 'vw-plugin-top-wrapper', 'topo-entrar', 'cena-1', 'cena-2', 'sala-noite', 'legenda-parada', 'col-acoes', 'ficha', 'sessoes', 'miolo-interno', 'recebido'];
        foreach ($this->telas() as $tela => $html) {
            preg_match_all('/\sclass="([^"]*)"/', $html, $atributos);
            foreach (preg_split('/\s+/', implode(' ', $atributos[1]), -1, PREG_SPLIT_NO_EMPTY) as $classe) {
                $this->assertTrue(isset($definidas[$classe]) || in_array($classe, $soMarcadores, true), "classe sem estilo em {$tela}: {$classe}");
            }
        }
    }

    public function test_politica_nao_libera_mais_o_bootstrap(): void
    {
        foreach (['/nao-existe', '/login', '/home'] as $url) {
            $this->assertStringNotContainsString('bootstrap', (string) $this->get($url)->headers->get('Content-Security-Policy'), $url);
        }
        $this->assertMatchesRegularExpression("/style-src 'self' 'unsafe-inline';/", (string) $this->actingAs($this->dono())->get('/paciente')->headers->get('Content-Security-Policy'));
    }

    public function test_500_e_503_aparecem_com_o_banco_fora(): void
    {
        Route::middleware('web')->get('/_quebra', fn () => User::count());
        $padrao = config('database.default');
        config([
            'app.debug' => false, 'session.driver' => 'database', 'database.default' => 'quebrada',
            'database.connections.quebrada' => ['driver' => 'sqlite', 'database' => '/nao/existe.sqlite'],
        ]);

        try {
            $r = $this->get('/_quebra')->assertStatus(500);
            $r->assertSee('Algo falhou do nosso lado')->assertSee('Não envie dados reais.');
            $this->assertStringContainsString('Sistema em manutenção', view('errors.503')->render());
        } finally {
            config(['database.default' => $padrao]); // devolve a conexao para o teste limpar o banco dele
        }
    }

    public function test_erro_do_servidor_aparece_um_por_campo_embaixo_dele(): void
    {
        $this->from('/form')->post('/paciente/store', ['consentimento' => '1', 'email' => 'a@clinica.test', 'name' => 'Fica Guardado'])->assertRedirect('/form');
        $html = $this->get('/form')->getContent();

        $faltam = ['birth_date', 'telephone', 'rg', 'cpf', 'address', 'Complement', 'house_number', 'city', 'district', 'time_service', 'consultation'];
        $this->assertSame(count($faltam), substr_count($html, 'class="erro-campo"'));
        foreach ($faltam as $campo) {
            $this->assertSame(1, substr_count($html, "id=\"f-{$campo}-erro\""), $campo);
            $this->assertStringContainsString("aria-invalid=\"true\" aria-describedby=\"f-{$campo}-erro\"", $html);
        }
        $this->assertStringNotContainsString('id="f-name-erro"', $html);
        $this->assertStringContainsString('value="Fica Guardado"', $html); // old() continua
    }

    public function test_isca_contra_robo_continua_escondida_e_valendo(): void
    {
        config(['clinica.guardar_cadastro' => true]);
        $this->assertMatchesRegularExpression('/<input class="isca" type="text" name="website"[^>]*tabindex="-1"/', $this->get('/form')->getContent());
        $this->post('/paciente/store', ['website' => 'robo', 'consentimento' => '1', 'name' => 'Robo'])->assertRedirect();
        $this->assertSame(0, Patient::withoutGlobalScopes()->count());
    }

    public function test_emails_no_visual_novo_sem_prometer_atendimento(): void
    {
        $p = new Patient(['name' => 'Nome', 'time_service' => '14:00']);
        foreach (['emails.confirmacao', 'emails.admin-novo'] as $view) {
            $html = view($view, ['p' => $p])->render();
            $this->assertStringContainsString('Não é o site oficial da clínica. Não envie dados reais.', self::textoLimpo($html));
            $this->assertStringNotContainsString('<img', $html);
            $this->assertStringNotContainsString('#4f46e5', $html);
        }
        $texto = self::textoLimpo(view('emails.confirmacao', ['p' => $p])->render());
        $this->assertStringContainsString('Em breve entraremos em contato.', $texto);
        $this->assertStringNotContainsString('confirmar o seu atendimento', $texto);
    }
}
