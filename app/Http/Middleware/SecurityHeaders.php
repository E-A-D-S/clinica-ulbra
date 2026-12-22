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

        // Content-Security-Policy.
        // SCRIPTS: sem 'unsafe-inline'. Nenhuma pagina tem script dentro dela nem
        // onclick=/onsubmit= (tudo em /js/*.js), entao um <script> injetado nao roda.
        // Sobra 'unsafe-eval' so por causa do VLibras (tradutor de Libras do governo): ele
        // e uma aplicacao Unity/WebAssembly. Isso NAO pode ser provado daqui (a rede da
        // nuvem nao alcanca vlibras.gov.br); por isso 'unsafe-eval' fica, e o plugin
        // continua precisando das origens abaixo. Valvula de emergencia, sem mexer no codigo:
        // CSP_SCRIPTS_INLINE=true devolve 'unsafe-inline' se o VLibras quebrar em producao.
        // ESTILOS: 'unsafe-inline' fica (atributos style="" nas telas e estilos que o VLibras injeta).
        // O resto trava o que mais importa: object/embed, enquadramento, base-uri e destino de formularios.
        $vlibras = 'https://vlibras.gov.br https://cdn.jsdelivr.net';
        $inlineScripts = config('seguranca.csp_scripts_inline') ? "'unsafe-inline' " : '';
        $csp = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'none'",
            "form-action 'self'",
            "img-src 'self' data: {$vlibras}",
            "font-src 'self' data: {$vlibras}",
            "style-src 'self' 'unsafe-inline' {$vlibras}",
            "script-src 'self' {$inlineScripts}'unsafe-eval' {$vlibras}",
            "connect-src 'self' {$vlibras}",
            "worker-src 'self' blob:",
            "child-src 'self' blob: {$vlibras}",
            "media-src 'self' blob: {$vlibras}",
        ]);
        $response->header('Content-Security-Policy', $csp);

        return $response;
    }
}
