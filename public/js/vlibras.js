/* inicia o VLibras (tradutor de Libras). Fica em arquivo proprio para a pagina
   nao precisar de script na propria pagina (CSP sem 'unsafe-inline').
   O botao dele nasce no meio da borda direita, por cima de campos e textos. A opcao oficial so escolhe o lado,
   mas a caixa do botao fica em window.VLibrasWidget.access: descemos para o canto. Se um dia essa caixa nao
   existir, nada acontece e o botao fica onde o VLibras o puser. */
(function () {
  'use strict';
  if (!window.VLibras || !window.VLibras.Widget) return;
  new window.VLibras.Widget('https://vlibras.gov.br/app');

  function desce() {
    var caixa = window.VLibrasWidget && window.VLibrasWidget.access;
    if (!caixa || !caixa.style) return false;
    caixa.style.top = 'auto';
    /* no inicio, acima da regua de horas e da legenda; nas outras telas, no canto */
    caixa.style.bottom = document.body.classList.contains('inicio') ? '96px' : '16px';
    return true;
  }
  if (!desce()) window.addEventListener('load', function () { if (!desce()) setTimeout(desce, 1500); });
})();
