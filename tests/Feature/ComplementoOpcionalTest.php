<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use App\Support\Rbac;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

// Quem testou o piloto em 2022 pediu que o complemento do endereco nao fosse obrigatorio
class ComplementoOpcionalTest extends TestCase
{
    use RefreshDatabase;

    private function dados(array $over = []): array
    {
        return array_merge([
            'name' => 'Pessoa Ficticia', 'email' => 'pessoa@clinica.test', 'birth_date' => '1990-01-01',
            'telephone' => '(00) 90000-0000', 'rg' => '0', 'cpf' => '0', 'address' => 'Rua Um', 'Complement' => '',
            'house_number' => '1', 'city' => 'Cidade', 'district' => 'Bairro', 'time_service' => '14:00',
            'consultation' => 'exemplo', 'consentimento' => '1',
        ], $over);
    }

    public function test_cadastro_sem_complemento_e_aceito_e_gravado_em_branco(): void
    {
        config(['clinica.guardar_cadastro' => true]);
        Mail::fake();

        $this->post('/paciente/store', $this->dados())->assertSessionHasNoErrors()->assertRedirect();
        $semCampo = $this->dados(['name' => 'Sem O Campo']);
        unset($semCampo['Complement']);
        $this->post('/paciente/store', $semCampo)->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame(['', ''], Patient::withoutGlobalScopes()->orderBy('id')->pluck('Complement')->all());
    }

    public function test_edicao_aceita_apagar_o_complemento_e_o_contrato_continua_abrindo(): void
    {
        Rbac::sincronizar();
        $dono = User::create(['name' => 'Dono', 'email' => 'dono@clinica.test', 'password' => bcrypt('senha1234'), 'email_verified_at' => now()]);
        $dono->syncRoles(['dono']);
        $p = Patient::create(\Illuminate\Support\Arr::except($this->dados(['Complement' => 'Apto 2']), 'consentimento'));

        $this->actingAs($dono->fresh())->put(route('paciente.update', $p->id), $this->dados())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('', $p->fresh()->Complement);
        $this->assertStringContainsString('complemento: <span class="fill"></span>', view('pdf.dicePatient', ['data' => $p->fresh()])->render());
    }
}
