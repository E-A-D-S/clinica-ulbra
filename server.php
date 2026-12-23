<?php

// So para desenvolvimento ("php artisan serve" usa este arquivo): faz o que o public/.htaccess faz no
// Apache com os enderecos com versao (/v-<versao>/css/...). Em producao ele nao e chamado.
$caminho = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '');

if (preg_match('#^/v-[0-9a-f]{10}/((?:css|js|img|fontes)/[\w./-]+)$#', $caminho, $achado) && ! str_contains($achado[1], '..') && is_file($arquivo = __DIR__.'/public/'.$achado[1])) {
    $tipos = ['css' => 'text/css; charset=utf-8', 'js' => 'text/javascript; charset=utf-8', 'webp' => 'image/webp', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'woff2' => 'font/woff2', 'txt' => 'text/plain; charset=utf-8'];
    header('Content-Type: '.($tipos[pathinfo($arquivo, PATHINFO_EXTENSION)] ?? 'application/octet-stream'));
    header('Content-Length: '.filesize($arquivo));
    header('Cache-Control: public, max-age=31536000, immutable');
    header('X-Content-Type-Options: nosniff');
    readfile($arquivo);

    return true;
}

return require __DIR__.'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
