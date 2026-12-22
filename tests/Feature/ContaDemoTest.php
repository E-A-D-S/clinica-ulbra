<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\AuthorizedUser;
use App\Models\Patient;
use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * A conta de demonstracao e somente leitura e nao altera os proprios dados de acesso.
 */
class ContaDemoTest extends TestCase
{
    use RefreshDatabase;

    private User $demo;

    protected function setUp(): void
    {
        parent::setUp();
        Rbac::sincronizar();
        $this->demo = User::factory()->create(['email' => 'admin@demo.com', 'password' => Hash::make('senha1234')]);
        $this->demo->syncRoles(['demo']);
    }

    public function test_demo_nao_altera_o_proprio_perfil()
    {
        Patient::create([
            'name' => 'Paciente Fora Da Demo', 'birth_date' => '1990-01-01', 'telephone' => '0', 'rg' => '0', 'cpf' => '0',
            'address' => 'x', 'Complement' => 'x', 'house_number' => '1', 'city' => 'x', 'district' => 'x',
            'time_service' => 'x', 'consultation' => 'x', 'is_demo' => false,
        ]);

        $this->actingAs($this->demo)->put('/user/profile-information', ['name' => 'X', 'email' => 'outro@exemplo.com']);

        $this->assertSame('admin@demo.com', $this->demo->fresh()->email);
        $this->actingAs($this->demo->fresh())->get('/paciente')->assertOk()->assertDontSee('Paciente Fora Da Demo');
    }

    public function test_demo_nao_troca_a_senha_publica()
    {
        $this->actingAs($this->demo)->put('/user/password', [
            'current_password' => 'senha1234', 'password' => 'Outra#Senha2026x', 'password_confirmation' => 'Outra#Senha2026x',
        ]);
        $this->assertTrue(Hash::check('senha1234', $this->demo->fresh()->password));
    }

    public function test_demo_nao_ativa_2fa()
    {
        $this->actingAs($this->demo)->post('/user/two-factor-authentication');
        $this->assertNull($this->demo->fresh()->two_factor_secret);
    }

    public function test_usuario_da_equipe_nao_troca_o_proprio_email()
    {
        $u = User::factory()->create(['email' => 'estagiaria@exemplo.com']);
        $u->syncRoles(['estagiario']);
        $this->actingAs($u)->put('/user/profile-information', ['name' => 'X', 'email' => 'dono@exemplo.com']);
        $this->assertSame('estagiaria@exemplo.com', $u->fresh()->email);
    }

    private const MARCA = 'SIGILO-REAL';

    private function dadosReais(): Patient
    {
        $p = Patient::create([
            'name' => self::MARCA, 'email' => self::MARCA . '@x.com', 'birth_date' => '1990-01-01', 'telephone' => self::MARCA,
            'rg' => self::MARCA, 'cpf' => self::MARCA, 'address' => 'x', 'Complement' => 'x', 'house_number' => '1',
            'city' => 'x', 'district' => 'x', 'time_service' => 'x', 'consultation' => self::MARCA, 'is_demo' => false,
        ]);
        $p->atendimentos()->create(['data_hora' => now(), 'anotacoes' => self::MARCA]);
        AuthorizedUser::create(['email' => self::MARCA . '@x.com', 'role' => 'tutor', 'active' => true, 'is_demo' => false]);
        AuditLog::create(['user_email' => self::MARCA, 'action' => 'x', 'description' => self::MARCA, 'ip' => '198.51.100.7', 'is_demo' => false]);
        AuditLog::create(['user_email' => 'admin@demo.com', 'action' => 'x', 'description' => 'visita', 'ip' => '198.51.100.8', 'is_demo' => true]);

        return $p;
    }

    private function foto(): array
    {
        // remember_token fica de fora: sair do sistema renova esse token
        $foto = [];
        foreach (['patients', 'atendimentos', 'authorized_users', 'users', 'model_has_roles', 'model_has_permissions'] as $tabela) {
            $foto[$tabela] = DB::table($tabela)->get()->map(fn ($l) => collect($l)->except('remember_token'))->toJson();
        }

        return $foto;
    }

    // cada tentativa de fuga: a conta como e, com o e-mail trocado e com o papel de dono
    public function variacoes(): array
    {
        return ['normal' => ['admin@demo.com', 'demo'], 'e-mail trocado' => ['outro@x.com', 'demo'], 'papel de dono' => ['admin@demo.com', 'dono']];
    }

    /** @dataProvider variacoes */
    public function test_demo_nao_le_nada_real_em_nenhuma_rota(string $email, string $papel)
    {
        $real = $this->dadosReais();
        $this->demo->forceFill(['email' => $email])->save();
        $this->demo->syncRoles([$papel]);
        $visitadas = 0;

        foreach (Route::getRoutes() as $rota) {
            if (! in_array('GET', $rota->methods()) || str_contains($rota->uri(), 'google') || str_starts_with($rota->uri(), '_')) {
                continue;
            }
            $url = '/' . preg_replace('/\{[^}]+\}/', (string) $real->id, $rota->uri());
            $corpo = (string) $this->actingAs($this->demo->fresh())->get($url . '?search=SIGILO')->getContent();
            $corpo .= (string) $this->actingAs($this->demo->fresh())->get($url)->getContent();
            $this->assertStringNotContainsString('value="' . self::MARCA, $corpo, $url);
            $this->assertStringNotContainsString(self::MARCA, $corpo, $url);
            $this->assertStringNotContainsString('198.51.100.', $corpo, $url);
            $visitadas++;
        }
        $this->assertGreaterThan(15, $visitadas);
    }

    /** @dataProvider variacoes */
    public function test_demo_nao_muda_nada_em_nenhuma_rota(string $email, string $papel)
    {
        $real = $this->dadosReais();
        $this->demo->forceFill(['email' => $email])->save();
        $this->demo->syncRoles([$papel]);
        $antes = $this->foto();
        $tentativas = 0;

        foreach (Route::getRoutes() as $rota) {
            foreach (array_diff($rota->methods(), ['GET', 'HEAD', 'OPTIONS']) as $metodo) {
                if ($rota->getName() === 'paciente.store' || str_starts_with($rota->uri(), '_')) {
                    continue; // formulario publico: qualquer visitante pode enviar
                }
                $url = '/' . preg_replace('/\{[^}]+\}/', (string) $real->id, $rota->uri());
                $this->actingAs($this->demo->fresh())->call($metodo, $url, [
                    'email' => 'admin@demo.com', 'role' => 'dono', 'name' => 'x', 'is_demo' => 0, 'active' => 1,
                    'current_password' => 'senha1234', 'password' => 'Outra#Senha2026x', 'password_confirmation' => 'Outra#Senha2026x',
                    'data_hora' => '2026-01-01', 'anotacoes' => 'x',
                ]);
                $this->assertSame($antes, $this->foto(), "$metodo $url");
                $tentativas++;
            }
        }
        $this->assertGreaterThan(15, $tentativas);
    }

    public function test_equipe_nao_consegue_dar_papel_real_para_a_demo()
    {
        $dono = User::factory()->create(['email' => 'dono@exemplo.com']);
        $dono->syncRoles(['dono']);
        $this->actingAs($dono)->post('/paciente/usuarios', ['email' => 'admin@demo.com', 'role' => 'tutor']);
        $this->assertSame(['demo'], $this->demo->fresh()->getRoleNames()->all());
    }

    public function test_seeder_tira_o_acesso_de_conta_sem_autorizacao()
    {
        $solta = User::factory()->create(['email' => 'solta@exemplo.com']);
        $solta->syncRoles(['dono']);
        $solta->givePermissionTo('admin');
        $this->demo->syncRoles(['dono']);
        $this->demo->givePermissionTo('admin');

        $this->seed();

        $this->assertCount(0, $solta->fresh()->getAllPermissions());
        $this->assertSame(['demo'], $this->demo->fresh()->getRoleNames()->all());
        $this->assertFalse($this->demo->fresh()->can('admin'));
    }
}
