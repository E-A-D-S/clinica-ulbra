{{-- Entrar e as outras telas de senha: a sala às 22h de um lado, os campos do outro. Nenhum movimento. --}}
@extends('layout')
@section('credito')
  <span class="credito">As imagens da sala são ilustração 3D.</span>
@endsection
@section('content')
<div class="ent">
  <div class="ent-sala" aria-hidden="true">
    <img src="@ativo('img/entrar.webp')" srcset="@ativo('img/entrar.webp') 1600w, @ativo('img/tarde/pc-alta/1000.webp') 2400w" sizes="(max-width: 760px) 100vw, 60vw" width="1600" height="1000" alt="">
    <span class="legenda">Ilustração</span>
  </div>
  <div class="ent-caixa">
    <h1>@yield('titulo')</h1>
    <p>@yield('texto')</p>
    @yield('formulario')
  </div>
</div>
@endsection
