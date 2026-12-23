/* Início: a rolagem é a tarde da clínica (13h às 22h) e depois a manhã seguinte entra pela janela. Quadros prontos, nenhuma biblioteca.
   Só duas coisas não dependem da rolagem: o sol que acende a parede (1,5 s, uma vez por visita) e o abajur que a pessoa acende no fim.
   A letra acompanha a câmera da cena 3D: fica presa à parede como se estivesse pintada nela. */
(function () {
  'use strict';
  var B = document.currentScript.src.replace(/js\/inicio\.js.*$/, '');   /* pasta dos arquivos, já com a versão no endereço */
  var corpo = document.body, raiz = document.documentElement, um = function (s, d) { return (d || document).querySelector(s); }, todos = function (s, d) { return [].slice.call((d || document).querySelectorAll(s)); };
  var lim = function (v, a, b) { return Math.min(b, Math.max(a, v)); };
  var cel = matchMedia('(max-width: 760px)');

  /* ---------- o fim: a pessoa acende o abajur. Vale também na versão parada ---------- */
  var fim = um('.fim'), abajur = um('.abajur'), CAMFIM = { pc: [1.45, -1.25, 1.14, 34, .085, 1600, 1000], cel: [1.55, -1.4, 1.15, 64, .42, 1200, 2600] };
  function camFim() { return cel.matches ? CAMFIM.cel : CAMFIM.pc; }
  function poeAbajur() {   /* o botão fica em cima da cúpula de verdade: mesma câmera do render */
    var q = Passagem.naImagem(um('.sala img', fim), camFim(), { x: .82, y: 3.12, z: 1.73 }), g = fim.getBoundingClientRect(), l = abajur.offsetWidth, m = 12;
    abajur.style.setProperty('--cupula', (.30 * q.k + 8).toFixed(0) + 'px');
    abajur.style.left = lim(q.x - g.left - l / 2, m, g.width - l - m).toFixed(1) + 'px'; abajur.style.top = (q.y - g.top).toFixed(1) + 'px';
  }
  abajur.hidden = false; poeAbajur(); addEventListener('resize', poeAbajur); if (document.fonts) document.fonts.ready.then(poeAbajur);
  abajur.addEventListener('click', function () {
    var aceso = !fim.hasAttribute('data-aceso'), im = um('.sala-noite img', fim);
    im.loading = 'eager';
    im.decode().then(function () { fim.toggleAttribute('data-aceso', aceso); um('span', abajur).textContent = aceso ? 'Apagar o abajur' : 'Acender o abajur'; ceu(); }, function () {});   /* se a imagem da noite não chegou, nada muda: o texto nunca fica claro sobre a parede clara */
  });

  /* cor do topo e botão no topo: valem também na versão parada */
  var secoes = todos('[data-ceu]');
  var primeiro = um('.cena-1 .botao'), noiteNaSala = false, noiteNaMarca = false;
  function ceu() {
    var y = 40, atual = secoes[secoes.length - 1];
    for (var i = 0; i < secoes.length; i++) { var r = secoes[i].getBoundingClientRect(); if (r.top <= y && r.bottom > y) { atual = secoes[i]; break; } }
    var c = atual.getAttribute('data-ceu'), daTarde = atual.classList.contains('tarde'), daJanela = atual.classList.contains('janela');
    if (c === 'sala' && daTarde && noiteNaSala) c = 'noite';
    if (c === 'sala' && daJanela && abertura < .97 && viva) c = 'noite';
    if (atual === fim && fim.hasAttribute('data-aceso')) c = 'noite';
    if (corpo.getAttribute('data-ceu') !== c) corpo.setAttribute('data-ceu', c);
    corpo.toggleAttribute('data-marca-clara', c === 'noite' && !(daTarde && !noiteNaMarca));
    /* o topo só fica transparente enquanto a cena está presa; quando o texto passa por baixo, ele ganha fundo */
    var q = atual.getBoundingClientRect(), presa = viva && um('.palco,.janela-palco', atual) && q.bottom >= innerHeight - 2;
    var passando = daJanela && viva && Math.max(76, .13 * vh) * (1 - abertura) < 72 && abertura < .97;
    corpo.toggleAttribute('data-topo-cheio', passando || !(presa || scrollY < 8 || (atual === fim && q.top <= 1 && um('h2', fim).getBoundingClientRect().top > 76)));
  }
  var elo = um('.topo-passo');
  function botaoTopo(mostra) { corpo.toggleAttribute('data-passo-topo', mostra); if (mostra) elo.removeAttribute('tabindex'); else elo.setAttribute('tabindex', '-1'); }

  var viva = raiz.getAttribute('data-tarde') === 'viva', abertura = 0, vw, vh;
  if (!viva) {
    new IntersectionObserver(function (e) { botaoTopo(!e[0].isIntersecting); }).observe(primeiro);
    addEventListener('scroll', ceu, { passive: true }); ceu(); return;
  }

  /* ---------- as mesmas câmeras de media-src/sala.py. cam = [tempo, para o lado, para o fundo, altura, lente, deslocamento] ---------- */
  var H = function (h) { return (h - 13) / 9; };
  var TARDE = {
    pc: { dir: B + 'img/tarde/pc/', n: 64, w: 1600, h: 1000, px: .5, py: .62, folga: 1.1, alta: B + 'img/tarde/pc-alta/', media: [1920, B + 'img/tarde/pc-media/'], cam: [[0, .60, -2.6, 1.30, 30, .03], [H(16), .75, -2.15, 1.28, 30, .03], [H(19), .86, -1.75, 1.25, 31, .035], [1, .42, -1.15, 1.22, 32, .045]] },
    cel: { dir: B + 'img/tarde/cel/', n: 48, w: 600, h: 1300, px: .5, py: 1, folga: 1.25, alta: B + 'img/tarde/cel-alta/', media: [860, B + 'img/tarde/cel-media/'], cam: [[0, .95, -3.0, 1.45, 72, .53], [H(16), .98, -2.85, 1.44, 72, .53], [H(19), 1.10, -2.4, 1.42, 72, .54], [1, 1.22, -2.0, 1.40, 72, .56]] }
  };
  /* a manhã: a câmera olha para a janela, então "para o fundo" aqui é a parede da esquerda. Até ABRE a claridade cresce (poucos quadros); depois o sol anda pelo piso (passo curto) */
  var ABRE = .46, MANHA = {
    pc: { dir: B + 'img/manha/pc/', n: 24, ab: 8, w: 1600, h: 1000, px: .62, py: .62, cam: [[0, .62, -1.85, 1.42, 28, -.045], [ABRE, .47, -1.60, 1.38, 28, -.045], [1, .22, -1.02, 1.30, 28, -.078]] },
    cel: { dir: B + 'img/manha/cel/', n: 18, ab: 6, w: 600, h: 1300, px: .5, py: .8, cam: [[0, 1.50, -1.80, 1.42, 58, .42], [ABRE, 1.40, -1.60, 1.40, 58, .415], [1, 1.20, -1.15, 1.34, 58, .385]] }
  };
  var economia = navigator.connection && navigator.connection.saveData;

  /* ---------- filme: quadros presos à rolagem. Chegam do geral para o detalhe, são decodificados fora da linha principal, no máximo 12 na memória ---------- */
  function filme(tela, paredeFundo, planoMistura) {
    var ctx = tela.getContext('2d', { alpha: false }), C = null, S, offX, offY, W, A, bmp = {}, arquivos = {}, pedindo = {}, vez = 0, ultimo = '', andando = false;
    function tempo(i) { return !C.ab ? i / (C.n - 1) : i <= C.ab ? ABRE * i / C.ab : ABRE + (1 - ABRE) * (i - C.ab) / (C.n - 1 - C.ab); }
    function quadroDe(t) { return !C.ab ? t * (C.n - 1) : t <= ABRE ? t / ABRE * C.ab : C.ab + (t - ABRE) / (1 - ABRE) * (C.n - 1 - C.ab); }
    function camera(t) {
      var k = C.cam;
      for (var i = 0; i < k.length - 1; i++) if (t <= k[i + 1][0] || i === k.length - 2) {
        var u = lim((t - k[i][0]) / (k[i + 1][0] - k[i][0]), 0, 1); u = u * u * (3 - 2 * u);
        return k[i].map(function (v, j) { return v + (k[i + 1][j] - v) * u; });
      }
    }
    function projeta(t, plano) {
      var c = camera(t), k = c[4] / 36 * C.w / ((plano || paredeFundo) - c[2]) * S;
      return { k: k, x: c[1], z: c[3], cx: offX + C.w * S / 2, hy: offY + (C.h / 2 + c[5] * C.w) * S };
    }
    /* de quanto o que está na parede andou entre o tempo a e o tempo t: serve para a letra e para levar um quadro ao ponto de vista do outro */
    function leva(a, t, plano) { var p = projeta(a, plano), b = projeta(t, plano), q = b.k / p.k; return { q: q, x: b.cx - p.cx * q + (p.x - b.x) * b.k, y: b.hy - p.hy * q - (p.z - b.z) * b.k }; }
    function vizinho(mapa, i, passo) { for (; i >= 0 && i < C.n; i += passo) if (mapa[i]) return i; return -1; }
    function pede(i) {
      if (bmp[i] || pedindo[i] || !arquivos[i]) return;
      pedindo[i] = 1; var g = vez;
      createImageBitmap(arquivos[i]).then(function (b) { delete pedindo[i]; if (g !== vez) { b.close(); return; } bmp[i] = b; acorda(); }, function () { delete pedindo[i]; });
    }
    function limpa(f, max) { var ks = Object.keys(bmp); if (ks.length <= max) return; ks.sort(function (a, b) { return Math.abs(b - f) - Math.abs(a - f); }); while (ks.length > max) { var k = ks.shift(); bmp[k].close(); delete bmp[k]; } }
    /* dois quadros misturados no mesmo ponto de vista não deixam sombra dupla */
    function poe(i, t, e, cobre) {
      var v = leva(tempo(i), t, planoMistura), q = v.q, X = (offX * q + v.x) * e, Y = (offY * q + v.y) * e, w = C.w * S * q * e, a = C.h * S * q * e, lw = tela.width, la = A * e, k;
      /* se levar o quadro deixou uma fresta na borda, cresce o mínimo para cobrir */
      if (cobre && (X > 0 || Y > 0 || X + w < lw || Y + a < la)) { k = Math.max(1, (lw / 2) / (lw / 2 - X), (lw / 2) / (X + w - lw / 2), (la / 2) / (la / 2 - Y), (la / 2) / (Y + a - la / 2)); X = lw / 2 + (X - lw / 2) * k; Y = la / 2 + (Y - la / 2) * k; w *= k; a *= k; }
      ctx.drawImage(bmp[i], X, Y, w, a);
    }
    return {
      projeta: projeta, leva: leva, tem: function (i) { return !!arquivos[i]; }, cfg: function () { return C; }, vez: function () { return vez; }, pedido: function () { return andando; },
      /* diz a tela e o recorte; devolve true se trocou de PC para celular */
      mede: function (novo, w, a, py, dpr) {
        var trocou = novo !== C; if (trocou) { C = novo; vez++; limpa(0, 0); arquivos = {}; pedindo = {}; andando = false; delete tela.dataset.pronta; }
        W = w; A = a; S = Math.max(w / C.w, a / C.h); offX = (w - C.w * S) * C.px; offY = (a - C.h * S) * py; tela.style.height = a + 'px';
        var lw = Math.round(Math.min(w * dpr, C.w)), la = Math.round(a * lw / w); if (tela.width !== lw || tela.height !== la) { tela.width = lw; tela.height = la; ultimo = ''; }
        return trocou;
      },
      carrega: function (antes) {
        if (andando) return; andando = true;
        var g = vez, v = {}, o = [], n = C.n, por = function (i) { if (!v[i]) { v[i] = 1; o.push(i); } };
        (antes || []).forEach(por); (economia ? [8, 4] : [8, 4, 2, 1]).forEach(function (p) { for (var i = 0; i < n; i += p) por(i); por(n - 1); });
        function prox() {
          if (g !== vez || !o.length) return; var i = o.shift();
          fetch(C.dir + ('00' + i).slice(-3) + '.webp').then(function (r) { return r.ok ? r.blob() : null; }).then(function (b) { if (b && g === vez) { arquivos[i] = b; acorda(); } }).catch(function () {}).then(prox);
        }
        prox(); prox(); prox(); prox();
      },
      /* o arquivo que mostra a hora t e onde ele cai na tela: a página do cadastro continua com ele */
      arquivo: function (t, exato) {
        var f = quadroDe(t), a = vizinho(arquivos, Math.round(f), -1), b = vizinho(arquivos, Math.round(f), 1), i = a < 0 || (b >= 0 && b - f < f - a) ? b : a, v = exato ? { q: 1, x: 0, y: 0 } : i < 0 ? null : leva(tempo(i), t, planoMistura);
        return v && { src: exato || new URL(C.dir + ('00' + i).slice(-3) + '.webp', document.baseURI).href, ix: offX * v.q + v.x, iy: offY * v.q + v.y, iw: C.w * S * v.q, ih: C.h * S * v.q };
      },
      solta: function () { if (ultimo) { limpa(0, 0); ultimo = ''; } },
      pinta: function (t, rapido) {
        var f = quadroDe(t), a = Math.floor(f + 1e-6), i, qa = vizinho(arquivos, a, -1), qb = vizinho(arquivos, Math.min(C.n - 1, a + 1), 1);
        if (qa >= 0) pede(qa); if (qb >= 0) pede(qb);
        for (i = 1; i < 4; i++) { if (a + 1 + i < C.n) pede(a + 1 + i); if (a - i >= 0) pede(a - i); }
        var x = vizinho(bmp, a, -1), y = vizinho(bmp, Math.min(C.n - 1, a + 1), 1);
        if (x < 0) x = y; if (y < 0) y = x; if (x < 0) return;
        /* na primeira vez espera o quadro da hora certa: dois quadros distantes misturados dão luz dupla, e a foto parada já está lá */
        if (!tela.dataset.pronta && (Math.abs(x - f) > 4 || Math.abs(y - f) > 4)) return;
        var m = y > x ? lim((f - x) / (y - x), 0, 1) : 0;
        /* rolando rápido, um quadro só (já levado ao ponto de vista certo); a mistura de dois entra quando a mão desacelera */
        if (rapido && y - x < 3) { if (m > .5) x = y; else y = x; m = 0; }
        if (m < .06) { y = x; m = 0; } else if (m > .94) { x = y; m = 0; }
        var chave = x + '|' + y + '|' + m.toFixed(2) + '|' + (x === f ? 0 : t.toFixed(4)); if (chave === ultimo) return; ultimo = chave;
        var e = tela.width / W;
        ctx.globalAlpha = 1; poe(x, t, e, 1); if (m) { ctx.globalAlpha = m; poe(y, t, e); }
        if (!tela.dataset.pronta) tela.dataset.pronta = 1;
        limpa(f, 12);
      }
    };
  }
  var tarde = um('.tarde'), sala = filme(um('.sala-viva'), 3.6, 2.7), dia = filme(um('.dia-viva'), 2.75, 2.1);
  function preso(el, f, a, t) { var v = f.leva(a, t); el.style.transform = 'translate3d(' + v.x.toFixed(2) + 'px,' + v.y.toFixed(2) + 'px,0) scale(' + v.q.toFixed(4) + ')'; }

  /* ---------- paradas: quando a mão para perto de uma delas, a luz assenta na hora exata e a foto em alta aparece por cima.
     É o mesmo ponto de vista e a mesma luz do quadro, então só a nitidez muda. Só carrega em tela que precisa dela. ---------- */
  var ENTRA = .055, PARADAS = [ENTRA, .30, .51, .62, .77, 1], ALCANCE = .05, nitida = um('.sala-nitida'), altas = {}, desvio = 0, tBase = 0, soltou = 0, naFoto = -1;
  var precisa = function () { var C = sala.cfg(); return !economia && (navigator.deviceMemory || 4) > 2 && vw * (devicePixelRatio || 1) > C.w * C.folga; };
  function pertoDe(t, r) { for (var i = 0; i < PARADAS.length; i++) if (Math.abs(PARADAS[i] - t) <= r) return i; return -1; }
  /* a menor pasta que ainda tem mais pontos que a tela */
  function pastaAlta() { var C = sala.cfg(); return vw * (devicePixelRatio || 1) <= C.media[0] ? C.media[1] : C.alta; }
  function traz(i) {
    if (altas[i]) return; var im = new Image(), g = sala.vez(); altas[i] = { im: im, ok: false };
    im.src = pastaAlta() + ('000' + Math.round(PARADAS[i] * 1000)).slice(-4) + '.webp';
    im.decode().then(function () { if (g === sala.vez()) { altas[i].ok = true; acorda(); } }, function () {});
  }
  function fotoBoa(parado) {
    var i = parado ? pertoDe(tAtual, .0001) : -1;
    if (i >= 0 && !(altas[i] && altas[i].ok)) i = -1;
    if (i === naFoto) return; naFoto = i;
    if (i < 0) { nitida.style.transition = 'none'; nitida.style.opacity = 0; return; }
    if (nitida.src !== altas[i].im.src) nitida.src = altas[i].im.src;
    nitida.decode().then(function () { if (naFoto === i) { nitida.style.transition = ''; nitida.style.opacity = 1; } }, function () {});
  }

  /* ---------- o sol acende a parede: a sala abre na sombra, com o nome já escrito, e a luz atravessa até a poltrona.
     Uma vez por visita. Rolar, tocar ou teclar encerra na hora. Nome e botão funcionam desde o começo. ---------- */
  var sombra = um('.sombra');
  (function () {
    if (raiz.getAttribute('data-sol') !== 'espera') return;
    var im = um('img', sombra), base = um('.palco .sala img'), acabou = false, sinais = ['scroll', 'wheel', 'touchstart', 'keydown', 'pointerdown'];
    function encerra() { if (acabou) return; acabou = true; sinais.forEach(function (n) { removeEventListener(n, encerra, true); }); raiz.setAttribute('data-sol', 'fim'); setTimeout(function () { raiz.removeAttribute('data-sol'); }, 200); }
    sinais.forEach(function (n) { addEventListener(n, encerra, { passive: true, capture: true }); });
    if (scrollY > 40) return encerra();
    try { sessionStorage.setItem('sol', '1'); } catch (e) {}
    var guarda = setTimeout(encerra, 6000);
    Promise.all([im.decode(), base.decode()]).then(function () {
      if (acabou) return; clearTimeout(guarda); raiz.setAttribute('data-sol', 'nasce');
      um('.sombra-dentro', sombra).addEventListener('animationend', function () { acabou = true; sinais.forEach(function (n) { removeEventListener(n, encerra, true); }); raiz.removeAttribute('data-sol'); }, { once: true });
    }, encerra);
  })();

  /* ---------- textos, horas ---------- */
  var cenas = todos('.cena').map(function (el) { return { el: el, de: +el.dataset.de, ate: +el.dataset.ate, t: +el.dataset.t }; });
  var agora = um('.horas-agora'), fio = um('.horas-fio i'), elos = todos('.horas a');
  var ultimoBotao = um('.cena-4 .botao'), BORDA = .045, hTexto = '', horaAtual = -1;
  /* a hora mostrada bate com a parada: quem toca em 16h lê 16h */
  var RELOGIO = [[0, 13], [ENTRA, 13], [.30, 16], [.51, 18], [1, 22]];
  function relogio(t) { for (var i = 1; i < RELOGIO.length; i++) if (t <= RELOGIO[i][0] || i === RELOGIO.length - 1) { var a = RELOGIO[i - 1], b = RELOGIO[i]; return a[1] + (b[1] - a[1]) * (t - a[0]) / (b[0] - a[0]); } }
  /* e o fio chega embaixo do número certo: 4 marcas com o mesmo espaço */
  var MARCAS = [ENTRA, .30, .51, 1];
  function trilho(t) { if (t <= MARCAS[0]) return 0; for (var i = 1; i < 4; i++) if (t <= MARCAS[i]) return (i - 1 + (t - MARCAS[i - 1]) / (MARCAS[i] - MARCAS[i - 1])) / 3; return 1; }
  function textos(t) {
    cenas.forEach(function (c) {
      var o = Math.min(lim((t - c.de) / BORDA, 0, 1), lim((c.ate - t) / BORDA, 0, 1)), dentro = o > .5;
      if (o !== c.o) { c.o = o; c.el.style.opacity = o.toFixed(3); c.el.style.visibility = o > 0 ? 'visible' : 'hidden'; c.el.toggleAttribute('data-dentro', dentro); }
      if (o > 0) preso(c.el, sala, c.t, t);
    });
    var min = Math.round((relogio(t) - 13) * 6) * 10, h = 13 + Math.floor(min / 60), mm = min % 60, s = h + 'h' + (mm ? ('0' + mm).slice(-2) : '');
    if (s !== hTexto) agora.textContent = hTexto = s;
    fio.style.transform = 'scaleX(' + trilho(t).toFixed(4) + ')';
    var perto = 0; elos.forEach(function (e, i) { if (t >= +e.dataset.t - .07) perto = i; });
    if (perto !== horaAtual) { horaAtual = perto; elos.forEach(function (e, i) { if (i === perto) e.setAttribute('aria-current', 'true'); else e.removeAttribute('aria-current'); }); }
    noiteNaSala = t > (vh < 520 && !cel.matches ? .54 : .47); noiteNaMarca = t > (cel.matches ? .47 : .672);   /* à esquerda, perto da janela, a parede escurece mais tarde */
    botaoTopo(!(t < .12 || (t > .84 && ultimoBotao.getBoundingClientRect().top > 76)));
  }
  function rolaPara(t) { var r = tarde.getBoundingClientRect(); scrollTo({ top: scrollY + r.top + (tarde.offsetHeight - vh) * lim((t - ENTRA) / (1 - ENTRA), 0, 1), behavior: 'smooth' }); }
  elos.forEach(function (e) { e.addEventListener('click', function (ev) { ev.preventDefault(); rolaPara(+e.dataset.t); }); });
  /* quem navega por teclado nunca foca um botão invisível */
  ultimoBotao.addEventListener('focus', function () { if (tAtual < .85) rolaPara(1); });
  primeiro.addEventListener('focus', function () { if (tAtual > .1) rolaPara(0); });

  /* ---------- passos ---------- */
  var passos = um('.passos'), luz = um('.luz'), itens = todos('li', passos);
  function anda() {
    var r = passos.getBoundingClientRect(); if (r.bottom < -100 || r.top > vh + 100) return;
    var alvo = vh * .56, y = lim(alvo - r.top, 0, r.height), q = y / r.height;
    luz.style.transform = 'translate3d(' + (-6 + q * 34).toFixed(2) + 'vw,' + Math.max(-luz.offsetHeight * .06, Math.min(y - luz.offsetHeight * .5, r.height - luz.offsetHeight * .96)).toFixed(1) + 'px,0)';
    itens.forEach(function (li) { var b = li.getBoundingClientRect(); li.toggleAttribute('data-aceso', b.top < vh * .74 && b.bottom > vh * .12); });
  }

  /* ---------- a janela abre no escuro e a manhã entra ---------- */
  var janela = um('.janela'), vista = um('.janela-vista', janela), telaDia = um('.dia-viva'), fotoDia = um('.janela-vista img'), txt = um('.janela-texto', janela), aviso = um('.legenda', janela), vs = todos('.esquadria i', janela), hs = todos('.esquadria b', janela);
  var ABRIU = .51, CHEGOU = .93, jAtual = 0;   /* partes da rolagem da seção: janela toda aberta; sol na cadeira */
  function abre() {
    var r = janela.getBoundingClientRect(); if (r.top > vh * 2.4) return false;
    if (r.bottom < -100) { dia.solta(); return false; }
    dia.carrega();
    if (r.top > vh + 100) return false;
    var alvo = lim(-r.top / Math.max(1, r.height - vh), 0, 1), d = alvo - jAtual, longe = Math.abs(d) > .3; jAtual = Math.abs(d) < .0004 || longe ? alvo : jAtual + d * .3;
    var q = lim(jAtual / ABRIU, 0, 1), a = q * q * (3 - 2 * q), cedo = cel.matches ? .17 + .07 * lim(1 - r.top / vh, 0, 1) : 0, m = jAtual <= ABRIU ? cedo + (ABRE - cedo) * q : ABRE + (1 - ABRE) * lim((jAtual - ABRIU) / (CHEGOU - ABRIU), 0, 1); abertura = a;
    /* no celular a janela já chega grande e com o céu clareando: parede preta em tela estreita vira uma tela vazia */
    var L = (cel.matches ? .07 : .33) * vw * (1 - a), T = Math.max(76, .13 * vh) * (1 - a), B = (cel.matches ? .10 : .25) * vh * (1 - a), w = vw - 2 * L, h = vh - T - B, g = Math.max(0, 1 - a * 1.25);
    vista.style.clipPath = 'inset(' + T.toFixed(1) + 'px ' + L.toFixed(1) + 'px ' + B.toFixed(1) + 'px)';
    vs.forEach(function (e, i) { e.style.transform = 'translate3d(' + (L + w * (i + 1) / 4 - 7 * g).toFixed(1) + 'px,0,0) scaleX(' + g.toFixed(3) + ')'; });
    hs.forEach(function (e, i) { e.style.transform = 'translate3d(0,' + (T + h * (i + 1) / 3 - 6 * g).toFixed(1) + 'px,0) scaleY(' + g.toFixed(3) + ')'; });
    dia.pinta(m, Math.abs(d) > .03);
    /* a letra é da parede: chega ao lugar dela quando a câmera chega à cadeira */
    preso(txt, dia, 1, m);
    telaDia.toggleAttribute('data-chegou', m === 1 && fotoDia.complete);
    var o = lim((a - .86) / .14, 0, 1); txt.style.opacity = aviso.style.opacity = o.toFixed(3);
    return jAtual !== alvo;
  }

  /* ---------- três vistas: uma janela em cima da linha da parede, que muda de assunto e de recorte com o texto.
     Cada vista fica inteira na tela por pelo menos CADA pontos de rolagem. A conta: a figura já aparece inteira num pedaço da rolagem; o que faltar,
     a parede para (position: sticky) com a linha no lugar certo. ---------- */
  var vistas = um('.vistas'), muro = um('.muro'), trilho2 = um('.muro-trilho'), vistaAtual = 0, CADA = 230, linhaMax = 0, linhaMin = 0, pino = 0, linhaPino = 0;
  function medeVistas() {
    var topo = um('.topo-dentro').offsetHeight, muroCal = um('.muro-cal'), frase = um('.fala-media', muroCal);
    CADA = innerHeight < 800 ? 200 : 230;   /* tela baixa: parada mais curta */
    muroCal.style.paddingBottom = ''; frase.style.fontSize = ''; vistas.style.removeProperty('--w');
    /* medidas do CSS, antes de qualquer ajuste */
    var vao = parseFloat(getComputedStyle(muroCal).paddingBottom), largura = vistas.offsetWidth, letra = parseFloat(getComputedStyle(frase).fontSize);
    var h, cal, passo = 0;
    /* Se em nenhuma altura dá para parar sem cortar uma frase, encolhe aos poucos até existir uma: primeiro o vão sob as frases, depois a figura, por fim a letra.
       Vale para qualquer tamanho de tela, sem depender de faixas de altura. No celular o vão é o lugar da figura e não se mexe. */
    for (;;) {
      h = vistas.offsetHeight; cal = muroCal.offsetHeight;
      linhaMin = topo + h * .367 + 8; linhaMax = innerHeight - h * .633 - 8;
      pino = Math.max(0, Math.ceil(3 * CADA - (linhaMax - linhaMin)));
      linhaPino = paraOnde(topo, cal);
      if (linhaPino !== null || passo >= 16) break;
      passo++;
      if (passo <= 4) { if (!cel.matches) muroCal.style.paddingBottom = Math.max(20, vao * (1 - passo * .2)).toFixed(0) + 'px'; }
      else if (passo <= 11) vistas.style.setProperty('--w', (largura * (1 - (passo - 4) * .045)).toFixed(0) + 'px');
      else frase.style.fontSize = (letra * (1 - (passo - 11) * .05)).toFixed(1) + 'px';
    }
    if (linhaPino === null) { pino = 0; linhaPino = lim(innerHeight * .56, linhaMin, linhaMax); }   /* nem assim: não para */
    trilho2.style.setProperty('--pino', pino + 'px'); muro.style.top = (linhaPino - cal).toFixed(1) + 'px';
  }
  /* em que altura a linha da parede pode parar: a mais perto do meio em que cada frase de cima fica inteira abaixo da barra ou já saiu toda por cima */
  function paraOnde(topo, cal) {
    var chao = um('.muro-cal').getBoundingClientRect().bottom, alto = Math.min(linhaMax, cal), alvo = lim(innerHeight * .56, linhaMin, alto);
    var veto = todos('.muro-cal p').map(function (p) { var r = p.getBoundingClientRect(); return [topo + chao - r.bottom - 2, topo + chao - r.top + 2]; });   /* alturas da linha em que a barra corta esta frase */
    var pode = [alvo, linhaMin, alto].concat([].concat.apply([], veto)).filter(function (y) {
      return y >= linhaMin && y <= alto && !veto.some(function (v) { return y > v[0] && y < v[1]; });
    }).sort(function (a, b) { return Math.abs(a - alvo) - Math.abs(b - alvo); });
    return pode.length ? pode[0] : null;
  }
  function troca() {
    var r = trilho2.getBoundingClientRect(); if (r.bottom < -50 || r.top > vh + 50) return;
    /* rolagem desde que a figura entrou inteira: onde a linha estaria se a parede não parasse */
    var z = linhaMax - (r.top + um('.muro-cal').offsetHeight), t = (linhaMax - linhaMin + pino) / 3, n = z < t ? 1 : z < 2 * t ? 2 : 3;
    if (n !== vistaAtual) { vistaAtual = n; vistas.setAttribute('data-vista', n); }
  }

  /* ---------- a poltrona vai para o cadastro (css/clinica.css e js/tema.js): aqui só se diz onde ela está na hora da saída ---------- */
  function cobre(w, h, W, A, px, py) { var e = Math.max(W / w, A / h); return { ix: (W - w * e) * px, iy: (A - h * e) * py, iw: w * e, ih: h * e }; }
  function poltrona() {
    var m = Passagem.amarela, palco = um('.palco'), r = palco.getBoundingClientRect(), tela = um('.sala-viva'), q, g, d, c, im, o;
    if (r.bottom > vh * .6) {   /* só a imagem viaja: a régua, a legenda e a letra ficam de fora */
      q = sala.projeta(tAtual, m.y); d = { el: tela, x: q.cx + (m.x - q.x) * q.k, y: q.hy - (m.z - q.z) * q.k, k: q.k, w: vw, h: tela.offsetHeight };
      var a = sala.arquivo(tAtual, naFoto >= 0 ? altas[naFoto].im.src : Math.abs(tAtual - ENTRA) < .004 ? um('.palco .sala img').currentSrc : ''); if (!a || !tela.dataset.pronta) return null;
      for (o in a) d[o] = a[o]; return d;
    }
    g = fim.getBoundingClientRect(); if (g.top > innerHeight * .5) return null;
    im = um(fim.hasAttribute('data-aceso') ? '.sala-noite img' : '.sala img', fim); c = camFim(); q = Passagem.naImagem(im, c); o = getComputedStyle(im).objectPosition.split(' ').map(parseFloat);
    d = cobre(c[5], c[6], g.width, g.height, o[0] / 100, o[1] / 100); d.el = fim; d.x = q.x - g.left; d.y = q.y - g.top; d.k = q.k; d.w = g.width; d.h = g.height; d.src = im.currentSrc; return d;
  }
  var nomeados = [];
  function nomeia(el, n) { if (el) { el.style.viewTransitionName = n; nomeados.push(el); } }
  /* o endereço do cadastro no sistema é /form */
  var DESTINO = /\/(cadastro(\.html)?|form)\/?([?#]|$)/;
  addEventListener('pageswap', function (e) {
    if (!e.viewTransition) return;
    var para = e.activation && e.activation.entry && e.activation.entry.url || '';
    if (!DESTINO.test(para)) { e.viewTransition.skipTransition(); return; }
    var q = poltrona(), el = q && q.el;
    if (q) {
      raiz.setAttribute('data-saindo', el === fim ? 'fim' : 'tarde');   /* esconde as outras camadas da mesma sala, senão elas ficam paradas atrás da que viaja */
      nomeia(el, 'sala'); nomeia(um('.cena[data-dentro]'), 'letra'); nomeia(um('.horas'), 'horas'); nomeia(um('.palco > .legenda'), 'aviso-sala'); nomeia(um('.fim > .legenda'), 'aviso-fim'); nomeia(um('.fim-dentro'), 'contato'); nomeia(abajur, 'abajur'); delete q.el;
    }
    try { sessionStorage.setItem('poltrona', JSON.stringify(q || {})); } catch (x) {}
  });
  addEventListener('pageshow', function () { raiz.removeAttribute('data-saindo'); nomeados.forEach(function (el) { el.style.viewTransitionName = ''; }); nomeados = []; });
  /* adianta a página só quando a pessoa vai em direção ao botão */
  function adianta() { [um('.cena-1 .botao').href].forEach(function (u) { var l = document.createElement('link'); l.rel = 'prefetch'; l.href = u; document.head.appendChild(l); }); }
  todos('a[href]').filter(function (a) { return DESTINO.test(a.href); }).forEach(function (a) { ['pointerenter', 'touchstart', 'focus'].forEach(function (n) { a.addEventListener(n, function () { if (adianta) { adianta(); adianta = null; } }, { passive: true }); }); });

  /* ---------- um relógio só; dorme quando nada muda ---------- */
  var id = 0, tAtual = ENTRA, tAlvo = ENTRA;
  function mede() {
    vw = innerWidth; vh = um('.palco').offsetHeight;
    var dpr = Math.min(devicePixelRatio || 1, cel.matches ? 1.6 : 1.5), qual = cel.matches ? 'cel' : 'pc', py = vh < 520 && !cel.matches ? .4 : TARDE[qual].py;
    var doca = cel.matches ? um('.horas').offsetHeight : 0;   /* no celular a régua é o rodapé da cena, para não cobrir a poltrona */
    if (sala.mede(TARDE[qual], vw, vh - doca, py, dpr)) { altas = {}; naFoto = -1; nitida.style.opacity = 0; sala.carrega([3, 4, 2]); }
    dia.mede(MANHA[qual], vw, vh, vh < 520 && !cel.matches ? .4 : MANHA[qual].py, dpr);
    nitida.style.height = sombra.style.height = (vh - doca) + 'px'; nitida.style.objectPosition = '50% ' + py * 100 + '%';
    medeVistas(); acorda();
  }
  function quadro(ag) {
    id = 0;
    var r = tarde.getBoundingClientRect(), p = lim(-r.top / Math.max(1, r.height - vh), 0, 1), mais = false, base = ENTRA + (1 - ENTRA) * p, i;
    /* o acerto se desfaz com a própria rolagem, nunca com o relógio: não há puxão de volta */
    if (Math.abs(base - tBase) > .00002) { desvio *= Math.exp(-Math.abs(base - tBase) / .03); soltou = ag; tBase = base; mais = true; }
    else if (r.bottom >= vh - 1) {
      i = pertoDe(base, ALCANCE);
      if (i >= 0 && precisa()) { traz(i); if (ag - soltou < 110) mais = true; else { var resto = PARADAS[i] - base - desvio; desvio = Math.abs(resto) < .0004 ? PARADAS[i] - base : desvio + resto * .16; if (resto) mais = true; } }
    }
    tAlvo = lim(base + desvio, 0, 1);
    var d = tAlvo - tAtual, rapido = Math.abs(d) * (sala.cfg().n - 1) > .9; tAtual = Math.abs(d) < .0004 ? tAlvo : tAtual + d * .3; if (tAtual !== tAlvo) mais = true;
    if (Math.abs(tAtual - tAlvo) < 1e-9 && (i = pertoDe(tAtual, .0001)) >= 0) tAtual = tAlvo = PARADAS[i];
    if (r.bottom > -50) { sala.pinta(tAtual, rapido); textos(tAtual); } else if (r.bottom < -vh * 2) sala.solta();
    fotoBoa(!mais);
    anda(); if (abre()) mais = true; troca(); ceu();
    if (r.bottom < 0) botaoTopo(fim.getBoundingClientRect().top > vh * .55);
    if (mais) acorda();
  }
  function acorda() { if (!id && !document.hidden) id = requestAnimationFrame(quadro); }
  addEventListener('scroll', acorda, { passive: true }); addEventListener('resize', mede); document.addEventListener('visibilitychange', acorda); if (document.fonts) document.fonts.ready.then(mede);
  mede();
})();
