@extends('layout')
@section('title','Auditoria')
@section('content')

<div class="painel-faixa">
  <h1>Auditoria</h1>
  <p class="painel-sub"><span>Registro de ações da equipe</span> <a href="{{ route('paciente.index') }}">Voltar ao painel</a></p>
</div>

<div class="painel">
  <div class="painel-corpo">
    <div class="quadro">
      @if(count($logs) === 0)
        <p class="vazio">Nenhum registro de auditoria ainda.</p>
      @else
        <table class="tabela">
          <thead>
            <tr><th scope="col">Data e hora</th><th scope="col">Quem</th><th scope="col">Ação</th><th scope="col">Detalhe</th><th scope="col">IP</th></tr>
          </thead>
          <tbody>
            @foreach($logs as $log)
            <tr>
              <td class="curto" data-r="Data e hora">{{ \App\Support\Hora::local($log->created_at)->format('d/m/Y H:i') }}</td>
              <td data-r="Quem">
                {{ $log->user_email ?: '—' }}
                @if($log->user_role)<br><span class="marca-papel">{{ \App\Support\Rbac::rotulo($log->user_role) }}</span>@endif
              </td>
              <td data-r="Ação"><b>{{ \App\Support\Auditoria::ROTULOS[$log->action] ?? $log->action }}</b></td>
              <td data-r="Detalhe" class="apoio">{{ \App\Support\Auditoria::descricao($log->description) }}@if($log->subject_id) (paciente #{{ $log->subject_id }})@endif</td>
              <td data-r="IP" class="apoio">{{ $log->ip }}</td>
            </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
    @if(count($logs) > 0)<p class="nota-inventado">Mostrando os {{ count($logs) }} registros mais recentes.</p>@endif
  </div>
</div>

@endsection
