/* tema claro/escuro */
(function () {
  var KEY = 'tema';

  function pintarIcone() {
    var el = document.querySelector('.theme-icon');
    if (el) el.textContent = document.documentElement.getAttribute('data-theme') === 'dark' ? '☀️' : '🌙';
  }

  function alternarTema() {
    var atual = document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    var proximo = atual === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', proximo);
    try { localStorage.setItem(KEY, proximo); } catch (e) {}
    pintarIcone();
  }

  document.addEventListener('DOMContentLoaded', function () {
    pintarIcone();
    document.querySelectorAll('[data-alternar-tema]').forEach(function (b) {
      b.addEventListener('click', alternarTema);
    });
  });
})();

/* mascaras simples de input (sem jQuery nem CDN) */
(function () {
  function mascara(el, pat) {
    el.addEventListener('input', function () {
      var v = el.value.replace(/\D/g, ''), out = '', i = 0;
      for (var j = 0; j < pat.length && i < v.length; j++) {
        out += (pat[j] === '0') ? v[i++] : pat[j];
      }
      el.value = out;
    });
  }
  document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-mask]').forEach(function (el) {
      mascara(el, el.getAttribute('data-mask'));
    });
  });
})();

/* confirmacao antes de enviar (substitui onsubmit="return confirm(...)") */
document.addEventListener('submit', function (ev) {
  var msg = ev.target && ev.target.getAttribute && ev.target.getAttribute('data-confirmar');
  if (msg && !window.confirm(msg)) ev.preventDefault();
});

/* responsavel: como em 2022, so e obrigatorio para menor de 18 anos.
   Com 18 anos ou mais o bloco some; sem data informada ele fica visivel. */
(function () {
  function idade(iso) {
    var p = iso.split('-');
    if (p.length !== 3) return null;
    var nasc = new Date(+p[0], +p[1] - 1, +p[2]);
    if (isNaN(nasc.getTime())) return null;
    var hoje = new Date();
    var anos = hoje.getFullYear() - nasc.getFullYear();
    if (hoje.getMonth() < nasc.getMonth() || (hoje.getMonth() === nasc.getMonth() && hoje.getDate() < nasc.getDate())) anos--;
    return anos;
  }
  document.addEventListener('DOMContentLoaded', function () {
    var data = document.getElementById('f-birth_date');
    var bloco = document.getElementById('bloco-responsavel');
    if (!data || !bloco) return;
    var campos = bloco.querySelectorAll('input');
    function atualizar() {
      var anos = data.value ? idade(data.value) : null;
      var adulto = anos !== null && anos >= 18;
      var menor = anos !== null && anos < 18;
      bloco.hidden = adulto;
      campos.forEach(function (c) { c.required = menor; });
    }
    data.addEventListener('input', atualizar);
    data.addEventListener('change', atualizar);
    atualizar();
  });
})();
