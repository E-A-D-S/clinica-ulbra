/* Antes de a página aparecer: aplica o tema salvo (ou o do aparelho) e diz se a tarde pode se mexer. Sem isto, a página é a versão parada. */
(function () {
  var h = document.documentElement, t = null;
  var B = document.currentScript.src.replace(/js\/tema\.js.*$/, '');   /* pasta dos arquivos, já com a versão no endereço */
  try { t = localStorage.getItem('tema'); } catch (e) {}
  if (!t) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  h.setAttribute('data-theme', t);
  if (!matchMedia('(prefers-reduced-motion: reduce)').matches && 'IntersectionObserver' in window) {
    h.setAttribute('data-tarde', 'viva');
    /* o sol acende a parede uma vez por visita, só no início: aqui a sala já nasce na sombra e a imagem dela é pedida junto com as primeiras */
    var visto = '1'; try { visto = sessionStorage.getItem('sol'); } catch (e) {}
    if (document.querySelector('meta[name="abertura"]') && !visto && !location.hash) {
      h.setAttribute('data-sol', 'espera');
      [['(max-width: 760px)', 'img/tarde/cel-sombra.webp'], ['(min-width: 761px)', 'img/tarde/pc-sombra.webp']].forEach(function (p) {
        var l = document.createElement('link'); l.rel = 'preload'; l.as = 'image'; l.media = p[0]; l.href = B + p[1]; document.head.appendChild(l);
      });
    }
  }
})();

/* Da sala para o cadastro. Fica no <head> porque o navegador só avisa a chegada (pagereveal) antes do primeiro desenho.
   A página de saída guarda onde está a poltrona amarela na tela; a de chegada continua com a mesma imagem, já no recorte dela. */
(function () {
  'use strict';
  var AMARELA = { x: 1.55, y: 2.35, z: .45 };   /* metros, media-src/sala.py */
  /* ponto e escala (pontos de tela por metro) da poltrona numa imagem com object-fit: cover. cam = [x, y, z, lente, deslocamento, largura, altura]; ponto = outro ponto da sala */
  function naImagem(img, cam, ponto) {
    var A = ponto || AMARELA;
    var r = img.getBoundingClientRect(), o = getComputedStyle(img).objectPosition.split(' ').map(parseFloat);
    var e = Math.max(r.width / cam[5], r.height / cam[6]), k = cam[3] / 36 * cam[5] / (A.y - cam[1]);
    return { x: r.left + (r.width - cam[5] * e) * o[0] / 100 + (cam[5] / 2 + (A.x - cam[0]) * k) * e, y: r.top + (r.height - cam[6] * e) * o[1] / 100 + (cam[6] / 2 + cam[4] * cam[5] - (A.z - cam[2]) * k) * e, k: k * e };
  }
  window.Passagem = { amarela: AMARELA, naImagem: naImagem };

  addEventListener('pagereveal', function (ev) {
    var h = document.documentElement, d = null, sala = document.querySelector('.cad-sala');
    try { d = JSON.parse(sessionStorage.getItem('poltrona')); sessionStorage.removeItem('poltrona'); } catch (e) {}
    if (!ev.viewTransition) return;
    if (!sala || !d) { ev.viewTransition.skipTransition(); return; }
    if (!d.k) return;                             /* poltrona fora da vista: fica o desvanecer curto */
    /* onde a sala para: poltrona perto, à direita do meio, com o chão embaixo. Nunca menor que a de saída e sempre cobrindo o quadro inteiro */
    var c = sala.getBoundingClientRect(), faixa = matchMedia('(max-width: 1000px)').matches, L = function (v, a, b) { return Math.min(b, Math.max(a, v)); };
    var s = L((faixa ? 175 : .34 * c.height) / d.k, 1, 1.3); s = Math.max(s, c.width / d.w, c.height / d.h);
    var X = L((faixa ? .6 : .62) * c.width - s * d.x, c.width - s * d.w, 0), Y = L((faixa ? .93 : .97) * c.height - s * (d.y + AMARELA.z * d.k), c.height - s * d.h, 0);
    var im = new Image(); im.className = 'sala-trazida'; im.alt = ''; im.decoding = 'sync'; im.src = d.src;
    im.style.cssText = 'left:' + (X + s * d.ix) + 'px;top:' + (Y + s * d.iy) + 'px;width:' + s * d.iw + 'px;height:' + s * d.ih + 'px';
    sala.appendChild(im);
    /* se a janela muda de tamanho, volta a foto comum, que se ajusta sozinha (no celular a barra do navegador muda a altura e isso não conta) */
    var lw = innerWidth, la = innerHeight; addEventListener('resize', function () { if (innerWidth !== lw || (!faixa && innerHeight !== la)) im.remove(); });
    var v = { 'sala-w': d.w + 'px', 'sala-h': d.h + 'px', 'leva-x': X + 'px', 'leva-y': Y + 'px', 'leva-s': s };
    for (var n in v) h.style.setProperty('--' + n, v[n]);
    h.setAttribute('data-poltrona', '');
    ev.viewTransition.finished.finally(function () { if (!im.complete || !im.naturalWidth) im.remove(); h.removeAttribute('data-poltrona'); for (var n in v) h.style.removeProperty('--' + n); });
  });
  /* do cadastro para qualquer lugar: troca seca */
  addEventListener('pageswap', function (ev) { if (ev.viewTransition && !document.body.classList.contains('inicio')) ev.viewTransition.skipTransition(); });
})();
