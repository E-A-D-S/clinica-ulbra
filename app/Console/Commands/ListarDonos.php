<?php

namespace App\Console\Commands;

use App\Support\Donos;
use Illuminate\Console\Command;

class ListarDonos extends Command
{
    protected $signature = 'donos:listar';

    protected $description = 'Lista os donos da clínica, com o e-mail mascarado';

    public function handle(): int
    {
        $donos = Donos::todos();
        if ($donos === []) {
            $this->warn('Nenhum dono cadastrado.');

            return self::SUCCESS;
        }
        $this->table(['E-mail', 'Conta com acesso', 'Em CLINICA_DONOS'], array_map(fn (string $email) => [
            Donos::mascarar($email),
            Donos::temContaComAcesso($email) ? 'sim' : 'não',
            Donos::naVariavel($email) ? 'sim' : 'não',
        ], $donos));
        $this->line('Os e-mails completos aparecem na tela Equipe, para quem é dono.');

        return self::SUCCESS;
    }
}
