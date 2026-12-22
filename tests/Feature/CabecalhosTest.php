<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CabecalhosTest extends TestCase
{
    use RefreshDatabase;

    private function csp(string $url, ?User $user = null): string
    {
        $r = $user ? $this->actingAs($user)->get($url) : $this->get($url);

        return (string) $r->headers->get('Content-Security-Policy');
    }

    public function test_csp_sem_unsafe_inline_nos_scripts_em_paginas_publicas_e_internas(): void
    {
        Rbac::sincronizar();
        $dono = User::factory()->create();
        $dono->syncRoles(['dono']);

        foreach (['/login', '/form', '/home', '/privacidade', '/forgot-password', '/user/confirm-password' => $dono, '/seguranca' => $dono, '/paciente' => $dono] as $k => $v) {
            [$url, $user] = is_string($k) ? [$k, $v] : [$v, null];
            $csp = $this->csp($url, $user);
            preg_match("/script-src ([^;]*)/", $csp, $m);
            $this->assertNotEmpty($m, "script-src em {$url}");
            $this->assertStringNotContainsString("'unsafe-inline'", $m[1], "scripts de {$url}");
            $this->assertStringContainsString("frame-ancestors 'none'", $csp);
            $this->assertStringContainsString("object-src 'none'", $csp);
            $this->assertStringContainsString("base-uri 'self'", $csp);
            $this->assertStringContainsString("form-action 'self'", $csp);
        }
    }

    public function test_unsafe_eval_so_pelo_vlibras_e_valvula_de_emergencia_funciona(): void
    {
        // 'unsafe-eval' fica por causa do VLibras (Unity/WebAssembly); sem ele o tradutor de Libras nao abre
        $this->assertStringContainsString("'unsafe-eval'", $this->csp('/login'));

        config(['seguranca.csp_scripts_inline' => true]);
        $this->assertMatchesRegularExpression("/script-src [^;]*'unsafe-inline'/", $this->csp('/login'));
    }

    public function test_nenhuma_tela_tem_script_dentro_da_pagina_nem_onclick(): void
    {
        Rbac::sincronizar();
        $dono = User::factory()->create();
        $dono->syncRoles(['dono']);
        $visitadas = 0;

        foreach (Route::getRoutes() as $rota) {
            if (! in_array('GET', $rota->methods()) || str_contains($rota->uri(), '{') || str_contains($rota->uri(), 'google') || str_starts_with($rota->uri(), '_') || $rota->uri() === 'up') {
                continue;
            }
            $r = $this->actingAs($dono)->get('/'.$rota->uri());
            if ($r->headers->get('Content-Type') && str_contains($r->headers->get('Content-Type'), 'json')) {
                continue;
            }
            $html = (string) $r->getContent();
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $html, "script dentro da pagina em /{$rota->uri()}");
            $this->assertDoesNotMatchRegularExpression('/\son(click|submit|change|input|load|keyup|keydown|focus|blur|error)\s*=/i', $html, "manipulador inline em /{$rota->uri()}");
            $visitadas++;
        }
        $this->assertGreaterThan(8, $visitadas);
    }

    public function test_demais_cabecalhos_de_seguranca(): void
    {
        $r = $this->get('https://localhost/login');
        $r->assertHeader('X-Frame-Options', 'DENY');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('max-age=31536000', $r->headers->get('Strict-Transport-Security'));
        $this->assertStringContainsString('noindex', $r->headers->get('X-Robots-Tag'));

    }

    public function test_sem_https_nao_manda_hsts_e_erros_tambem_levam_os_cabecalhos(): void
    {
        $this->get('http://localhost/login')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('/nao-existe')->assertNotFound()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_cookie_de_sessao_e_seguro_em_producao_e_sessao_vai_para_o_banco(): void
    {
        // sobe o aplicativo de verdade como se fosse producao, num processo a parte
        $php = '$_SERVER["APP_ENV"]=$_ENV["APP_ENV"]="production"; putenv("APP_ENV=production");'
            .'require "'.base_path('vendor/autoload.php').'"; $app = require "'.base_path('bootstrap/app.php').'";'
            .'$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();'
            .'echo json_encode(["secure"=>config("session.secure"),"http_only"=>config("session.http_only"),"same_site"=>config("session.same_site"),"driver"=>config("session.driver")]);';
        $saida = json_decode((string) shell_exec('APP_KEY='.escapeshellarg(config('app.key')).' php -r '.escapeshellarg($php).' 2>&1'), true);

        $this->assertIsArray($saida);
        $this->assertTrue($saida['secure']);
        $this->assertTrue($saida['http_only']);
        $this->assertSame('lax', $saida['same_site']);
        $this->assertSame('database', $saida['driver']);

    }

    public function test_argon2id_e_o_hash_padrao_e_a_politica_de_senha_continua(): void
    {
        $this->assertSame('argon2id', config('hashing.driver'));
        $this->assertStringStartsWith('$argon2id$', \Illuminate\Support\Facades\Hash::make('x'));

        $u = User::factory()->create();
        $r = $this->actingAs($u)->putJson('/user/password', ['current_password' => 'password', 'password' => 'curta', 'password_confirmation' => 'curta']);
        $r->assertStatus(422)->assertJsonValidationErrors('password');
    }
}
