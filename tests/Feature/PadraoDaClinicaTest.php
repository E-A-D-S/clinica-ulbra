<?php

namespace Tests\Feature;

use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * O cadastro e os PDFs sao o padrao da clinica (ordem do dono): o layout pode mudar,
 * o conteudo nao. Estes testes travam o texto do contrato, do termo de consentimento e do
 * termo de compromisso, e a lista, a ordem, os rotulos e a obrigatoriedade dos campos.
 * Mudou de proposito? Atualize o arquivo de referencia JUNTO com o aval da clinica.
 */
class PadraoDaClinicaTest extends TestCase
{
    use RefreshDatabase;

    public function test_contrato_termo_de_consentimento_e_termo_de_compromisso_nao_mudaram(): void
    {
        $p = new Patient([
            'name' => '«NOME»', 'rg' => '«RG»', 'marital_status' => '«CIVIL»', 'address' => '«RUA»', 'house_number' => '«NUM»',
            'Complement' => '«COMPL»', 'district' => '«BAIRRO»', 'city' => '«CIDADE»',
            'name_father' => '«RESP»', 'address_father' => '«RESPRUA»', 'city_father' => '«RESPCID»',
        ]);

        $atual = self::textoLimpo(view('pdf.dicePatient', ['data' => $p])->render());

        $this->assertSame(file_get_contents(base_path('tests/fixtures/contrato-e-termos.txt')), $atual);
    }

    public function test_pdf_traz_os_tres_documentos_e_os_dados_do_paciente(): void
    {
        $texto = self::textoLimpo(view('pdf.dicePatient', ['data' => new Patient(['name' => '«NOME»'])])->render());

        foreach (['CONTRATO DE ATENDIMENTO', 'TERMO DE CONSENTIMENTO INFORMADO', 'TERMO DE COMPROMISSO'] as $titulo) {
            $this->assertStringContainsString($titulo, $texto);
        }
        $this->assertStringContainsString('Cláusula 10ª', $texto);
        $this->assertStringContainsString('Assinatura do Paciente ou Responsável Legal', $texto);
        $this->assertStringContainsString('«NOME»', $texto);
    }

    /** nome => [rotulo, obrigatorio]. A ORDEM e a do formulario de 2022: responsavel logo depois do estado civil. */
    private const CAMPOS = [
        'name' => ['Nome completo *', true],
        'birth_date' => ['Data de nascimento *', true],
        'marital_status' => ['Estado civil', false],
        'name_father' => ['Nome do responsável', false],
        'address_father' => ['Endereço do responsável', false],
        'city_father' => ['Cidade do responsável', false],
        'email' => ['E-mail *', true],
        'telephone' => ['Telefone *', true],
        'rg' => ['RG *', true],
        'cpf' => ['CPF *', true],
        'address' => ['Endereço *', true],
        'Complement' => ['Complemento *', true],
        'house_number' => ['Número *', true],
        'city' => ['Cidade *', true],
        'district' => ['Bairro *', true],
        'time_service' => ['Horário de preferência *', true],
        'consultation' => ['Motivo da consulta *', true],
        'consentimento' => [null, true],
    ];

    private function camposDoFormulario(): array
    {
        $html = $this->get('/form')->assertOk()->getContent();
        $dom = new \DOMDocument();
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        $xp = new \DOMXPath($dom);

        $achados = [];
        foreach ($xp->query('//form[@action]//*[self::input or self::textarea or self::select][@name]') as $el) {
            $nome = $el->getAttribute('name');
            if (in_array($nome, ['_token', 'website'], true)) {
                continue; // token do Laravel e isca anti-robo, nao sao campos do cadastro
            }
            $id = $el->getAttribute('id');
            $rotulo = null;
            if ($id !== '') {
                $l = $xp->query("//label[@for='{$id}']")->item(0);
                $rotulo = $l ? trim(preg_replace('/\s+/', ' ', $l->textContent)) : null;
            }
            $achados[$nome] = [$rotulo, $el->hasAttribute('required')];
        }

        return $achados;
    }

    public function test_cadastro_tem_os_mesmos_campos_rotulos_e_obrigatoriedade_na_ordem_de_2022(): void
    {
        $achados = $this->camposDoFormulario();

        $this->assertSame(array_keys(self::CAMPOS), array_keys($achados), 'lista e ordem dos campos');
        foreach (self::CAMPOS as $nome => [$rotulo, $obrigatorio]) {
            $this->assertSame($obrigatorio, $achados[$nome][1], "obrigatoriedade de {$nome}");
            if ($rotulo !== null) {
                $this->assertSame($rotulo, $achados[$nome][0], "rotulo de {$nome}");
            }
        }
    }

    public function test_formulario_e_unico_e_aponta_para_o_cadastro(): void
    {
        $html = $this->get('/form')->getContent();
        $this->assertSame(1, substr_count($html, '<form action="'.route('paciente.store').'"'));
        $this->assertSame(1, preg_match_all('/<form\b/i', $html), 'um unico formulario na pagina');
    }

    public function test_aviso_de_protecao_de_dados_e_o_aceite_continuam(): void
    {
        $texto = self::textoLimpo($this->get('/form')->getContent());
        $this->assertStringContainsString('Os dados informados serão usados exclusivamente pela Clínica Escola de Psicologia da ULBRA para o agendamento e a realização do seu atendimento, ficando sob sigilo profissional.', $texto);
        $this->assertStringContainsString('Por obrigação legal de guarda de prontuário (Resolução CFP 001/2009), o histórico clínico é mantido em arquivo, com acesso restrito.', $texto);
        $this->assertStringContainsString('Li e concordo com o uso dos meus dados conforme a Política de Privacidade.', $texto);
    }

    public function test_servidor_exige_os_mesmos_campos_obrigatorios(): void
    {
        $esperados = array_keys(array_filter(self::CAMPOS, fn ($c) => $c[1]));

        // o aceite e o e-mail sao conferidos primeiro; com eles preenchidos, o resto e exigido de uma vez
        $r = $this->post('/paciente/store', ['consentimento' => '1', 'email' => 'a@clinica.test']);
        $r->assertSessionHasErrors();
        $faltando = array_keys(session('errors')->getBag('default')->getMessages());
        $esperadosSemConsent = array_values(array_diff($esperados, ['consentimento', 'email']));
        sort($faltando);
        sort($esperadosSemConsent);
        $this->assertSame($esperadosSemConsent, $faltando);

        $this->post('/paciente/store', [])->assertSessionHasErrors(['consentimento', 'email']);
    }

    public function test_texto_no_tamanho_maximo_que_o_formulario_aceita_cabe_no_banco(): void
    {
        config(['clinica.guardar_cadastro' => true]);
        // cada campo no limite da validacao (no PostgreSQL, coluna menor que isto dava erro 500)
        $dados = [
            'consentimento' => '1', 'email' => 'a@clinica.test', 'birth_date' => '1990-01-01',
            'name' => str_repeat('n', 120), 'marital_status' => str_repeat('m', 40), 'telephone' => str_repeat('1', 20),
            'rg' => str_repeat('2', 20), 'cpf' => str_repeat('3', 20), 'address' => str_repeat('a', 150),
            'Complement' => str_repeat('c', 60), 'house_number' => str_repeat('4', 15), 'city' => str_repeat('d', 80),
            'district' => str_repeat('b', 80), 'time_service' => str_repeat('t', 40), 'consultation' => str_repeat('q', 500),
            'name_father' => str_repeat('p', 120), 'address_father' => str_repeat('r', 150), 'city_father' => str_repeat('s', 80),
        ];

        $this->post('/paciente/store', $dados)->assertSessionHasNoErrors()->assertRedirect(route('paciente.home'));

        $p = Patient::withoutGlobalScopes()->first();
        $this->assertNotNull($p);
        $this->assertSame(500, strlen($p->consultation));
        $this->assertSame(150, strlen($p->address));
        $this->assertSame(120, strlen($p->name));
    }
}
