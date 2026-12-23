@extends('errors.layout')
@section('codigo', '419')
@section('titulo', 'A página expirou')
@section('texto', 'Ela ficou aberta por tempo demais. Volte ao início, abra de novo e envie outra vez.')
@section('acao')
  <a class="botao botao-passo botao-grande" href="/home">Ir para o início</a>
@endsection
