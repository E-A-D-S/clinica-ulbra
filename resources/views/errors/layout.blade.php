<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="robots" content="noindex, nofollow, noarchive, nosnippet">
  <title>@yield('codigo') · @yield('titulo') · Clínica ULBRA</title>
  {{-- sem banco, sessao ou usuario nesta pagina: a 500 e a 503 aparecem mesmo com o banco fora --}}
  <script src="@ativo('js/tema.js')"></script>
  <link rel="stylesheet" href="@ativo('css/clinica.css')">
</head>
<body>
  <a class="pular" href="#conteudo">Pular para o conteúdo</a>
  @include('aviso-portfolio')
  <header class="topo">
    <div class="topo-dentro">
      <a class="marca" href="/home"><img src="@ativo('img/ulbra.webp')" width="120" height="160" alt="ULBRA"><span class="marca-nome">Clínica <b>ULBRA</b></span></a>
    </div>
  </header>
  <main id="conteudo" class="falha">
    <div class="falha-cal">
      <p class="falha-numero">Erro @yield('codigo')</p>
      <h1>@yield('titulo')</h1>
    </div>
    <div class="falha-barra">
      <p>@yield('texto')</p>
      @yield('acao')
    </div>
  </main>
</body>
</html>
