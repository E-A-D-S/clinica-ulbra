<?php

namespace Tests\Feature;

use App\Http\Middleware\ConfiaNoHost;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Exception\SuspiciousOperationException;
use Tests\TestCase;

class ProxyEHostTest extends TestCase
{
    protected function tearDown(): void
    {
        Request::setTrustedHosts([]);
        parent::tearDown();
    }

    private function ipVisto(string $remoto, string $xff): string
    {
        Route::get('/_ip', fn () => request()->ip());

        return $this->withServerVariables(['REMOTE_ADDR' => $remoto])->withHeader('X-Forwarded-For', $xff)->get('/_ip')->getContent();
    }

    public function test_ip_do_visitante_nao_e_o_que_o_proprio_visitante_escreve(): void
    {
        // balanceador (rede privada) + Cloudflare no meio; o visitante tenta escrever o IP da frente
        $this->assertSame('200.1.1.1', $this->ipVisto('10.1.2.3', '6.6.6.6, 200.1.1.1, 104.16.0.5'));
        $this->assertSame('200.1.1.1', $this->ipVisto('10.1.2.3', '200.1.1.1'));
        // quem chega direto (fora da lista) nao consegue mandar X-Forwarded-For
        $this->assertSame('8.8.8.8', $this->ipVisto('8.8.8.8', '6.6.6.6'));
    }

    public function test_girar_o_cabecalho_nao_burla_o_limite_de_login_por_ip(): void
    {
        $r = null;
        for ($i = 0; $i < 11; $i++) {
            $r = $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])
                ->withHeader('X-Forwarded-For', "9.9.9.{$i}")
                ->post('/login', ['email' => "u{$i}@clinica.test", 'password' => 'x']);
        }
        $r->assertStatus(429);
    }

    public function test_limite_de_login_por_email_vale_mesmo_girando_de_ip(): void
    {
        $r = null;
        for ($i = 0; $i < 21; $i++) {
            $r = $this->withServerVariables(['REMOTE_ADDR' => "8.8.8.{$i}"])->post('/login', ['email' => 'alvo@clinica.test', 'password' => "x{$i}"]);
        }
        $r->assertStatus(429);
    }

    public function test_hosts_confiaveis_saem_do_app_url(): void
    {
        $m = app(ConfiaNoHost::class);

        config(['app.url' => 'https://clinica.exemplo.org']);
        $this->assertSame(['^clinica\.exemplo\.org$'], $m->hosts());

        foreach (['http://localhost', 'http://127.0.0.1:8000', ''] as $url) {
            config(['app.url' => $url]);
            $this->assertSame([], $m->hosts(), "sem restricao para '{$url}' (nao derruba o site por engano)");
        }
    }

    public function test_app_url_errado_nao_derruba_o_endereco_do_render(): void
    {
        config(['app.url' => 'https://digitado-errado.exemplo.org']);
        $_SERVER['RENDER_EXTERNAL_HOSTNAME'] = 'clinica.onrender.com';
        try {
            $this->assertSame(['^digitado\-errado\.exemplo\.org$', '^clinica\.onrender\.com$'], app(ConfiaNoHost::class)->hosts());
        } finally {
            unset($_SERVER['RENDER_EXTERNAL_HOSTNAME']);
        }
    }

    public function test_host_forjado_e_recusado_mas_up_passa(): void
    {
        config(['app.url' => 'https://clinica.exemplo.org']);
        $m = new class(app()) extends ConfiaNoHost {
            protected function shouldSpecifyTrustedHosts() { return true; }
        };

        $m->handle(Request::create('https://clinica.exemplo.org/login'), fn ($r) => response('ok'));
        $this->assertSame('clinica.exemplo.org', Request::create('https://clinica.exemplo.org/login')->getHost());

        $forjado = Request::create('https://malicioso.test/login');
        $this->expectException(SuspiciousOperationException::class);
        try {
            $forjado->getHost();
        } finally {
            // o health check do Render chega com outro Host e nao pode ser recusado
            Request::setTrustedHosts([]);
            $up = Request::create('https://10.0.0.7/up');
            $m->handle($up, fn ($r) => response('ok'));
            $this->assertSame('10.0.0.7', $up->getHost());
        }
    }
}
