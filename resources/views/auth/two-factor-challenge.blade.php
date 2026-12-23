@extends('auth.layout')
@section('title','Verificação em duas etapas · Clínica ULBRA')
@section('titulo', 'Verificação em duas etapas')
@section('texto', 'Digite o código de 6 dígitos do seu aplicativo autenticador. Se perdeu o acesso ao aplicativo, use um código de recuperação.')
@section('formulario')
    <form method="POST" action="{{ route('two-factor.login') }}">
      @csrf

      <div class="campo">
        <label for="code">Código do aplicativo</label>
        <input class="entrada" id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" @invalido('code', 'code') autofocus>
        <x-erro campo="code" id="code" />
      </div>

      <div class="ou">ou</div>

      <div class="campo">
        <label for="recovery_code">Código de recuperação</label>
        <input class="entrada" id="recovery_code" type="text" name="recovery_code" autocomplete="one-time-code" @invalido('recovery_code', 'recovery_code')>
        <x-erro campo="recovery_code" id="recovery_code" />
      </div>

      <button type="submit" class="botao botao-passo larga">Entrar</button>
    </form>

    <p class="ent-volta"><a href="{{ route('login') }}">Voltar ao login</a></p>
@endsection
