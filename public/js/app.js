/* Clínica Escola · comportamento comum: tema, máscara, confirmação antes de enviar, regra do responsável e erro embaixo do campo. */
(function () {
  'use strict';
  var h = document.documentElement;
  function rotuloTema() {
    var escuro = h.getAttribute('data-theme') === 'dark';
    document.querySelectorAll('[data-alternar-tema]').forEach(function (b) { b.setAttribute('aria-label', escuro ? 'Usar tema claro' : 'Usar tema escuro'); });
  }
  document.querySelectorAll('[data-alternar-tema]').forEach(function (b) {
    b.addEventListener('click', function () {
      var p = h.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      h.setAttribute('data-theme', p); try { localStorage.setItem('tema', p); } catch (e) {}
      rotuloTema();
    });
  });
  rotuloTema();

  document.querySelectorAll('[data-mask]').forEach(function (el) {
    var pat = el.getAttribute('data-mask');
    el.addEventListener('input', function () {
      var v = el.value.replace(/\D/g, ''), out = '', i = 0;
      for (var j = 0; j < pat.length && i < v.length; j++) out += (pat[j] === '0') ? v[i++] : pat[j];
      el.value = out;
    });
  });

  /* confirmação antes de enviar (substitui onsubmit="return confirm(...)") */
  document.addEventListener('submit', function (ev) {
    var msg = ev.target && ev.target.getAttribute && ev.target.getAttribute('data-confirmar');
    if (msg && !window.confirm(msg)) ev.preventDefault();
  });

  /* responsável: como em 2022, obrigatório só para menor de 18 anos */
  var data = document.getElementById('f-birth_date'), bloco = document.getElementById('bloco-responsavel');
  if (data && bloco) {
    var campos = bloco.querySelectorAll('input');
    var idade = function (iso) {
      var p = iso.split('-'); if (p.length !== 3) return null;
      var n = new Date(+p[0], +p[1] - 1, +p[2]), hj = new Date(); if (isNaN(n.getTime())) return null;
      var a = hj.getFullYear() - n.getFullYear();
      if (hj.getMonth() < n.getMonth() || (hj.getMonth() === n.getMonth() && hj.getDate() < n.getDate())) a--;
      return a;
    };
    var atualizar = function () {
      var a = data.value ? idade(data.value) : null;
      bloco.hidden = a !== null && a >= 18;
      campos.forEach(function (c) { c.required = a !== null && a < 18; });
    };
    data.addEventListener('input', atualizar); data.addEventListener('change', atualizar); atualizar();
  }

  /* Erro embaixo do campo: um aviso por campo, com o texto do próprio navegador, que some quando o campo fica certo.
     Usa validity.valid e nunca checkValidity(): esse dispara o evento 'invalid' de novo e multiplica o aviso (defeito da rodada 1). */
  document.querySelectorAll('form[data-ajuda-erro]').forEach(function (f) {
    f.noValidate = true; /* sem JS, vale a conferência do navegador */
    var campos = [].slice.call(f.elements).filter(function (c) { return c.willValidate && c.id; });
    function marca(c) {
      var id = c.id + '-erro', p = document.getElementById(id);
      if (c.validity.valid) { c.removeAttribute('aria-invalid'); c.removeAttribute('aria-describedby'); if (p) p.remove(); return true; }
      if (p) p.removeAttribute('data-servidor');
      if (!p) { p = document.createElement('p'); p.className = 'erro-campo'; p.id = id; (c.type === 'checkbox' ? c.closest('label') : c).insertAdjacentElement('afterend', p); }
      p.textContent = c.validationMessage; c.setAttribute('aria-invalid', 'true'); c.setAttribute('aria-describedby', id); return false;
    }
    f.addEventListener('submit', function (e) {
      var ruins = campos.filter(function (c) { return !marca(c); });
      if (!ruins.length) return;
      e.preventDefault(); e.stopPropagation();
      ruins[0].focus({ preventScroll: true }); (ruins[0].closest('.campo') || ruins[0].closest('label')).scrollIntoView({ block: 'start' });
    });
    /* o bloco do responsável pode deixar de ser obrigatório quando a data muda: por isso confere todos os marcados */
    ['input', 'change'].forEach(function (ev) { f.addEventListener(ev, function (e) {
      campos.forEach(function (c) {
        var p = document.getElementById(c.id + '-erro');
        /* aviso que veio do servidor só sai quando a pessoa mexe naquele campo: o navegador não sabe o motivo dele */
        if (c.getAttribute('aria-invalid') && (e.target === c || !(p && p.hasAttribute('data-servidor')))) marca(c);
      });
    }); });
  });

  /* voltou do servidor com erro: leva a pessoa ao primeiro campo marcado */
  var ruim = document.querySelector('[aria-invalid="true"]');
  if (ruim) { ruim.focus({ preventScroll: true }); (ruim.closest('.campo') || ruim.closest('label') || ruim).scrollIntoView({ block: 'start' }); }
})();
