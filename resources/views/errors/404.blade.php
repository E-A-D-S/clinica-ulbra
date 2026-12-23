@extends('errors.layout')
@section('codigo', '404')
@section('titulo', 'Página não encontrada')
@section('texto', 'O endereço está errado ou a página saiu do ar. Volte para o início e siga dali.')
@section('acao')
  <a class="botao botao-passo botao-grande" href="/home">Ir para o início</a>
@endsection
