<?php

namespace App\Console\Commands;

use App\Support\Donos;
use Illuminate\Console\Command;

class RetirarDono extends Command
{
    protected $signature = 'donos:retirar {email : e-mail completo do dono} {--force : não pede confirmação (uso sem terminal interativo)}';

    protected $description = 'Retira o acesso de um dono que não está em CLINICA_DONOS';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        $recusa = Donos::motivoParaNaoRetirar($email);
        if ($recusa !== null) {
            $this->error($recusa);

            return self::FAILURE;
        }
        if (Donos::configurados() === []) {
            $this->warn('CLINICA_DONOS está vazia aqui. Se ela existe no servidor com este e-mail, tire de lá primeiro.');
        }
        if (! $this->option('force') && ! $this->confirm('Retirar o dono '.Donos::mascarar($email).'? Ele perde o acesso e sai de todas as sessões.')) {
            $this->line('Nada foi alterado. Sem terminal interativo, use --force.');

            return self::FAILURE;
        }
        $convites = Donos::retirar($email);
        if ($convites === null) {
            $this->error('Nada foi alterado: a situação dos donos mudou. Rode donos:listar e tente de novo.');

            return self::FAILURE;
        }
        $this->info('Dono retirado: '.Donos::mascarar($email).'.');
        if ($convites > 0) {
            $this->warn("Essa conta liberou {$convites} acesso(s), que continuam valendo. Confira na tela Equipe.");
        }

        return self::SUCCESS;
    }
}
