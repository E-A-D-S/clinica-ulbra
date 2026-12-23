<?php

namespace App\Support;

use Illuminate\Support\Carbon;

// O sistema grava tudo em UTC (config/app.php). Este e o UNICO ponto que leva um carimbo do sistema
// (criado em, arquivado em, gerado em) para o relogio de Sao Paulo, so na hora de mostrar.
// Nao usar em data digitada pela pessoa (data do atendimento, nascimento): essa ja esta como ela quis.
class Hora
{
    public const FUSO = 'America/Sao_Paulo';

    public static function local(\DateTimeInterface|string|null $carimbo = null): Carbon
    {
        $hora = $carimbo === null ? Carbon::now() : Carbon::parse($carimbo, config('app.timezone'));

        return $hora->setTimezone(self::FUSO);
    }
}
