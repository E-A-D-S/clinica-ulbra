<?php

return [
    // Donos principais da clinica (e-mails separados por virgula). Fica so na variavel de ambiente,
    // nunca no codigo. Vazio: valem os donos ja gravados no banco.
    'donos' => env('CLINICA_DONOS', ''),

    // Valvula de emergencia do CSP: se o VLibras (tradutor de Libras) quebrar em producao,
    // CSP_SCRIPTS_INLINE=true devolve 'unsafe-inline' aos scripts, sem mexer no codigo.
    // O padrao (false) e o seguro.
    'csp_scripts_inline' => (bool) env('CSP_SCRIPTS_INLINE', false),

    // Tempo MINIMO de resposta quando algo falha (milissegundos): a resposta demora o mesmo
    // exista a conta ou nao, e conta com hash antigo (lento) ou novo (rapido) nao se distingue.
    // O login precisa ficar acima do custo do hash antigo (~230 ms aqui; folga para o Render).
    'login_tempo_ms' => (int) env('LOGIN_TEMPO_MS', 800),
    'esqueci_tempo_ms' => (int) env('ESQUECI_TEMPO_MS', 2000),
    'redefinir_tempo_ms' => (int) env('REDEFINIR_TEMPO_MS', 1500),
];
