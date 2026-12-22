<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

class DoisFatoresTest extends TestCase
{
    use RefreshDatabase;

    public function test_usuario_ativa_e_confirma_2fa(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        // 0) mexer no 2FA pede a senha de novo: sem confirmar, a resposta e 423 (a tela trata)
        $this->postJson('/user/two-factor-authentication')->assertStatus(423);
        $this->getJson('/user/two-factor-qr-code')->assertStatus(423);
        $this->postJson('/user/confirm-password', ['password' => 'errada'])->assertStatus(422);
        $this->postJson('/user/confirm-password', ['password' => 'password'])->assertStatus(201);
        $this->assertNull($user->fresh()->two_factor_secret);

        // 1) ativa (gera o segredo)
        $this->post('/user/two-factor-authentication');
        $user->refresh();
        $this->assertNotNull($user->two_factor_secret, 'o segredo do 2FA deveria ter sido gerado');
        $this->assertNull($user->two_factor_confirmed_at, 'ainda nao confirmado');

        // 2) QR code disponivel
        $this->get('/user/two-factor-qr-code')->assertOk();

        // 3) confirma com um codigo TOTP valido gerado a partir do segredo
        $secret = decrypt($user->two_factor_secret);
        $code = (new Google2FA())->getCurrentOtp($secret);
        $this->post('/user/confirmed-two-factor-authentication', ['code' => $code])
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotNull($user->two_factor_confirmed_at, 'o 2FA deveria estar confirmado/ativo');

        // 4) codigos de recuperacao existem
        $this->assertNotNull($user->two_factor_recovery_codes);
    }

    public function test_pagina_seguranca_abre_para_usuario_logado(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/seguranca')->assertOk()->assertSee('Verificação em duas etapas');
    }

    public function test_perfil_em_ingles_redireciona_para_seguranca(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/user/profile')->assertRedirect(route('seguranca'));
    }

    public function test_desativar_e_ver_codigos_tambem_pedem_a_senha(): void
    {
        $user = User::factory()->create([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['aaaa-1111'])),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->actingAs($user);

        $this->getJson('/user/two-factor-recovery-codes')->assertStatus(423);
        $this->deleteJson('/user/two-factor-authentication')->assertStatus(423);
        $this->assertNotNull($user->fresh()->two_factor_secret);

        $this->postJson('/user/confirm-password', ['password' => 'password'])->assertStatus(201);
        $this->getJson('/user/two-factor-recovery-codes')->assertOk();
        $this->deleteJson('/user/two-factor-authentication');
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_a_confirmacao_de_senha_vence_em_quinze_minutos(): void
    {
        $this->assertSame(900, config('auth.password_timeout'));
        $user = User::factory()->create();
        $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time() - 901])
            ->postJson('/user/two-factor-authentication')->assertStatus(423);
    }

    public function test_limite_de_tentativas_do_codigo_de_2fa(): void
    {
        $user = User::factory()->create([
            'two_factor_secret' => encrypt('JBSWY3DPEHPK3PXP'),
            'two_factor_recovery_codes' => encrypt(json_encode(['aaaa-1111'])),
            'two_factor_confirmed_at' => now(),
        ]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));

        $r = null;
        for ($i = 0; $i < 6; $i++) {
            $r = $this->post('/two-factor-challenge', ['code' => '000000']);
        }
        $r->assertStatus(429);
        // e agora nem o codigo certo passa ate o minuto acabar
        $certo = (new Google2FA())->getCurrentOtp('JBSWY3DPEHPK3PXP');
        $this->post('/two-factor-challenge', ['code' => $certo])->assertStatus(429);
        $this->assertGuest();
    }

    public function test_tela_de_seguranca_sabe_pedir_a_senha_quando_o_servidor_responde_423(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/seguranca')->assertOk()
            ->assertSee('id="confirmar-senha"', false)
            ->assertSee('id="senha-confirmacao"', false);
        $js = file_get_contents(public_path('js/seguranca.js'));
        $this->assertStringContainsString('r.status === 423', $js);
        $this->assertStringContainsString('/user/confirm-password', $js);
        // nenhum pedido de 2FA escapa do tratamento de 423
        $this->assertDoesNotMatchRegularExpression("#fetch\\('/user/(two-factor|confirmed)#", $js);
    }
}
