<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // a regra de senha "nao vazada" consulta a internet (HaveIBeenPwned): nos testes ela e
        // simulada, para o resultado nao depender de rede nem do servico estar no ar
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 200)]);
    }

    /** Texto de uma pagina/PDF sem marcacao nem espacos repetidos: para comparar so o conteudo. */
    protected static function textoLimpo(string $html): string
    {
        $html = preg_replace('#<(style|script)\b.*?</\1>#si', '', $html);
        $html = preg_replace('#<(br|/p|/div|/li|/tr|/h[1-6]|/table|/ul)\b[^>]*>#i', "\n", $html);
        $texto = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $texto = str_replace("\u{00A0}", ' ', $texto);
        $linhas = array_map(fn ($l) => trim(preg_replace('/[ \t]+/', ' ', $l)), explode("\n", $texto));

        return implode("\n", array_values(array_filter($linhas, fn ($l) => $l !== '')))."\n";
    }
}
