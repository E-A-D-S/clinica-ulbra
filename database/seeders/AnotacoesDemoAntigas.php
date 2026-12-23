<?php

namespace Database\Seeders;

use App\Models\Atendimento;
use App\Models\Patient;

/**
 * Bancos semeados antes têm as duas anotações de demonstração sem acento. Os textos abaixo são os
 * ANTIGOS, escritos como estão gravados: por isso ficam separados do seeder, que só tem texto certo.
 */
class AnotacoesDemoAntigas
{
    private const PROFISSIONAL = 'Estagiaria Exemplo';

    private const TEXTOS = [
        'Sessao inicial (dados de demonstracao). Anotacoes ficticias apenas para ilustrar o sistema.',
        'Segunda sessao (dados de demonstracao). Conteudo ficticio, sem relacao com pessoas reais.',
    ];

    /**
     * Troca só o registro da ficha fictícia cujo profissional e cujo texto INTEIRO são os antigos
     * (nunca por pedaço do texto). Rodar de novo não muda nada.
     *
     * @param  array<int, array{prof: string, txt: string}>  $atuais  na mesma ordem de TEXTOS
     */
    public static function acertar(Patient $ficticio, array $atuais): void
    {
        if (! $ficticio->is_demo) {
            return;
        }
        foreach (self::TEXTOS as $i => $antigo) {
            Atendimento::where('patient_id', $ficticio->id)
                ->where('profissional', self::PROFISSIONAL)
                ->where('anotacoes', $antigo)
                ->update(['profissional' => $atuais[$i]['prof'], 'anotacoes' => $atuais[$i]['txt']]);
        }
    }
}
