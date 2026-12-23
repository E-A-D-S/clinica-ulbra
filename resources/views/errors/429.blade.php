@extends('errors.layout')
@section('codigo', '429')
@section('titulo', 'Muitas tentativas')
@section('texto', 'Aguarde um minuto antes de tentar de novo.')
@section('acao')
  <a class="botao botao-passo botao-grande" href="/home">Ir para o início</a>
@endsection
