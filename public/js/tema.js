/* aplica o tema salvo antes de a pagina aparecer (evita o "piscar" claro/escuro) */
try {
  var t = localStorage.getItem('tema');
  if (t) document.documentElement.setAttribute('data-theme', t);
} catch (e) {}
