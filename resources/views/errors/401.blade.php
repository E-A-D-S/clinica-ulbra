@extends('errors.layout')
@section('codigo', '401')
@section('titulo', 'Entre para continuar')
@section('texto', 'Esta página é só para quem entrou no sistema. Entre com a sua conta e tente de novo.')
@section('acao')
  <a class="botao botao-passo botao-grande" href="/login">Entrar</a>
@endsection
