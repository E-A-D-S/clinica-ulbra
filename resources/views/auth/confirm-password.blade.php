@extends('layout')
@section('title','Confirmar senha · Clínica ULBRA')
@section('content')

<div class="auth-wrap">
  <div class="card auth-card">
    <div class="auth-head">
      <img class="auth-logo" src="/img/ulbra.png" alt="ULBRA">
      <h1>Confirmar senha</h1>
      <p class="muted">Esta é uma área protegida. Confirme sua senha para continuar.</p>
    </div>

    @if ($errors->any())
      <div class="alert alert-danger" role="alert">
        @foreach ($errors->all() as $erro)<div>{{ $erro }}</div>@endforeach
      </div>
    @endif

    <form method="POST" action="{{ route('password.confirm') }}">
      @csrf

      <div class="field">
        <label for="password">Senha</label>
        <input class="input" id="password" type="password" name="password" required autocomplete="current-password" autofocus>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Confirmar</button>
    </form>
  </div>
</div>

@endsection
