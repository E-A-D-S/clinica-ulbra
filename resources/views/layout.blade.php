<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta http-equiv="Cache-Control" content="no-store, must-revalidate">
  <meta http-equiv="Pragma" content="no-cache">
  {{-- nao indexar em nenhum buscador enquanto o projeto nao estiver em uso real --}}
  <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
  <meta name="googlebot" content="noindex, nofollow">
  <title>@yield('title', 'Clínica ULBRA')</title>
  @yield('antes')
  <script src="@ativo('js/tema.js')"></script>
  <link rel="preload" href="@ativo('fontes/gabriela.woff2')" as="font" type="font/woff2" crossorigin>
  <link rel="stylesheet" href="@ativo('css/clinica.css')">
  @yield('estilos')
</head>
<body class="@yield('corpo')">
  <a class="pular" href="#conteudo">Pular para o conteúdo</a>
  @include('aviso-portfolio')
  <header class="topo">
    <div class="topo-dentro">
      <a class="marca" href="{{ route('paciente.homeScreen') }}">
        <img src="@ativo('img/ulbra.webp')" width="120" height="160" alt="ULBRA">
        <span class="marca-nome">Clínica <b>ULBRA</b></span>
      </a>
      <nav aria-label="Principal">
        @yield('passo-topo')
        @auth
          @can('pacientes.ver')
            <a class="topo-elo" href="{{ route('paciente.index') }}" @if(request()->routeIs('paciente.index')) aria-current="page" @endif>Painel</a>
          @endcan
          <a class="topo-elo" href="{{ route('seguranca') }}" @if(request()->routeIs('seguranca')) aria-current="page" @endif>Segurança</a>
          <form action="/logout" method="post">
            @csrf
            <button class="topo-elo" type="submit">Sair</button>
          </form>
        @else
          <a class="topo-elo topo-entrar" href="/login" @if(request()->routeIs('login')) aria-current="page" @endif>Entrar</a>
        @endauth
        @include('parts.topo-tema')
      </nav>
    </div>
  </header>

  <main id="conteudo">
    @hasSection('aviso-proprio')
    @else
      @if(session()->has('paciente'))
        <div class="aviso aviso-certo aviso-pagina @yield('aviso-classe')" role="status" aria-live="polite">{{ session()->get('paciente') }}</div>
      @endif
    @endif
    @yield('content')
  </main>

  <footer class="pe">
    <div class="pe-dentro">
      <span>Clínica Escola ULBRA</span>
      <span>Sistema de gestão de pacientes</span>
      <a href="{{ route('privacidade') }}">Política de Privacidade</a>
      @yield('credito')
    </div>
  </footer>

  {{-- VLibras (tradutor de Libras): so nas paginas publicas que pedem (@section('vlibras')).
       Nas telas internas ele nao entra: manda para fora o texto clicado e ficha e dado de saude. --}}
  @hasSection('vlibras')
    @php(request()->attributes->set('usa_vlibras', true))
    <div vw class="enabled">
      <div vw-access-button class="active"></div>
      <div vw-plugin-wrapper><div class="vw-plugin-top-wrapper"></div></div>
    </div>
    <script src="https://vlibras.gov.br/app/vlibras-plugin.js"></script>
    <script src="@ativo('js/vlibras.js')"></script>
  @endif

  <script src="@ativo('js/app.js')" defer></script>
  @yield('scripts')
</body>
</html>
