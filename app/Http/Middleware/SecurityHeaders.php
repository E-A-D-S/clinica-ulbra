<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// Cabecalhos de seguranca aplicados a todas as respostas.
// Inclui o bloqueio de indexacao (noindex) enquanto o projeto nao estiver em uso real.
class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (!method_exists($response, 'header')) {
            return $response;
        }

        // nao indexar em nenhum buscador
        $response->header('X-Robots-Tag', 'noindex, nofollow, noarchive, nosnippet');

        // anti-clickjacking e sniffing
        $response->header('X-Frame-Options', 'DENY');
        $response->header('X-Content-Type-Options', 'nosniff');
        $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');

        // reduz superficie de APIs sensiveis do navegador
        $response->header('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // HSTS: forca HTTPS (o Render serve por HTTPS)
        if ($request->isSecure()) {
            $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        // Fichas, PDFs e telas de quem esta logado: o navegador e os intermediarios nao guardam copia
        // (dado de saude). Vale tambem para erros e redirecionamentos dessas areas.
        // so pergunta quem e o usuario quando ha sessao: na manutencao nao ha, e a 503 nao pode tocar no banco
        if ($this->podeEstarLogado($request) || $request->is('paciente', 'paciente/*', 'seguranca')) {
            $response->headers->set('Cache-Control', 'no-store, private, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
        }

        // Content-Security-Policy.
        // SCRIPTS: sem 'unsafe-inline'. Nenhuma pagina tem script dentro dela nem
        // onclick=/onsubmit= (tudo em /js/*.js), entao um <script> injetado nao roda.
        // VLIBRAS (tradutor de Libras do governo): so as paginas PUBLICAS que o carregam
        // (layout marca usa_vlibras) recebem as origens dele e 'unsafe-eval' (Unity/WebAssembly).
        // As telas internas (fichas, equipe, auditoria, seguranca) nao carregam o VLibras, porque ele
        // manda para fora o texto clicado, e ficha e dado de saude; ficam so com 'self'.
        // O jsDelivr e liberado so no caminho do VLibras (/gh/spbgovbr-vlibras/), nao a CDN inteira.
        // Isto NAO foi testado com o VLibras de verdade (a rede da nuvem nao alcanca vlibras.gov.br).
        // Valvula de emergencia: CSP_SCRIPTS_INLINE=true devolve 'unsafe-inline' se ele quebrar em producao.
        // ESTILOS: 'unsafe-inline' fica (atributos style="" nas telas e estilos que o VLibras injeta).
        $usaVlibras = (bool) $request->attributes->get('usa_vlibras', false);
        $inlineScripts = config('seguranca.csp_scripts_inline') ? "'unsafe-inline' " : '';
        $vl = 'https://vlibras.gov.br';
        $cdn = 'https://cdn.jsdelivr.net/gh/spbgovbr-vlibras/';
        $apis = 'https://traducao2.vlibras.gov.br https://dicionario2.vlibras.gov.br https://repositorio.vlibras.gov.br';

        $diretivas = [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
            "img-src 'self' data:".($usaVlibras ? " {$vl} {$cdn}" : ''),
            "font-src 'self' data:".($usaVlibras ? " {$vl} {$cdn}" : ''),
            "style-src 'self' 'unsafe-inline'".($usaVlibras ? " {$vl} {$cdn}" : ''),
            "script-src 'self' {$inlineScripts}".($usaVlibras ? "'unsafe-eval' {$vl} {$cdn}" : ''),
            "connect-src 'self'".($usaVlibras ? " {$vl} {$cdn} {$apis}" : ''),
            "worker-src 'self' blob:",
            "child-src 'self' blob:".($usaVlibras ? " {$vl}" : ''),
            "media-src 'self' blob:".($usaVlibras ? " {$vl} {$cdn}" : ''),
        ];
        $csp = implode('; ', array_map('rtrim', $diretivas));
        $response->header('Content-Security-Policy', $csp);

        return $response;
    }

    // Ha alguem logado? Se nem der para saber (a tabela de contas falhou no meio do pedido),
    // responde que sim: a resposta sai sem copia guardada e, principalmente, com os cabecalhos.
    private function podeEstarLogado(Request $request): bool
    {
        if (! $request->hasSession()) {
            return false;
        }
        try {
            return $request->user() !== null;
        } catch (\Throwable) {
            return true;
        }
    }
}
