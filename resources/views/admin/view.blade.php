@extends('layout')
@section('title','Paciente · '.$patient->name)
@section('content')

<div class="painel-faixa">
  <div class="painel-linha">
    <div>
      <h1>{{ $patient->name }}</h1>
      <p class="painel-sub">Ficha do paciente</p>
    </div>
    <div class="acoes">
      @can('pacientes.imprimir')
      <a class="botao botao-linha botao-p" href="{{ route('paciente.generatePdf',$patient->id) }}" target="_blank">Imprimir contrato</a>
      <a class="botao botao-linha botao-p" href="{{ route('paciente.historico',$patient->id) }}" target="_blank">Imprimir histórico</a>
      @endcan
      <a class="botao botao-linha botao-p" href="{{ route('paciente.index') }}">Voltar</a>
    </div>
  </div>
</div>

<div class="painel">
  <div class="painel-corpo ficha">
    <section class="quadro ficha-dados" aria-label="Dados do paciente">
      <dl>
        <dt>Idade</dt><dd>{{ \Carbon\Carbon::parse($patient->birth_date)->age }} anos</dd>
        <dt>Nascimento</dt><dd>{{ \Carbon\Carbon::parse($patient->birth_date)->format('d/m/Y') }}</dd>
        <dt>Estado civil</dt><dd>{{ $patient->marital_status ?: '—' }}</dd>
        <dt>E-mail</dt><dd>{{ $patient->email ?: '—' }}</dd>
        <dt>Telefone</dt><dd>{{ $patient->telephone }}</dd>
        <dt>RG</dt><dd>{{ $patient->rg }}</dd>
        <dt>CPF</dt><dd>{{ $patient->cpf }}</dd>
        <dt>Endereço</dt><dd>{{ $patient->address }}, {{ $patient->house_number }} &middot; {{ $patient->district }}</dd>
        <dt>Cidade</dt><dd>{{ $patient->city }}</dd>
        <dt>Horário de preferência</dt><dd>{{ $patient->time_service }}</dd>
        @if(\Carbon\Carbon::parse($patient->birth_date)->age < 18)
          <dt>Responsável</dt><dd>{{ $patient->name_father ?: '—' }}</dd>
        @endif
        <dt class="bloco">Motivo da consulta</dt><dd class="bloco">{{ $patient->consultation }}</dd>
      </dl>
    </section>

    <div class="pilha">
      <section class="quadro" aria-labelledby="h-t">
        <h2 id="h-t">Histórico de atendimentos</h2>
        @can('atendimentos.registrar')
        @if(! auth()->user()->ehDemo())
        <form class="registrar" action="{{ route('paciente.atendimento.store',$patient->id) }}" method="post" data-ajuda-erro>
          @csrf
          <div class="dupla">
            <div class="campo"><label for="f-data_hora">Data e hora *</label><input id="f-data_hora" class="entrada" type="datetime-local" name="data_hora" value="{{ old('data_hora') }}" @invalido('data_hora', 'f-data_hora') required><x-erro campo="data_hora" id="f-data_hora" /></div>
            <div class="campo"><label for="f-profissional">Profissional / estagiário</label><input id="f-profissional" class="entrada" name="profissional" value="{{ old('profissional') }}" @invalido('profissional', 'f-profissional')><x-erro campo="profissional" id="f-profissional" /></div>
          </div>
          <div class="campo"><label for="f-anotacoes">Anotações da sessão *</label><textarea id="f-anotacoes" class="entrada" name="anotacoes" @invalido('anotacoes', 'f-anotacoes') required>{{ old('anotacoes') }}</textarea><x-erro campo="anotacoes" id="f-anotacoes" /></div>
          <div><button type="submit" class="botao botao-passo">Registrar atendimento</button></div>
        </form>
        @endif
        @endcan
      </section>

      @if($patient->atendimentos->count() === 0)
        <div class="quadro"><p class="vazio">Nenhum atendimento registrado ainda.</p></div>
      @else
        <ol class="quadro sessoes">
          @foreach($patient->atendimentos as $at)
          <li>
            <p class="sessao-topo">
              <b>{{ \Carbon\Carbon::parse($at->data_hora)->format('d/m/Y') }} às {{ \Carbon\Carbon::parse($at->data_hora)->format('H:i') }}</b>
              @if($at->profissional)<span>{{ $at->profissional }}</span>@endif
            </p>
            <p class="anotacoes">{{ $at->anotacoes }}</p>
          </li>
          @endforeach
        </ol>
      @endif
    </div>
  </div>
</div>

@endsection
