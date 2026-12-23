@extends('auth.layout')
@section('title','Redefinir senha · Clínica ULBRA')
@section('titulo', 'Redefinir senha')
@section('texto', 'Escolha uma nova senha para sua conta.')
@section('formulario')
    <form method="POST" action="{{ route('password.update') }}" data-ajuda-erro>
      @csrf
      <input type="hidden" name="token" value="{{ $request->route('token') }}">

      <div class="campo">
        <label for="email">E-mail</label>
        <input class="entrada" id="email" type="email" name="email" value="{{ old('email', $request->email) }}" autocomplete="username" @invalido('email', 'email') required autofocus>
        <x-erro campo="email" id="email" />
      </div>

      <div class="campo">
        <label for="password">Nova senha</label>
        <input class="entrada" id="password" type="password" name="password" autocomplete="new-password" @invalido('password', 'password') required>
        <x-erro campo="password" id="password" />
      </div>

      <div class="campo">
        <label for="password_confirmation">Confirmar nova senha</label>
        <input class="entrada" id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required>
      </div>

      <button type="submit" class="botao botao-passo larga">Redefinir senha</button>
    </form>
@endsection
