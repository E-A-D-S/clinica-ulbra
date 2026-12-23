@extends('auth.layout')
@section('title','Entrar · Clínica ULBRA')
@section('titulo', 'Entrar')
@section('texto', 'Acesse o painel da Clínica Escola')
@section('formulario')
    <form method="POST" action="{{ route('login') }}" data-ajuda-erro>
      @csrf

      <div class="campo">
        <label for="email">E-mail</label>
        <input class="entrada" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" @invalido('email', 'email') required autofocus>
        <x-erro campo="email" id="email" />
      </div>

      <div class="campo">
        <label for="password">Senha</label>
        <input class="entrada" id="password" type="password" name="password" autocomplete="current-password" @invalido('password', 'password') required>
        <x-erro campo="password" id="password" />
      </div>

      <div class="ent-linha">
        <label class="marcar"><input type="checkbox" name="remember"> <span>Lembrar de mim</span></label>
        <a href="{{ route('password.request') }}">Esqueceu a senha?</a>
      </div>

      <button type="submit" class="botao botao-passo larga">Entrar</button>
    </form>

    <div class="ou">ou</div>
    <a class="botao botao-linha larga" href="{{ route('google.redirect') }}">Entrar com Google</a>

    <div class="ent-nota">
      <b>Acesso de demonstração</b><br>
      admin@demo.com &middot; senha1234
    </div>
@endsection
