<?php

namespace App\Http\Middleware;

use Illuminate\Http\Middleware\TrustHosts;
use Illuminate\Http\Request;

/**
 * So aceita o Host do APP_URL (mais TRUSTED_HOSTS, se houver). Um Host forjado vira erro 400
 * e nunca chega a montar link de e-mail. Nao age quando o APP_URL e local ou esta vazio
 * (para nao derrubar o site por engano) e nunca em /up (o health check do Render pode
 * chegar com outro Host).
 */
class ConfiaNoHost extends TrustHosts
{
    public function hosts(): array
    {
        $host = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));
        if ($host === '' || in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return [];
        }
        $extras = array_filter(array_map('trim', explode(',', (string) env('TRUSTED_HOSTS', ''))));
        // o endereco que o Render informa vale sempre: um APP_URL digitado errado nao derruba o site
        if ($render = strtolower(trim((string) env('RENDER_EXTERNAL_HOSTNAME', '')))) {
            $extras[] = $render;
        }

        return array_values(array_map(fn ($h) => '^'.preg_quote($h).'$', [$host, ...$extras]));
    }

    public function handle(Request $request, $next)
    {
        if ($request->is('up')) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
