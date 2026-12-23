@extends('auth.layout')
@section('title','Recuperar senha · Clínica ULBRA')
@section('titulo', 'Recuperar senha')
@section('texto', 'Informe seu e-mail e enviaremos um link para você criar uma nova senha.')
@section('formulario')
    @if (session('status'))
      <div class="aviso aviso-certo" role="status">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" data-ajuda-erro>
      @csrf
      <div class="campo">
        <label for="email">E-mail</label>
        <input class="entrada" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" @invalido('email', 'email') required autofocus>
        <x-erro campo="email" id="email" />
      </div>
      <button type="submit" class="botao botao-passo larga">Enviar link de recuperação</button>
    </form>

    <p class="ent-volta"><a href="{{ route('login') }}">Voltar ao login</a></p>
@endsection
