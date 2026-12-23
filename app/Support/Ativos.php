<?php

namespace App\Support;

// Endereco dos arquivos de public/{css,js,img,fontes} com a versao no nome: /v-<versao>/css/clinica.css.
// A versao e o resumo do conteudo de TODOS eles: mudou um arquivo, mudam os enderecos, e por isso o
// navegador pode guardar por um ano (public/.htaccess; no desenvolvimento, server.php). O que as
// folhas de estilo e os scripts pedem por caminho relativo (../fontes/, img/...) cai na mesma versao.
class Ativos
{
    private const PASTAS = ['css', 'js', 'img', 'fontes'];

    // chamado em config/clinica.php: com "php artisan config:cache" (producao) e calculado uma vez so
    public static function calcular(): string
    {
        $publico = dirname(__DIR__, 2).'/public';
        $resumos = [];
        foreach (self::PASTAS as $pasta) {
            if (! is_dir("{$publico}/{$pasta}")) {
                continue;
            }
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator("{$publico}/{$pasta}", \FilesystemIterator::SKIP_DOTS)) as $arquivo) {
                $resumos[] = substr($arquivo->getPathname(), strlen($publico)).':'.hash_file('xxh64', $arquivo->getPathname());
            }
        }
        sort($resumos);

        return substr(hash('sha256', implode("\n", $resumos)), 0, 10);
    }

    public static function url(string $caminho): string
    {
        return '/v-'.config('clinica.versao_ativos').'/'.ltrim($caminho, '/');
    }
}
