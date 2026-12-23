{{-- usada pelas paginas de erro que o proprio Laravel traz (405, 502 etc.) e que so mandam codigo e mensagem --}}
@extends('errors.layout')
@section('codigo'){{ isset($exception) && method_exists($exception, 'getStatusCode') ? $exception->getStatusCode() : '' }}@endsection
@section('titulo', 'Algo não saiu como esperado')
@section('texto', 'Volte para o início e tente de novo.')
@section('acao')
  <a class="botao botao-passo botao-grande" href="/home">Ir para o início</a>
@endsection
