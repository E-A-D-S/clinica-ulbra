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
        $response->header('X-Frame-Options', 'SAMEORIGIN');
        $response->header('X-Content-Type-Options', 'nosniff');
        $response->header('Referrer-Policy', 'strict-origin-when-cross-origin');

        // reduz superficie de APIs sensiveis do navegador
        $response->header('Permissions-Policy', 'camera=(), microphone=(), geolocation=(), payment=()');

        // HSTS: forca HTTPS (o Render serve por HTTPS)
        if ($request->isSecure()) {
            $response->header('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
