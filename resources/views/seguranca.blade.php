@extends('layout')
@section('title','Segurança da conta')
@section('content')

<div class="painel-faixa">
  <h1>Segurança da conta</h1>
  <p class="painel-sub"><span>Proteja seu acesso</span> <a href="{{ route('paciente.index') }}">Voltar ao painel</a></p>
</div>

<div class="painel">
<div class="painel-corpo pilha estreito">

{{-- ================= Verificação em duas etapas (2FA) ================= --}}
<section class="quadro miolo">
  <h2>Verificação em duas etapas</h2>
  <p class="apoio">
    Adicione uma camada extra de segurança. Além da senha, será pedido um código do seu aplicativo autenticador
    (Google Authenticator, Microsoft Authenticator, Authy, entre outros).
  </p>

  {{-- estado atual --}}
  <div id="status-2fa">
    @if($twoFactorAtivo)
      <span class="marca-papel estado">Ativada</span>
    @elseif($twoFactorPendente)
      <span class="marca-papel">Configuração em andamento</span>
    @else
      <span class="marca-papel estado-nao">Desativada</span>
    @endif
  </div>

  <div id="alerta-2fa"></div>

  {{-- pedido de senha antes de mexer no 2FA (aparece quando o servidor responde 423) --}}
  <div id="confirmar-senha" hidden class="caixa-senha" role="alertdialog" aria-labelledby="confirmar-senha-titulo">
    <p id="confirmar-senha-titulo"><b>Confirme sua senha para continuar.</b></p>
    <div class="campo curta">
      <label for="senha-confirmacao">Senha</label>
      <input class="entrada" id="senha-confirmacao" type="password" autocomplete="current-password">
    </div>
    <p id="senha-confirmacao-erro" class="erro-campo" role="alert"></p>
    <div class="acoes">
      <button class="botao botao-forte" type="button" id="senha-confirmacao-ok">Confirmar</button>
      <button class="botao botao-linha" type="button" id="senha-confirmacao-cancelar">Cancelar</button>
    </div>
  </div>

  {{-- botões conforme o estado --}}
  <div id="acoes-2fa">
    @if($twoFactorAtivo)
      <div class="acoes">
        <button class="botao botao-linha" type="button" data-acao="verCodigos">Ver códigos de recuperação</button>
        <button class="botao botao-linha" type="button" data-acao="desativar2fa">Desativar</button>
      </div>
    @elseif(!$twoFactorPendente)
      <button class="botao botao-passo" type="button" data-acao="ativar2fa">Ativar verificação em duas etapas</button>
    @endif
  </div>

  {{-- área de configuração (QR + código) --}}
  <div id="setup-2fa" class="miolo-interno pilha" @unless($twoFactorPendente) hidden @endunless>
    <p class="apoio">1. Abra seu aplicativo autenticador e escaneie o QR code abaixo (ou digite a chave manualmente).</p>
    <div id="qr-2fa" class="qr"></div>
    <p class="apoio">Chave manual:<br><code id="chave-2fa" class="chave"></code></p>

    <div class="campo curta">
      <label for="codigo-2fa">2. Digite o código de 6 dígitos do app</label>
      <input class="entrada" id="codigo-2fa" inputmode="numeric" autocomplete="one-time-code" maxlength="6" placeholder="000000">
    </div>
    <div class="acoes">
      <button class="botao botao-passo" type="button" data-acao="confirmar2fa">Confirmar e ativar</button>
      <button class="botao botao-linha" type="button" data-acao="cancelar2fa">Cancelar</button>
    </div>
  </div>

  {{-- códigos de recuperação --}}
  <div id="recuperacao-2fa" hidden>
    <p class="apoio">
      Guarde estes códigos de recuperação em um lugar seguro. Cada um pode ser usado uma vez caso você perca o acesso ao aplicativo.
    </p>
    <ul id="lista-codigos" class="codigos"></ul>
  </div>
</section>

{{-- ================= Alterar senha ================= --}}
<section class="quadro miolo">
  <h2>Alterar senha</h2>
  <p class="apoio">
    Use uma senha forte: no mínimo 10 caracteres, com maiúsculas, minúsculas, números e símbolos.
    Quem entra pelo Google e não tem senha pode defini-la pela opção <a href="{{ route('password.request') }}">Esqueci a senha</a>.
  </p>

  <div id="alerta-senha"></div>

  <form id="form-senha" class="form-interno">
    <div class="grade">
      <div class="campo c3">
        <label for="current_password">Senha atual</label>
        <input class="entrada" id="current_password" type="password" autocomplete="current-password" required>
      </div>
    </div>
    <div class="grade">
      <div class="campo c3">
        <label for="password">Nova senha</label>
        <input class="entrada" id="password" type="password" autocomplete="new-password" required>
      </div>
      <div class="campo c3">
        <label for="password_confirmation">Confirmar nova senha</label>
        <input class="entrada" id="password_confirmation" type="password" autocomplete="new-password" required>
      </div>
    </div>
    <button class="botao {{ $twoFactorAtivo ? 'botao-passo' : 'botao-forte' }}" type="submit">Salvar nova senha</button>
  </form>
</section>

</div>
</div>

<div id="dados-seguranca" data-pendente="{{ $twoFactorPendente ? '1' : '0' }}" data-ativo="{{ $twoFactorAtivo ? '1' : '0' }}" hidden></div>
@endsection
@section('scripts')
  <script src="@ativo('js/seguranca.js')" defer></script>
@endsection
