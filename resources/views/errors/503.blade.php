@extends('errors.layout')
@section('codigo', '503')
@section('titulo', 'Sistema em manutenção')
@section('texto', 'Voltamos em breve. Espere alguns minutos e tente de novo.')
@section('acao')
  <a class="botao botao-passo botao-grande" href="/">Tentar de novo</a>
@endsection
