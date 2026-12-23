<?php

namespace Tests\Feature;

use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

// O site publicado e um projeto de portfolio: avisa isso e nao guarda o que o visitante envia.
class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    private const AVISO = 'Projeto de portfólio. Não é o site oficial da clínica. Não envie dados reais.';

    private const DADOS = [
        'consentimento' => '1', 'name' => 'Visitante Curioso', 'email' => 'visitante@clinica.test', 'birth_date' => '1990-01-01',
        'telephone' => '1', 'rg' => '1', 'cpf' => '987', 'address' => 'x', 'Complement' => 'x', 'house_number' => '1',
        'city' => 'x', 'district' => 'x', 'time_service' => 'x', 'consultation' => 'segredo do visitante',
    ];

    private static function texto(string $html): string
    {
        return trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($html))));
    }

    private static function contagens(): array
    {
        $n = [];
        foreach (Schema::getTableListing() as $t) {
            $n[$t] = DB::table(str_contains($t, '.') ? substr($t, strrpos($t, '.') + 1) : $t)->count();
        }

        return $n;
    }

    public function test_padrao_e_nao_guardar(): void
    {
        $this->assertFalse(config('clinica.guardar_cadastro'));
    }

    public function test_cadastro_publico_mostra_sucesso_e_nao_grava_nem_envia_nada(): void
    {
        Mail::fake();
        Log::spy();
        $antes = self::contagens();
        $this->assertArrayHasKey('patients', array_combine(array_map(fn ($t) => preg_replace('/^.*\./', '', $t), array_keys($antes)), $antes));

        $this->post('/paciente/store', self::DADOS)->assertSessionHasNoErrors()->assertRedirect(route('paciente.home'));
        $this->assertStringNotContainsString('Visitante Curioso', json_encode(session()->all()));
        $this->assertStringNotContainsString('segredo do visitante', json_encode(session()->all()));
        $this->get('/form')->assertSee('Nada foi guardado nem enviado')->assertDontSee('Visitante Curioso');

        $this->assertSame($antes, self::contagens(), 'nenhuma tabela pode ganhar linha');
        $this->assertSame(0, Patient::withoutGlobalScopes()->withTrashed()->where('cpf', '987')->count());
        Mail::assertNothingOutgoing();
        Log::shouldNotHaveReceived('warning');
    }

    public function test_a_validacao_continua_igual(): void
    {
        $this->post('/paciente/store', ['cpf' => ''] + self::DADOS)->assertSessionHasErrors('cpf');
        $this->post('/paciente/store', [])->assertSessionHasErrors(['consentimento', 'email']);
    }

    public function test_ligado_por_configuracao_volta_a_guardar(): void
    {
        Mail::fake();
        config(['clinica.guardar_cadastro' => true]);
        $this->post('/paciente/store', self::DADOS)->assertSessionHasNoErrors();
        $this->assertSame(1, Patient::withoutGlobalScopes()->where('cpf', '987')->count());
    }

    public function test_paginas_publicas_avisam_que_e_portfolio(): void
    {
        foreach (['/home', '/form', '/login', '/privacidade', '/forgot-password', '/reset-password/abc', '/pagina-que-nao-existe'] as $url) {
            $html = $this->get($url)->getContent();
            $this->assertSame(1, substr_count(self::texto($html), self::AVISO), $url);
        }
        foreach ([401, 403, 404, 419, 429, 500, 503] as $codigo) {
            $this->assertStringContainsString(self::AVISO, self::texto(view("errors.{$codigo}")->render()), "erro {$codigo}");
        }
    }

    public function test_telefone_da_clinica_nao_aparece_em_nenhuma_tela(): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $f) {
            $digitos = preg_replace('/[\s().-]/', '', file_get_contents($f->getPathname()));
            // celular do DDD 51 só pode ser o modelo de preenchimento (51 999999999)
            $this->assertDoesNotMatchRegularExpression('/(?<!\d)51(?!9{9})9\d{8}(?!\d)/', $digitos, $f->getFilename());
        }
        $this->get('/home')->assertSee('(00) 90000-0000');
    }
}
