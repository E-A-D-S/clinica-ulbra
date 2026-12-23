@extends('errors.layout')
@section('codigo', '500')
@section('titulo', 'Algo falhou do nosso lado')
@section('texto', 'Não foi você. Espere um pouco e tente de novo.')
@section('acao')
  <a class="botao botao-passo botao-grande" href="/home">Ir para o início</a>
@endsection
