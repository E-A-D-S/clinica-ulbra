<?php

namespace App\Http\Controllers;

use App\Mail\CadastroPaciente;
use App\Models\AuditLog;
use App\Models\AuthorizedUser;
use Illuminate\Support\Facades\Log;
use App\Models\Patient;
use App\Models\User;
use App\Support\Acesso;
use App\Support\Rbac;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    function home()
    {
        return view('index');
    }

    function homeScreen()
    {
        return view('homeScreen');
    }

    // registra uma acao na trilha de auditoria
    private function registrarAuditoria(string $action, ?Patient $patient = null, ?string $descricao = null): void
    {
        $u = Auth::user();
        AuditLog::create([
            'user_id'      => $u?->id,
            'user_email'   => $u?->email,
            'user_role'    => $u ? ($u->getRoleNames()->first()) : null,
            'action'       => $action,
            'subject_type' => $patient ? 'Patient' : null,
            'subject_id'   => $patient?->id,
            'description'  => $descricao,
            // o IP de quem visita a demo nao e guardado: a trilha dela e publica
            'ip'           => $this->demoBloqueado() ? null : request()->ip(),
            'is_demo'      => $this->demoBloqueado(), // acoes da conta demo ficam no sandbox
        ]);
    }

    // consulta base de pacientes: a conta demo so enxerga os ficticios
    private function pacientesQuery(bool $comArquivados = false, bool $apenasArquivados = false)
    {
        $query = Patient::query();
        if ($apenasArquivados) {
            $query->onlyTrashed();
        } elseif ($comArquivados) {
            $query->withTrashed();
        }
        if ($this->demoBloqueado()) {
            $query->where('is_demo', true);
        }
        return $query;
    }

    // quem abriu o prontuario de quem: so para a equipe real (a visita da demonstracao nao polui a trilha publica)
    private function auditarAbertura(string $acao, Patient $patient, string $descricao): void
    {
        if (!$this->demoBloqueado()) {
            $this->registrarAuditoria($acao, $patient, $descricao);
        }
    }

    public function index()
    {
        // so texto: ?search[]=a (lista) nao pode derrubar a pagina
        $search = request()->input('search');
        $query = $this->pacientesQuery();
        if (is_string($search) && $search !== '') {
            $query->where('name', 'like', '%' . mb_substr($search, 0, 100) . '%');
        }
        $patient = $query->get();
        return view('admin.index', compact('patient'));
    }

    // regras de validacao reaproveitadas no cadastro e na edicao
    private function regras()
    {
        return [
            'name'           => 'required|string|max:120',
            'email'          => 'nullable|email|max:120',
            'birth_date'     => 'required|date',
            'marital_status' => 'nullable|string|max:40',
            'telephone'      => 'required|string|max:20',
            'rg'             => 'required|string|max:20',
            'cpf'            => 'required|string|max:20',
            'address'        => 'required|string|max:150',
            'Complement'     => 'nullable|string|max:60', // opcional desde 2026: pedido de quem testou o piloto
            'house_number'   => 'required|string|max:15',
            'city'           => 'required|string|max:80',
            'district'       => 'required|string|max:80',
            'time_service'   => 'required|string|max:40',
            'consultation'   => 'required|string|max:500',
            'name_father'    => 'nullable|string|max:120',
            'address_father' => 'nullable|string|max:150',
            'city_father'    => 'nullable|string|max:80',
        ];
    }

    // valida os campos do paciente. O complemento e opcional: em branco, vira texto vazio
    // (a coluna do banco nao aceita nulo)
    private function dadosDoPaciente(Request $request): array
    {
        $dados = $request->validate($this->regras());
        $dados['Complement'] = $dados['Complement'] ?? '';

        return $dados;
    }

    // Bloqueia escrita APENAS para a conta publica de demonstracao (admin@demo.com),
    // para os dados de exemplo ficarem intactos. A equipe real tem acesso normal.
    private function demoBloqueado(): bool
    {
        return (bool) optional(Auth::user())->ehDemo();
    }

    // CPF, RG e motivo da consulta nao voltam depois de um erro: assim nem passam pela sessao,
    // e a promessa de que o cadastro nao guarda nada vale tambem para o envio recusado
    private function naoDevolverDadosSensiveis(Request $request): void
    {
        $campos = ['cpf', 'rg', 'consultation'];
        if ($request->anyFilled($campos)) {
            $request->session()->flash('preencher_de_novo', true);
        }
        // o que volta para a tela sai do corpo (formulario ou JSON) e do endereco
        foreach ($campos as $campo) {
            $request->request->remove($campo);
            $request->query->remove($campo);
            $request->json()->remove($campo);
        }
    }

    public function store(Request $request)
    {
        // A conta de demonstracao nao envia o formulario publico (defesa em profundidade:
        // o middleware ProtegeContaDemo ja barra antes de chegar aqui).
        if ($this->demoBloqueado()) {
            return back()->with('paciente', 'Modo demonstração: saia da demonstração para se cadastrar.');
        }

        // honeypot anti-spam: campo escondido que so bot preenche
        if ($request->filled('website')) {
            return back();
        }

        try {
            // consentimento LGPD + e-mail obrigatorios no cadastro publico
            $request->validate([
                'consentimento' => 'accepted',
                'email'         => 'required|email|max:120',
            ], [
                'consentimento.accepted' => 'É necessário concordar com o uso dos dados para continuar.',
                'email.required'         => 'Informe um e-mail para receber a confirmação do cadastro.',
            ]);

            // validacao server-side de todos os campos
            $dados = $this->dadosDoPaciente($request);
        } catch (ValidationException $e) {
            $this->naoDevolverDadosSensiveis($request);

            throw $e;
        }

        // portfolio: tudo e conferido como no uso real, mas nada e gravado nem enviado
        if (! config('clinica.guardar_cadastro')) {
            return redirect()->route('paciente.home')->with('paciente', 'Cadastro de exemplo concluído com sucesso! Nada foi guardado nem enviado: este site é um projeto de portfólio.');
        }

        $patient = Patient::create($dados);
        $this->registrarAuditoria('paciente.cadastrar', $patient, 'Cadastro de paciente');

        // e-mails: aviso ao admin/clinica + confirmacao ao paciente.
        // Envolto em try/catch: se o envio falhar, o cadastro nao quebra nem vaza erro.
        try {
            Mail::to(config('mail.from.address'))
                ->send(new CadastroPaciente($patient, 'Novo paciente cadastrado', 'emails.admin-novo'));

            if ($patient->email) {
                Mail::to($patient->email)
                    ->send(new CadastroPaciente($patient, 'Cadastro recebido - Clínica Escola ULBRA', 'emails.confirmacao'));
            }
        } catch (\Throwable $e) {
            Log::warning('Falha ao enviar e-mail de cadastro: ' . $e->getMessage());
        }

        return redirect()->route('paciente.home')->with('paciente', 'Cadastro feito com sucesso! Enviamos uma confirmação para o seu e-mail.');
    }

    public function destroy($id)
    {
        if ($this->demoBloqueado()) {
            return back()->with('paciente', 'Modo demonstração: ações estão desabilitadas.');
        }
        $patient = Patient::find($id);
        if (!$patient) {
            return redirect()->route('paciente.index');
        }
        // soft delete: o registro sai da lista ativa mas fica guardado (prontuario)
        $patient->delete();
        $this->registrarAuditoria('paciente.arquivar', $patient, 'Paciente arquivado');
        return redirect()->route('paciente.index')->with('paciente', 'Paciente arquivado. O histórico continua guardado.');
    }

    public function edit($id)
    {
        $patient = $this->pacientesQuery()->find($id);
        if (!$patient) {
            return redirect()->route('paciente.index');
        }
        $this->auditarAbertura('paciente.abrir.edicao', $patient, 'Abriu a ficha para edição');
        return view('admin.edit', compact('patient'));
    }

    public function view($id)
    {
        $patient = $this->pacientesQuery()->find($id);
        if (!$patient) {
            return redirect()->route('paciente.index');
        }
        $this->auditarAbertura('paciente.visualizar', $patient, 'Abriu o prontuário');
        return view('admin.view', compact('patient'));
    }

    public function update(Request $request, $id)
    {
        if ($this->demoBloqueado()) {
            return back()->with('paciente', 'Modo demonstração: edições estão desabilitadas.');
        }
        $patient = Patient::findOrFail($id);

        // validacao + atualizacao so dos campos previstos (sem mass assignment)
        $dados = $this->dadosDoPaciente($request);
        $patient->update($dados);
        $this->registrarAuditoria('paciente.editar', $patient, 'Paciente editado');

        return redirect()->route('paciente.index')->with('paciente', 'Paciente atualizado com sucesso!');
    }

    public function generatePdf($id)
    {
        // withTrashed: permite imprimir o contrato tambem de paciente arquivado
        $data = $this->pacientesQuery(true)->findOrFail($id);
        $this->registrarAuditoria('paciente.imprimir.ficha', $data, 'Impressão da ficha/contrato');
        $pdf = Pdf::loadView('pdf.dicePatient', compact('data'));
        return $pdf->stream('dicePatient.pdf');
    }

    // --- Gestao de equipe (RBAC) ---

    private function usuarioEhDono(): bool
    {
        return (bool) optional(Auth::user())->hasRole('dono');
    }

    // aplica (ou remove) o papel no usuario ja existente, se houver. Conta com e-mail nao
    // verificado nao recebe papel (ver App\Support\Acesso).
    private function aplicarPapelNoUsuario(string $email, ?string $role): void
    {
        $user = User::whereRaw('lower(email) = ?', [strtolower($email)])->first();
        if ($user) {
            Acesso::aplicar($user, $role);
        }
    }

    public function usuarios()
    {
        if ($this->demoBloqueado()) {
            // conta demo: so equipe ficticia, nunca a real
            $autorizados = AuthorizedUser::where('is_demo', true)->orderBy('role')->orderBy('email')->get();
            $ehDono = true;
        } elseif ($this->usuarioEhDono()) {
            $autorizados = AuthorizedUser::where('is_demo', false)->orderBy('role')->orderBy('email')->get();
            $ehDono = true;
        } else {
            // tutor ve apenas os estagiarios que ele mesmo convidou
            $autorizados = AuthorizedUser::where('is_demo', false)->where('invited_by', Auth::id())->orderBy('email')->get();
            $ehDono = false;
        }
        return view('admin.usuarios', compact('autorizados', 'ehDono'));
    }

    public function usuariosStore(Request $request)
    {
        if ($this->demoBloqueado()) {
            return back()->with('paciente', 'Modo demonstração: ações estão desabilitadas.');
        }

        $dados = $request->validate([
            'email' => 'required|email|max:120',
            'role'  => 'required|in:tutor,estagiario',
        ], [
            'email.required' => 'Informe o e-mail da pessoa.',
            'role.in'        => 'Papel inválido.',
        ]);

        $email = strtolower(trim($dados['email']));

        // menor privilegio: tutor so pode criar estagiario
        $role = $this->usuarioEhDono() ? $dados['role'] : 'estagiario';

        // nao permite recriar/alterar um dono principal por aqui, nem a equipe ficticia
        if ($email === User::EMAIL_DEMO || str_ends_with($email, '@example.com') || Acesso::ehDonoPrincipal($email)) {
            return back()->with('paciente', 'Este e-mail não pode receber acesso por aqui.');
        }

        $existente = AuthorizedUser::whereRaw('lower(email) = ?', [$email])->first();
        if ($existente) {
            // linha ficticia nunca vira acesso real; dono nunca e alterado por esta tela
            if ($existente->is_demo || $existente->role === 'dono') {
                return back()->with('paciente', 'Este e-mail não pode receber acesso por aqui.');
            }
            // tutor so mexe em estagiario que ele mesmo convidou: nao rebaixa nem altera outro tutor
            if (!$this->usuarioEhDono() && !($existente->role === 'estagiario' && (int) $existente->invited_by === (int) Auth::id())) {
                return back()->with('paciente', 'Este e-mail já tem acesso liberado por outra pessoa.');
            }
            $existente->update(['role' => $role, 'active' => true]);
        } else {
            AuthorizedUser::create(['email' => $email, 'role' => $role, 'active' => true, 'invited_by' => Auth::id(), 'is_demo' => false]);
        }
        $this->aplicarPapelNoUsuario($email, $role);
        $this->registrarAuditoria('usuario.autorizar', null, "Autorizou {$email} como " . ($role === 'estagiario' ? 'estagiário' : $role));

        return redirect()->route('paciente.usuarios')->with('paciente', 'Acesso liberado para ' . $email . ' (' . Rbac::rotulo($role) . ').');
    }

    // valida se o usuario atual pode gerenciar aquele registro
    private function podeGerenciar(AuthorizedUser $alvo): bool
    {
        if ($alvo->is_demo || Acesso::ehDonoPrincipal($alvo->email)) {
            return false; // dono principal e equipe ficticia nao se alteram por aqui
        }
        if ($this->usuarioEhDono()) {
            return true;
        }
        // tutor: so os estagiarios que ele convidou
        return $alvo->role === 'estagiario' && (int) $alvo->invited_by === (int) Auth::id();
    }

    public function usuariosToggle($id)
    {
        if ($this->demoBloqueado()) {
            return back()->with('paciente', 'Modo demonstração: ações estão desabilitadas.');
        }
        $alvo = AuthorizedUser::findOrFail($id);
        if (!$this->podeGerenciar($alvo)) {
            return back()->with('paciente', 'Você não tem permissão para alterar este acesso.');
        }
        $alvo->active = !$alvo->active;
        $alvo->save();
        // reflete no usuario: ativo recebe o papel, inativo perde o acesso
        $this->aplicarPapelNoUsuario($alvo->email, $alvo->active ? $alvo->role : null);
        $this->registrarAuditoria('usuario.status', null, ($alvo->active ? 'Ativou' : 'Desativou') . " o acesso de {$alvo->email}");

        return back()->with('paciente', 'Acesso ' . ($alvo->active ? 'ativado' : 'desativado') . ' para ' . $alvo->email . '.');
    }

    public function usuariosDestroy($id)
    {
        if ($this->demoBloqueado()) {
            return back()->with('paciente', 'Modo demonstração: ações estão desabilitadas.');
        }
        $alvo = AuthorizedUser::findOrFail($id);
        if (!$this->podeGerenciar($alvo)) {
            return back()->with('paciente', 'Você não tem permissão para remover este acesso.');
        }
        $email = $alvo->email;
        $this->aplicarPapelNoUsuario($email, null); // remove o acesso do usuario
        $alvo->delete();
        $this->registrarAuditoria('usuario.remover', null, "Removeu o acesso de {$email}");

        return back()->with('paciente', 'Acesso removido para ' . $email . '.');
    }

    public function auditoria()
    {
        if ($this->demoBloqueado()) {
            // conta demo: so a trilha ficticia, nunca a real
            $logs = AuditLog::where('is_demo', true)->orderByDesc('created_at')->limit(300)->get()
                ->each(fn ($log) => $log->ip = null);
        } elseif ($this->usuarioEhDono()) {
            $logs = AuditLog::where('is_demo', false)->orderByDesc('created_at')->limit(300)->get();
        } else {
            // tutor: seus proprios registros + os dos estagiarios que convidou
            $emailsEstagiarios = AuthorizedUser::where('invited_by', Auth::id())->pluck('email')->toArray();
            $emailsEstagiarios[] = Auth::user()->email;
            $logs = AuditLog::where('is_demo', false)->whereIn('user_email', $emailsEstagiarios)->orderByDesc('created_at')->limit(300)->get();
        }
        return view('admin.auditoria', compact('logs'));
    }

    // Pacientes arquivados (soft-deleted). NUNCA excluimos de fato: guarda legal de prontuario.
    public function arquivados()
    {
        $patient = $this->pacientesQuery(false, true)->get();
        return view('admin.arquivados', compact('patient'));
    }

    public function restaurar($id)
    {
        if ($this->demoBloqueado()) {
            return back()->with('paciente', 'Modo demonstração: ações estão desabilitadas.');
        }
        $patient = Patient::onlyTrashed()->findOrFail($id);
        $patient->restore();
        $this->registrarAuditoria('paciente.restaurar', $patient, 'Paciente restaurado');
        return redirect()->route('paciente.index')->with('paciente', 'Paciente restaurado com sucesso.');
    }

    // --- Historico de atendimentos ---
    public function storeAtendimento(Request $request, $id)
    {
        if ($this->demoBloqueado()) {
            return back()->with('paciente', 'Modo demonstração: ações estão desabilitadas.');
        }
        $patient = Patient::findOrFail($id);
        $dados = $request->validate([
            'data_hora'    => 'required|date',
            'profissional' => 'nullable|string|max:120',
            'anotacoes'    => 'required|string|max:5000',
        ]);
        $patient->atendimentos()->create($dados);
        $this->registrarAuditoria('atendimento.registrar', $patient, 'Atendimento registrado no histórico');
        return redirect()->route('paciente.view', $patient->id)->with('paciente', 'Atendimento registrado no histórico.');
    }

    public function historicoPdf($id)
    {
        $patient = $this->pacientesQuery(true)->findOrFail($id);
        $atendimentos = $patient->atendimentos()->get();
        $this->registrarAuditoria('paciente.imprimir.historico', $patient, 'Impressão do histórico');
        $pdf = Pdf::loadView('pdf.historico', compact('patient', 'atendimentos'));
        return $pdf->stream('historico-' . $patient->id . '.pdf');
    }

    // --- Seguranca da conta (2FA + senha), tudo em portugues ---
    public function seguranca()
    {
        $user = Auth::user();
        $twoFactorAtivo = !is_null($user->two_factor_secret) && !is_null($user->two_factor_confirmed_at);
        $twoFactorPendente = !is_null($user->two_factor_secret) && is_null($user->two_factor_confirmed_at);
        return view('seguranca', compact('user', 'twoFactorAtivo', 'twoFactorPendente'));
    }

    // --- Login com Google (OAuth via Socialite) ---
    public function redirectGoogle()
    {
        return Socialite::driver('google')->redirect();
    }

    public function callbackGoogle()
    {
        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (\Throwable $e) {
            return redirect('/login')->withErrors(['email' => 'Não foi possível entrar com o Google. Tente novamente.']);
        }

        // normaliza o e-mail (minusculo + sem espacos) pra casar de forma confiavel
        $email = strtolower(trim((string) $googleUser->getEmail()));

        // a conta de demonstracao nunca entra por aqui; e-mail sem verificacao no Google tambem nao
        $raw = (array) ($googleUser->user ?? []);
        $naoVerificado = array_key_exists('email_verified', $raw) && filter_var($raw['email_verified'], FILTER_VALIDATE_BOOLEAN) === false;
        if ($email === '' || $email === User::EMAIL_DEMO || $naoVerificado) {
            return redirect('/login')->withErrors(['email' => 'Não foi possível entrar com o Google. Tente novamente.']);
        }

        $user = User::whereRaw('lower(email) = ?', [$email])->first();
        if ($user && $user->ehDemo()) {
            return redirect('/login')->withErrors(['email' => 'Não foi possível entrar com o Google. Tente novamente.']);
        }
        if ($user) {
            // conta antiga sem verificacao (criada por outra pessoa?): quem prova o e-mail assume
            Acesso::assumirContaNaoVerificada($user);
        } else {
            // forceFill: email_verified_at nao e preenchivel em massa (a versao antiga perdia esse campo)
            $user = (new User)->forceFill([
                'name' => $googleUser->getName() ?: 'Usuário Google',
                'email' => $email,
                'password' => bcrypt(Str::random(40)),
                'email_verified_at' => now(),
            ]);
            $user->save();
        }

        // papel a partir da lista de autorizados REAIS e ativos (dono/tutor/estagiario)
        $role = Acesso::sincronizar($user);

        // se havia uma sessao (por exemplo a da demonstracao), sai dela por completo antes de entrar
        if (Auth::check()) {
            Auth::guard('web')->logout();
        }
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        // com a verificacao em duas etapas ativa, o Google NAO basta: pede o codigo, como no login
        // com senha (mesma sessao parcial do Fortify). Nunca "lembrar de mim" pelo Google.
        if ($user->hasEnabledTwoFactorAuthentication()) {
            request()->session()->put(['login.id' => $user->getKey(), 'login.remember' => false]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user, false);
        request()->session()->regenerate();

        return redirect($role ? route('paciente.index') : route('paciente.homeScreen'));
    }
}
