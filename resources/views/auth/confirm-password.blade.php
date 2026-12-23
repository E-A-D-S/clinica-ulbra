@extends('auth.layout')
@section('title','Confirmar senha · Clínica ULBRA')
@section('titulo', 'Confirmar senha')
@section('texto', 'Esta é uma área protegida. Confirme sua senha para continuar.')
@section('formulario')
    <form method="POST" action="{{ route('password.confirm') }}" data-ajuda-erro>
      @csrf

      <div class="campo">
        <label for="password">Senha</label>
        <input class="entrada" id="password" type="password" name="password" autocomplete="current-password" @invalido('password', 'password') required autofocus>
        <x-erro campo="password" id="password" />
      </div>

      <button type="submit" class="botao botao-passo larga">Confirmar</button>
    </form>
@endsection
