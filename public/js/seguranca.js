/* Tela "Segurança da conta": 2FA e troca de senha. Sem script dentro da página (CSP). */
(function () {
  var CSRF = document.querySelector('meta[name="csrf-token"]').content;
  var cabecalhos = { 'X-CSRF-TOKEN': CSRF, 'Accept': 'application/json', 'Content-Type': 'application/json' };
  var json = { 'Accept': 'application/json' };

  function aviso(id, texto, tipo) {
    var caixa = document.createElement('div');
    caixa.className = 'aviso ' + (tipo === 'success' ? 'aviso-certo' : 'aviso-erro');
    caixa.setAttribute('role', 'alert');
    // texto puro: nada vindo do servidor vira HTML. Uma lista vira uma linha por frase
    var frases = [].concat(texto);
    if (frases.length === 1) { caixa.textContent = frases[0]; }
    else {
      caixa.className += ' aviso-lista';
      frases.forEach(function (f) { var p = document.createElement('p'); p.textContent = f; caixa.appendChild(p); });
    }
    var alvo = document.getElementById(id);
    alvo.replaceChildren(caixa);
  }

  /* Mexer no 2FA pede a senha de novo (o servidor responde 423). Mostra o campo de senha
     da propria tela, confirma em /user/confirm-password e repete o pedido uma vez. */
  function pedirSenha() {
    return new Promise(function (resolve) {
      var caixa = document.getElementById('confirmar-senha');
      var campo = document.getElementById('senha-confirmacao');
      var ok = document.getElementById('senha-confirmacao-ok');
      var cancelar = document.getElementById('senha-confirmacao-cancelar');
      var erro = document.getElementById('senha-confirmacao-erro');
      caixa.hidden = false;
      campo.value = '';
      erro.textContent = '';
      campo.focus();
      function fechar(resultado) {
        caixa.hidden = true;
        ok.removeEventListener('click', enviar);
        cancelar.removeEventListener('click', desistir);
        resolve(resultado);
      }
      function desistir() { fechar(false); }
      async function enviar() {
        var r = await fetch('/user/confirm-password', { method: 'POST', headers: cabecalhos, body: JSON.stringify({ password: campo.value }) });
        if (r.ok) { fechar(true); } else { erro.textContent = 'Senha incorreta. Tente de novo.'; campo.focus(); }
      }
      ok.addEventListener('click', enviar);
      cancelar.addEventListener('click', desistir);
    });
  }

  async function chamar(url, opcoes) {
    var r = await fetch(url, opcoes);
    if (r.status === 423 && await pedirSenha()) {
      r = await fetch(url, opcoes);
    }
    return r;
  }

  async function carregarQr() {
    var qr = await (await chamar('/user/two-factor-qr-code', { headers: json })).json();
    // o SVG do QR vem do proprio servidor (biblioteca do 2FA), nunca de entrada de usuario
    document.getElementById('qr-2fa').innerHTML = qr.svg;
    var chave = await (await chamar('/user/two-factor-secret-key', { headers: json })).json();
    document.getElementById('chave-2fa').textContent = chave.secretKey;
  }

  async function ativar2fa() {
    try {
      var r = await chamar('/user/two-factor-authentication', { method: 'POST', headers: cabecalhos });
      if (!r.ok) throw new Error();
      await carregarQr();
      document.getElementById('acoes-2fa').hidden = true;
      document.getElementById('setup-2fa').hidden = false;
    } catch (e) {
      aviso('alerta-2fa', 'Não foi possível iniciar a ativação. Tente novamente.');
    }
  }

  async function confirmar2fa() {
    var code = document.getElementById('codigo-2fa').value.trim();
    if (!/^[0-9]{6}$/.test(code)) { aviso('alerta-2fa', 'Digite o código de 6 dígitos do aplicativo.'); return; }
    var r = await chamar('/user/confirmed-two-factor-authentication', {
      method: 'POST', headers: cabecalhos, body: JSON.stringify({ code: code })
    });
    if (r.ok) {
      // recarrega para a tela mostrar o estado certo; a marca (sem nenhum código) pede a confirmação e os códigos
      try { sessionStorage.setItem('2fa-ativado', '1'); } catch (e) {}
      location.reload();
    } else {
      aviso('alerta-2fa', 'Código inválido. Verifique o horário do celular e tente o código atual do app.');
    }
  }

  async function cancelar2fa() {
    await chamar('/user/two-factor-authentication', { method: 'DELETE', headers: cabecalhos });
    location.reload();
  }

  async function desativar2fa() {
    if (!window.confirm('Desativar a verificação em duas etapas desta conta?')) return;
    await chamar('/user/two-factor-authentication', { method: 'DELETE', headers: cabecalhos });
    location.reload();
  }

  async function verCodigos() {
    var codigos = await (await chamar('/user/two-factor-recovery-codes', { headers: json })).json();
    var lista = document.getElementById('lista-codigos');
    lista.replaceChildren.apply(lista, codigos.map(function (c) {
      var li = document.createElement('li');
      li.textContent = c;
      return li;
    }));
    document.getElementById('recuperacao-2fa').hidden = false;
  }

  async function alterarSenha(ev) {
    ev.preventDefault();
    var r = await fetch('/user/password', {
      method: 'PUT', headers: cabecalhos,
      body: JSON.stringify({
        current_password: document.getElementById('current_password').value,
        password: document.getElementById('password').value,
        password_confirmation: document.getElementById('password_confirmation').value
      })
    });
    if (r.ok) {
      aviso('alerta-senha', 'Senha alterada com sucesso.', 'success');
      document.getElementById('form-senha').reset();
    } else {
      var msg = 'Não foi possível alterar a senha. Verifique os dados.';
      try {
        var j = await r.json();
        if (j.errors) msg = [].concat.apply([], Object.keys(j.errors).map(function (k) { return j.errors[k]; }));
      } catch (e) {}
      aviso('alerta-senha', msg);
    }
  }

  var acoes = { ativar2fa: ativar2fa, confirmar2fa: confirmar2fa, cancelar2fa: cancelar2fa, desativar2fa: desativar2fa, verCodigos: verCodigos };
  document.addEventListener('click', function (ev) {
    var botao = ev.target.closest('[data-acao]');
    if (botao && acoes[botao.getAttribute('data-acao')]) acoes[botao.getAttribute('data-acao')]();
  });
  var formSenha = document.getElementById('form-senha');
  if (formSenha) formSenha.addEventListener('submit', alterarSenha);

  // se a configuração estava pendente, já carrega o QR ao abrir a página
  var dados = document.getElementById('dados-seguranca');
  if (dados && dados.getAttribute('data-pendente') === '1') carregarQr();

  /* logo depois de ativar: diz que deu certo e mostra os códigos, pedidos ao mesmo endereço protegido de "Ver códigos" (nada fica guardado no navegador) */
  var acabou = false;
  try { acabou = sessionStorage.getItem('2fa-ativado') === '1'; sessionStorage.removeItem('2fa-ativado'); } catch (e) {}
  if (acabou && dados && dados.getAttribute('data-ativo') === '1') {
    aviso('alerta-2fa', 'Verificação em duas etapas ativada. Guarde os códigos de recuperação abaixo.', 'success');
    verCodigos().then(function () { document.getElementById('alerta-2fa').scrollIntoView({ block: 'start' }); });
  }
})();
