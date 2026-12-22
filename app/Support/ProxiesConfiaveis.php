<?php

namespace App\Support;

/**
 * Quem pode dizer "o IP real do visitante e este" (X-Forwarded-For).
 *
 * Com '*' (qualquer um), o visitante manda X-Forwarded-For: 1.2.3.4 e o sistema acredita:
 * todo limite por IP (login, esqueci a senha) seria burlado girando o cabecalho. Aqui so
 * confiamos nos intermediarios do Render: rede privada (balanceador) e Cloudflare. O IP do
 * visitante e o primeiro endereco, da direita para a esquerda, que NAO e intermediario.
 *
 * Valvula: TRUSTED_PROXIES no ambiente (lista separada por virgula, ou *) troca esta lista.
 */
class ProxiesConfiaveis
{
    public const PADRAO = [
        // rede privada e local (balanceador do Render)
        '127.0.0.0/8', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', 'fc00::/7', '::1',
        // Cloudflare (https://www.cloudflare.com/ips/)
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    /** @return array<int, string>|string */
    public static function lista(): array|string
    {
        $env = trim((string) env('TRUSTED_PROXIES', ''));
        if ($env === '*') {
            return '*';
        }

        return $env === '' ? self::PADRAO : array_values(array_filter(array_map('trim', explode(',', $env))));
    }
}
