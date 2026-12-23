<?php

return [
    // O site publicado e so portfolio: o cadastro publico confere os campos e mostra o sucesso, mas
    // NAO grava no banco, nao audita e nao manda e-mail. So "true" liga a gravacao (uso real).
    // Ao ligar, troque tambem o aviso de portfolio e o WhatsApp de exemplo das telas.
    'guardar_cadastro' => filter_var(env('GUARDAR_CADASTRO', false), FILTER_VALIDATE_BOOLEAN),

    // versao que vai no endereco de css, js, imagens e fontes (App\Support\Ativos)
    'versao_ativos' => App\Support\Ativos::calcular(),
];
