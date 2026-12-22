<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\FortifyServiceProvider;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * O tempo de resposta nao pode dizer quem tem conta. Medido no Apache antes da correcao:
 * login 355 ms (existe) x 617 ms (nao existe); esqueci a senha 353 x 24; redefinir 357 x 218.
 * Aqui cada lado e medido uma vez, a frio, e o que se compara e o PISO e a diferenca entre eles
 * (o tempo e dominado pela espera fixa, entao o teste nao oscila).
 */
class TempoDeRespostaTest extends TestCase
{
    use RefreshDatabase;

    private const ANTIGO = ['memory_cost' => 65536, 'time_cost' => 4, 'threads' => 1]; // perfil das senhas ja gravadas

    private function ms(callable $f): float
    {
        $t = hrtime(true);
        $f();

        return (hrtime(true) - $t) / 1e6;
    }

    /** tempo minimo de teste: bem acima do custo do hash antigo medido AQUI, para nao depender da maquina */
    private function tempoMinimoMs(): int
    {
        $antigo = password_hash('x', PASSWORD_ARGON2ID, self::ANTIGO);
        $custo = $this->ms(fn () => password_verify('y', $antigo));

        return (int) max(300, ceil($custo * 3));
    }

    private function conta(string $email, ?string $hash = null): User
    {
        return User::factory()->create(['email' => $email, 'password' => $hash ?? Hash::make('Senha#Forte2026')]);
    }

    public function test_hash_falso_tem_os_mesmos_parametros_das_senhas_novas(): void
    {
        $info = password_get_info(FortifyServiceProvider::HASH_FALSO);
        $this->assertSame('argon2id', $info['algoName']);
        $this->assertSame(config('hashing.argon2id.memory'), $info['options']['memory_cost']);
        $this->assertSame(config('hashing.argon2id.time'), $info['options']['time_cost']);
        $this->assertSame(config('hashing.argon2id.threads'), $info['options']['threads']);
        $this->assertFalse(Hash::needsRehash(FortifyServiceProvider::HASH_FALSO)); // mesmo custo de uma senha nova
        $this->assertSame([19456, 2], [config('hashing.argon2id.memory'), config('hashing.argon2id.time')]);
    }

    public function test_login_demora_o_mesmo_com_conta_nova_conta_antiga_e_conta_inexistente(): void
    {
        $T = $this->tempoMinimoMs();
        config(['seguranca.login_tempo_ms' => $T]);
        $this->conta('nova@clinica.test');
        $this->conta('antiga@clinica.test', password_hash('Senha#Forte2026', PASSWORD_ARGON2ID, self::ANTIGO));

        $tempos = [];
        foreach (['nova@clinica.test', 'antiga@clinica.test', 'nao.existe@clinica.test'] as $email) {
            RateLimiter::clear('login');
            $tempos[$email] = $this->ms(fn () => $this->post('/login', ['email' => $email, 'password' => 'errada']));
        }

        foreach ($tempos as $email => $t) {
            $this->assertGreaterThanOrEqual($T * 0.95, $t, "{$email} saiu antes do tempo minimo: ".json_encode($tempos));
        }
        $this->assertLessThan($T * 0.35, max($tempos) - min($tempos), 'diferenca entre os tres: '.json_encode($tempos));
    }

    public function test_esqueci_a_senha_demora_o_mesmo_com_e_sem_conta(): void
    {
        Notification::fake();
        config(['seguranca.esqueci_tempo_ms' => 400]);
        $this->conta('existe@clinica.test');

        $a = $this->ms(fn () => $this->post('/forgot-password', ['email' => 'existe@clinica.test']));
        $b = $this->ms(fn () => $this->post('/forgot-password', ['email' => 'nao.existe@clinica.test']));

        $this->assertGreaterThanOrEqual(380, min($a, $b), "existe={$a} inexistente={$b}");
        $this->assertLessThan(120, abs($a - $b), "existe={$a} inexistente={$b}");
        Notification::assertSentTimes(ResetPassword::class, 1);
    }

    public function test_redefinir_senha_demora_o_mesmo_e_tem_limite_por_ip(): void
    {
        config(['seguranca.redefinir_tempo_ms' => 400]);
        $u = $this->conta('existe@clinica.test');
        Password::broker()->createToken($u); // existe um token gravado: o caminho "caro" do e-mail existente
        $dados = ['token' => 'invalido', 'password' => 'Outra#Senha2026x', 'password_confirmation' => 'Outra#Senha2026x'];

        $a = $this->ms(fn () => $this->post('/reset-password', $dados + ['email' => 'existe@clinica.test']));
        $b = $this->ms(fn () => $this->post('/reset-password', $dados + ['email' => 'nao.existe@clinica.test']));

        $this->assertGreaterThanOrEqual(380, min($a, $b), "existe={$a} inexistente={$b}");
        $this->assertLessThan(120, abs($a - $b), "existe={$a} inexistente={$b}");

        config(['seguranca.redefinir_tempo_ms' => 0]);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/reset-password', $dados + ['email' => "x{$i}@clinica.test"]);
        }
        $this->post('/reset-password', $dados + ['email' => 'y@clinica.test'])->assertStatus(429);
    }

    public function test_senha_antiga_continua_valendo_e_e_regravada_no_perfil_novo(): void
    {
        $antigo = password_hash('Senha#Forte2026', PASSWORD_ARGON2ID, self::ANTIGO);
        $u = $this->conta('antiga@clinica.test', $antigo);

        $this->post('/login', ['email' => 'antiga@clinica.test', 'password' => 'Senha#Forte2026'])->assertRedirect('/paciente');

        $novo = $u->fresh()->password;
        $this->assertNotSame($antigo, $novo);
        $this->assertSame(19456, password_get_info($novo)['options']['memory_cost']);
        $this->assertTrue(Hash::check('Senha#Forte2026', $novo));
    }

    public function test_senha_errada_nao_regrava_o_hash(): void
    {
        $antigo = password_hash('Senha#Forte2026', PASSWORD_ARGON2ID, self::ANTIGO);
        $u = $this->conta('antiga@clinica.test', $antigo);
        $this->post('/login', ['email' => 'antiga@clinica.test', 'password' => 'errada']);
        $this->assertSame($antigo, $u->fresh()->password);
    }

    public function test_conta_do_google_com_bcrypt_e_regravada_em_argon2id_ao_entrar_com_senha(): void
    {
        $u = $this->conta('google@clinica.test', bcrypt('Senha#Forte2026'));
        $this->post('/login', ['email' => 'google@clinica.test', 'password' => 'Senha#Forte2026'])->assertRedirect('/paciente');
        $this->assertStringStartsWith('$argon2id$', $u->fresh()->password);
    }
}
