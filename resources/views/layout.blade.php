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
  <script src="/js/tema.js"></script>
  <link rel="stylesheet" href="/css/app.css">
  @yield('scriptsjs')
</head>
<body>
  <a class="skip-link" href="#conteudo">Pular para o conteúdo</a>
  @include('aviso-portfolio')
  <header class="topbar">
    <div class="container topbar-inner">
      <a class="brand" href="{{ route('paciente.homeScreen') }}">
        <img class="brand-logo" src="/img/ulbra.png" alt="ULBRA">
        <span>Clínica <b>ULBRA</b></span>
      </a>
      <nav class="topbar-actions">
        @auth
          @can('pacientes.ver')
            <a class="btn btn-ghost btn-sm" href="{{ route('paciente.index') }}">Painel</a>
          @endcan
          <a class="btn btn-ghost btn-sm" href="{{ route('seguranca') }}">Segurança</a>
          <form action="/logout" method="post" style="display:inline">
            @csrf
            <button class="btn btn-ghost btn-sm" type="submit">Sair</button>
          </form>
        @else
          <a class="btn btn-ghost btn-sm" href="/login">Entrar</a>
        @endauth
        <button class="theme-toggle" type="button" data-alternar-tema aria-label="Alternar tema claro e escuro" title="Alternar tema">
          <span class="theme-icon">🌙</span>
        </button>
      </nav>
    </div>
  </header>

  <main class="container main" id="conteudo">
    @if(session()->has('paciente'))
      <div class="alert alert-success" role="status" aria-live="polite">{{ session()->get('paciente') }}</div>
    @endif
    @yield('content')
  </main>

  <footer class="footer">
    <div class="container">Clínica Escola ULBRA &middot; Sistema de gestão de pacientes &middot; <a class="link" href="{{ route('privacidade') }}">Política de Privacidade</a></div>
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
    <script src="/js/vlibras.js"></script>
  @endif

  <script src="/js/app.js"></script>
  @yield('scripts')
</body>
</html>
