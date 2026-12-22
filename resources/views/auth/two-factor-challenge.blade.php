@extends('layout')
@section('title','Verificação em duas etapas · Clínica ULBRA')
@section('content')

<div class="auth-wrap">
  <div class="card auth-card">
    <div class="auth-head">
      <img class="auth-logo" src="/img/ulbra.png" alt="ULBRA">
      <h1>Verificação em duas etapas</h1>
      <p class="muted">Digite o código de 6 dígitos do seu aplicativo autenticador. Se perdeu o acesso ao aplicativo, use um código de recuperação.</p>
    </div>

    @if ($errors->any())
      <div class="alert alert-danger" role="alert">
        @foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach
      </div>
    @endif

    <form method="POST" action="{{ route('two-factor.login') }}">
      @csrf

      <div class="field">
        <label for="code">Código do aplicativo</label>
        <input class="input" id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" autofocus>
      </div>

      <p class="muted" style="text-align:center;margin:4px 0 12px">ou</p>

      <div class="field">
        <label for="recovery_code">Código de recuperação</label>
        <input class="input" id="recovery_code" type="text" name="recovery_code" autocomplete="one-time-code">
      </div>

      <button type="submit" class="btn btn-primary btn-block">Entrar</button>
    </form>

    <p class="auth-alt"><a class="link" href="{{ route('login') }}">Voltar ao login</a></p>
  </div>
</div>

@endsection
