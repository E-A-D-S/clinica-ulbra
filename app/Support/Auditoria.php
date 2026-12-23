<?php

namespace App\Support;

// Como a trilha de auditoria e MOSTRADA. O que esta gravado no banco nao muda.
class Auditoria
{
    // toda acao que o sistema grava precisa estar aqui (um teste confere)
    public const ROTULOS = [
        'paciente.cadastrar'          => 'Cadastrou paciente',
        'paciente.visualizar'         => 'Abriu prontuário',
        'paciente.abrir.edicao'       => 'Abriu ficha para edição',
        'paciente.editar'             => 'Editou paciente',
        'paciente.arquivar'           => 'Arquivou paciente',
        'paciente.restaurar'          => 'Restaurou paciente',
        'atendimento.registrar'       => 'Registrou atendimento',
        'paciente.imprimir.ficha'     => 'Imprimiu ficha/contrato',
        'paciente.imprimir.historico' => 'Imprimiu histórico',
        'usuario.autorizar'           => 'Liberou acesso',
        'usuario.status'              => 'Alterou status de acesso',
        'usuario.remover'             => 'Removeu acesso',
        'usuario.retirar_dono'        => 'Retirou um dono',
    ];

    // descricoes gravadas antes do acerto dos acentos: continuam no banco, saem corretas na tela
    private const ANTIGAS = [
        'Abriu a ficha para edicao'            => 'Abriu a ficha para edição',
        'Abriu o prontuario'                   => 'Abriu o prontuário',
        'Impressao da ficha/contrato'          => 'Impressão da ficha/contrato',
        'Impressao do historico'               => 'Impressão do histórico',
        'Atendimento registrado no historico'  => 'Atendimento registrado no histórico',
    ];

    public static function descricao(?string $texto): string
    {
        $texto = (string) $texto;

        return self::ANTIGAS[$texto] ?? preg_replace('/^(Autorizou .+ como )estagiario$/', '$1estagiário', $texto);
    }
}
