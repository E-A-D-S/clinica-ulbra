<?php

return [
    // Valvula de emergencia do CSP: se o VLibras (tradutor de Libras) quebrar em producao,
    // CSP_SCRIPTS_INLINE=true devolve 'unsafe-inline' aos scripts, sem mexer no codigo.
    // O padrao (false) e o seguro.
    'csp_scripts_inline' => (bool) env('CSP_SCRIPTS_INLINE', false),
];
