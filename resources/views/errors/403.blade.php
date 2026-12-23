@extends('errors.layout')
@section('codigo', '403')
@section('titulo', 'Sem permissão')
@section('texto', 'A sua conta não tem acesso a esta página. Se precisar dele, peça a quem cuida da equipe.')
@section('acao')
  <a class="botao botao-passo botao-grande" href="/home">Ir para o início</a>
@endsection
