<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PragmaRX\Google2FA\Google2FA;
use Tests\TestCase;

/**
 * O banco de producao ja existe (Neon) com senhas, segredos de 2FA e papeis gravados pelo
 * Laravel 9. Estes testes usam valores gerados PELO LARAVEL 9 ANTIGO (tests/fixtures) e provam
 * que o Laravel 13 novo continua lendo todos eles, com a mesma chave do app.
 */
class CompatibilidadeAtualizacaoTest extends TestCase
{
    use RefreshDatabase;

    private array $antes;

    protected function setUp(): void
    {
        parent::setUp();
        $this->antes = json_decode(file_get_contents(base_path('tests/fixtures/gravado-antes-da-atualizacao.json')), true);
        $this->assertSame($this->antes['app_key'], config('app.key'), 'a chave de teste tem de ser a mesma da fixture');
        $this->assertStringStartsWith('9.', $this->antes['versao_laravel']);
    }

    public function test_hash_argon2id_e_bcrypt_antigos_continuam_valendo(): void
    {
        $this->assertTrue(Hash::check($this->antes['senha'], $this->antes['hash_argon2id']));
        $this->assertTrue(Hash::check($this->antes['senha'], $this->antes['hash_bcrypt'])); // contas criadas pelo Google
        $this->assertFalse(Hash::check('outra', $this->antes['hash_argon2id']));
    }

    public function test_login_com_senha_gravada_antes(): void
    {
        foreach (['hash_argon2id', 'hash_bcrypt'] as $i => $campo) {
            $u = User::factory()->create(['email' => "antigo{$i}@clinica.test", 'password' => $this->antes[$campo]]);
            $this->post('/login', ['email' => $u->email, 'password' => $this->antes['senha']])->assertRedirect('/paciente');
            $this->assertAuthenticatedAs($u);
            auth()->logout();
        }
    }

    public function test_segredo_e_codigos_de_2fa_gravados_antes_ainda_abrem(): void
    {
        $u = User::factory()->create([
            'email' => 'dois@clinica.test',
            'two_factor_secret' => $this->antes['dois_fatores_secret'],
            'two_factor_recovery_codes' => $this->antes['dois_fatores_codigos'],
            'two_factor_confirmed_at' => now(),
        ]);

        $this->assertSame($this->antes['dois_fatores_secret_texto'], decrypt($u->two_factor_secret));
        $this->assertSame(['codigo-aaaa-1111', 'codigo-bbbb-2222'], $u->recoveryCodes());

        // entra com senha e depois com o codigo gerado do segredo antigo
        $this->post('/login', ['email' => $u->email, 'password' => 'password'])->assertRedirect(route('two-factor.login'));
        $this->assertGuest();
        $codigo = (new Google2FA())->getCurrentOtp($this->antes['dois_fatores_secret_texto']);
        $this->post('/two-factor-challenge', ['code' => $codigo])->assertRedirect('/paciente');
        $this->assertAuthenticatedAs($u);
    }

    public function test_codigo_de_recuperacao_antigo_funciona_uma_vez(): void
    {
        $u = User::factory()->create([
            'email' => 'rec@clinica.test',
            'two_factor_secret' => $this->antes['dois_fatores_secret'],
            'two_factor_recovery_codes' => $this->antes['dois_fatores_codigos'],
            'two_factor_confirmed_at' => now(),
        ]);
        $this->post('/login', ['email' => $u->email, 'password' => 'password']);
        $this->post('/two-factor-challenge', ['recovery_code' => 'codigo-aaaa-1111'])->assertRedirect('/paciente');
        $this->assertNotContains('codigo-aaaa-1111', $u->fresh()->recoveryCodes());
        $this->assertContains('codigo-bbbb-2222', $u->fresh()->recoveryCodes());
    }

    public function test_papeis_gravados_pelo_pacote_antigo_continuam_valendo(): void
    {
        // linhas escritas como o spatie/laravel-permission 5 gravava (tabelas ja existentes em producao)
        $u = User::factory()->create(['email' => 'papel@clinica.test']);
        $perm = DB::table('permissions')->insertGetId(['name' => 'pacientes.ver', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        $papel = DB::table('roles')->insertGetId(['name' => 'tutor', 'guard_name' => 'web', 'created_at' => now(), 'updated_at' => now()]);
        DB::table('role_has_permissions')->insert(['permission_id' => $perm, 'role_id' => $papel]);
        DB::table('model_has_roles')->insert(['role_id' => $papel, 'model_type' => 'App\\Models\\User', 'model_id' => $u->id]);

        $this->assertTrue($u->fresh()->hasRole('tutor'));
        $this->assertTrue($u->fresh()->can('pacientes.ver'));
        $this->assertFalse($u->fresh()->can('pacientes.arquivar'));
        // e o sincronizador (usado a cada deploy) reaproveita as linhas, sem duplicar
        Rbac::sincronizar();
        $this->assertSame(1, DB::table('roles')->where('name', 'tutor')->count());
        $this->assertTrue($u->fresh()->hasRole('tutor'));
    }

    public function test_as_migracoes_antigas_continuam_com_o_mesmo_nome(): void
    {
        // o banco de producao guarda o NOME de cada migracao ja aplicada: renomear faria rodar de novo
        $esperadas = [
            '2014_10_12_000000_create_users_table', '2014_10_12_100000_create_password_resets_table',
            '2014_10_12_200000_add_two_factor_columns_to_users_table', '2019_08_19_000000_create_failed_jobs_table',
            '2019_12_14_000001_create_personal_access_tokens_table', '2022_10_20_235851_create_patients_table',
            '2022_10_28_185439_create_sessions_table', '2022_10_28_203635_create_permission_tables',
            '2022_11_01_000000_add_soft_deletes_to_patients', '2022_11_02_000000_add_email_to_patients',
            '2022_11_03_000000_create_atendimentos_table', '2022_11_04_create_authorized_users_table',
            '2022_11_05_create_audit_logs_table', '2022_11_06_add_is_demo_flags',
        ];
        $rodadas = DB::table('migrations')->pluck('migration')->all();
        foreach ($esperadas as $nome) {
            $this->assertContains($nome, $rodadas);
            $this->assertFileExists(database_path("migrations/{$nome}.php"));
        }
    }

    public function test_banco_novo_tem_as_colunas_que_o_codigo_usa(): void
    {
        $colunas = fn (string $t) => \Illuminate\Support\Facades\Schema::getColumnListing($t);
        foreach (['two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'password', 'email'] as $c) {
            $this->assertContains($c, $colunas('users'));
        }
        foreach (['is_demo', 'deleted_at', 'email'] as $c) {
            $this->assertContains($c, $colunas('patients'));
        }
        $this->assertContains('is_demo', $colunas('authorized_users'));
        $this->assertContains('is_demo', $colunas('audit_logs'));
        $this->assertContains('password_resets', array_column(\Illuminate\Support\Facades\Schema::getTables(), 'name'));
    }

    public function test_pdf_do_dompdf_novo_sai_completo(): void
    {
        $p = new \App\Models\Patient(['name' => 'Fulano de Tal', 'rg' => '00.000.001-0']);
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.dicePatient', ['data' => $p])->output();

        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(1, preg_match('#/Type\s*/Pages.*?/Count\s+3\b#s', $pdf), 'contrato+consentimento em 2 paginas e termo de compromisso em 1');
        $this->assertStringContainsString('/Subtype /Image', $pdf, 'o logotipo da ULBRA entra no PDF');
        $this->assertStringStartsWith('v3.', \Composer\InstalledVersions::getPrettyVersion('dompdf/dompdf'));
    }

    public function test_migracao_nova_aumenta_colunas_sem_perder_nenhum_dado(): void
    {
        // volta ao banco como esta em producao (sem a migracao nova), grava dados, e atualiza
        $this->artisan('migrate:rollback', ['--step' => 1])->assertSuccessful();
        $this->assertNotContains('2026_12_22_000000_amplia_colunas_do_paciente', DB::table('migrations')->pluck('migration')->all());

        $dados = [
            'name' => str_repeat('n', 100), 'email' => 'a@b.test', 'birth_date' => '1990-01-01', 'telephone' => '1', 'rg' => '2', 'cpf' => '3',
            'address' => str_repeat('a', 50), 'Complement' => 'c', 'house_number' => '4', 'city' => 'd', 'district' => 'e',
            'time_service' => 'f', 'consultation' => str_repeat('q', 100), 'name_father' => str_repeat('p', 100), 'address_father' => str_repeat('r', 100),
            'created_at' => now(), 'updated_at' => now(), 'is_demo' => false,
        ];
        $id = DB::table('patients')->insertGetId($dados);

        $this->artisan('migrate')->assertSuccessful();

        $depois = (array) DB::table('patients')->find($id);
        foreach (['name', 'address', 'consultation', 'name_father', 'address_father', 'telephone', 'cpf', 'email'] as $campo) {
            $this->assertSame($dados[$campo], $depois[$campo], "{$campo} intacto");
        }
        // e agora cabem os tamanhos que a validacao aceita
        DB::table('patients')->where('id', $id)->update(['consultation' => str_repeat('q', 500), 'address' => str_repeat('a', 150)]);
        $this->assertSame(500, strlen(DB::table('patients')->find($id)->consultation));
    }
}
