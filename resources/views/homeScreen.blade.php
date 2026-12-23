@extends('layout')
@section('title','Clínica Escola ULBRA')
@section('vlibras', 'sim')
@section('corpo', 'inicio')
@section('aviso-classe', 'recebido')
@section('antes')
  <meta name="abertura" content="sol">
@endsection
@section('estilos')
  <link rel="stylesheet" href="@ativo('css/inicio.css')">
@endsection
@section('passo-topo')
  <a class="botao botao-passo botao-p topo-passo" href="{{ route('paciente.home') }}" tabindex="-1">Fazer meu cadastro</a>
@endsection
@section('credito')
  <span class="credito">As imagens da sala são ilustração 3D.</span>
@endsection
@section('scripts')
  <script src="@ativo('js/inicio.js')" defer></script>
@endsection
@section('content')

<section class="tarde" aria-label="Clínica Escola de Psicologia" data-ceu="sala">
  <div class="palco">
    <picture class="sala">
      <source media="(max-width: 760px)" srcset="@ativo('img/tarde/cel-13h.webp')" width="780" height="1690">
      <img src="@ativo('img/tarde/pc-13h.webp')" srcset="@ativo('img/tarde/pc-13h.webp') 1600w, @ativo('img/tarde/pc-media/0055.webp') 1920w, @ativo('img/tarde/pc-alta/0055.webp') 2400w" sizes="100vw" width="1600" height="1000" alt="" fetchpriority="high">
    </picture>
    <canvas class="sala-viva" aria-hidden="true"></canvas>
    <img class="sala-nitida" alt="" aria-hidden="true">
    <div class="sombra" aria-hidden="true"><div class="sombra-dentro"><picture><source media="(max-width: 760px)" srcset="@ativo('img/tarde/cel-sombra.webp')" width="900" height="1950"><img src="@ativo('img/tarde/pc-sombra.webp')" width="1600" height="1000" alt="" loading="lazy"></picture></div></div>

    <div class="cena cena-1" data-de="-1" data-ate=".155" data-t=".055">
      <p class="legenda legenda-parada">Ilustração: não é uma foto da clínica.</p>
      <div class="cena-dentro">
        <h1>Clínica Escola <span>de Psicologia</span></h1>
        <div class="cena-pe">
          <p>Atendimento psicológico gratuito, na ULBRA de São Jerônimo.</p>
          <a class="botao botao-passo botao-grande" href="{{ route('paciente.home') }}">Fazer meu cadastro</a>
        </div>
      </div>
    </div>

    <div class="cena cena-2" data-de=".17" data-ate=".41" data-t=".30">
      <p class="legenda legenda-parada">Ilustração: não é uma foto da clínica.</p>
      <div class="cena-dentro"><p class="fala">Atendimento realizado por estagiários de Psicologia em reta final do curso, supervisionados por professores.</p></div>
    </div>

    <div class="cena cena-3" data-de=".425" data-ate=".60" data-t=".51">
      <p class="legenda legenda-parada">Ilustração: não é uma foto da clínica.</p>
      <div class="cena-dentro"><p class="fala">Para crianças, adolescentes e adultos.</p></div>
    </div>

    <div class="cena cena-4 clara" data-de=".80" data-ate="2" data-t="1">
      <div class="cena-dentro">
        <p class="fala">Segunda a sexta&#8209;feira, das 13h às 22h.</p>
        <p class="miuda">Atendimento apenas em período letivo.</p>
        <a class="botao botao-passo botao-grande" href="{{ route('paciente.home') }}">Fazer meu cadastro</a>
      </div>
    </div>

    <nav class="horas" aria-label="Avançar a tarde">
      <span class="horas-agora" aria-hidden="true">13h</span>
      <span class="horas-fio" aria-hidden="true"><i></i></span>
      <a href="#t0" data-t=".055">13h</a><a href="#t1" data-t=".30">16h</a><a href="#t2" data-t=".51">18h</a><a href="#t3" data-t="1">22h</a>
    </nav>
    <p class="legenda">Ilustração: não é uma foto da clínica.</p>
  </div>
</section>

<section class="passos" data-ceu="noite" aria-labelledby="passos-t">
  <img class="luz" src="@ativo('img/luz.webp')" width="1600" height="1000" alt="" loading="lazy" decoding="async">
  <h2 id="passos-t" class="so-leitor">Como começa</h2>
  <ol>
    <li><h3>Você faz o cadastro</h3><p>Preencha seus dados para solicitar atendimento na Clínica Escola.</p></li>
    <li><h3>A clínica entra em contato</h3><p>Em breve entraremos em contato.</p></li>
    <li><h3>Você passa por uma avaliação</h3><p>Ela é gratuita, feita na ULBRA de São Jerônimo, e ainda não garante o atendimento.</p></li>
  </ol>
</section>

<section class="janela" data-ceu="sala" aria-labelledby="clinica-t">
  <div class="janela-palco">
    <div class="janela-vista">
      <picture>
        <source media="(max-width: 760px)" srcset="@ativo('img/dia-cel.webp') 800w, @ativo('img/dia-cel-alta.webp') 1200w" sizes="100vw" width="800" height="1733">
        <img src="@ativo('img/dia-pc.webp')" srcset="@ativo('img/dia-pc.webp') 1600w, @ativo('img/dia-pc-media.webp') 1920w, @ativo('img/dia-pc-alta.webp') 2400w" sizes="100vw" width="1600" height="1000" alt="" loading="lazy" decoding="async">
      </picture>
      <canvas class="dia-viva" aria-hidden="true"></canvas>
    </div>
    <p class="legenda">Ilustração</p>
    <div class="esquadria" aria-hidden="true"><i></i><i></i><i></i><b></b><b></b></div>
    <div class="janela-texto">
      <h2 id="clinica-t">Clínica Escola</h2>
      <p>Espaço de atendimento psicológico criado em 2010, hoje dentro da própria Universidade.</p>
    </div>
  </div>
</section>

<div class="muro-trilho">
<section class="muro" data-ceu="cal">
  <div class="muro-cal">
    <p class="fala-media">Os atendimentos são feitos por estagiários supervisionados por professores capacitados e são <strong>totalmente gratuitos</strong>.</p>
    <p class="fala-lado">Funcionamento: segunda a sexta-feira, das 13h às 22h.</p>
  </div>
  <div class="muro-barra">
    <figure class="vistas" data-vista="1"><div class="vistas-recorte"><img src="@ativo('img/copo.webp')" width="1000" height="1250" alt="" loading="lazy" decoding="async"><img src="@ativo('img/cadeira-pequena.webp')" width="1000" height="1250" alt="" loading="lazy" decoding="async"><img src="@ativo('img/roda.webp')" width="1000" height="1250" alt="" loading="lazy" decoding="async"></div><figcaption class="legenda">Ilustração</figcaption></figure>
    <h2>SISAM</h2>
    <p class="fala-media">Serviço de Intervenção em Saúde Mental, criado em 2019, ligado ao Serviço Escola de Psicologia.</p>
    <p class="fala-lado">Atua na prevenção e promoção da saúde mental na Região Carbonífera, com grupos, visitas, palestras e campanhas.</p>
  </div>
</section>
</div>

<section class="fim" data-ceu="sala" aria-labelledby="fim-t">
  <picture class="sala">
    <source media="(max-width: 760px)" srcset="@ativo('img/fim-cel.webp') 800w, @ativo('img/fim-cel-alta.webp') 1200w" sizes="100vw" width="800" height="1733">
    <img src="@ativo('img/fim-pc.webp')" srcset="@ativo('img/fim-pc.webp') 1600w, @ativo('img/fim-pc-media.webp') 1920w, @ativo('img/fim-pc-alta.webp') 2400w" sizes="100vw" width="1600" height="1000" alt="" loading="lazy" decoding="async">
  </picture>
  <picture class="sala sala-noite" aria-hidden="true">
    <source media="(max-width: 760px)" srcset="@ativo('img/fim-noite-cel.webp') 800w, @ativo('img/fim-noite-cel-alta.webp') 1200w" sizes="100vw" width="800" height="1733">
    <img src="@ativo('img/fim-noite-pc.webp')" srcset="@ativo('img/fim-noite-pc.webp') 1600w, @ativo('img/fim-noite-pc-media.webp') 1920w, @ativo('img/fim-noite-pc-alta.webp') 2400w" sizes="100vw" width="1600" height="1000" alt="" loading="lazy" decoding="async">
  </picture>
  <p class="legenda">Ilustração</p>
  <div class="fim-dentro">
    <h2 id="fim-t">Contato</h2>
    <p><span class="zap-rotulo">WhatsApp <small>(número de exemplo)</small></span> <span class="zap">(00) 90000-0000</span></p>
    <a class="botao botao-passo botao-grande" href="{{ route('paciente.home') }}">Fazer meu cadastro</a>
    <p class="miuda">Atendimento apenas em período letivo.</p>
  </div>
  <button class="abajur" type="button" hidden><span>Acender o abajur</span></button>
</section>

@endsection
