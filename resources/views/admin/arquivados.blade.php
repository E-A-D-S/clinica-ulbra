@extends('layout')
@section('title','Arquivados · Clínica ULBRA')
@section('content')

<div class="painel-faixa">
  <div class="painel-linha">
    <div>
      <h1>Pacientes arquivados</h1>
      <p class="painel-sub">Registros mantidos por obrigação legal de guarda de prontuário (Resolução CFP 001/2009). Podem ser restaurados, nunca são apagados.</p>
    </div>
    <div class="acoes"><a class="botao botao-linha botao-p" href="{{ route('paciente.index') }}">Voltar ao painel</a></div>
  </div>
</div>

<div class="painel">
  <div class="painel-corpo">
    <div class="quadro">
      @if(count($patient) === 0)
        <p class="vazio">Nenhum paciente arquivado.</p>
      @else
        <table class="tabela">
          <thead>
            <tr><th scope="col">Nome</th><th scope="col" class="num">Idade</th><th scope="col">Cidade</th><th scope="col">Arquivado em</th><th scope="col"><span class="so-leitor">Ações</span></th></tr>
          </thead>
          <tbody>
            @foreach($patient as $p)
            <tr>
              <td><b>{{ $p->name }}</b></td>
              <td class="num">{{ \Carbon\Carbon::parse($p->birth_date)->age }}</td>
              <td class="cidade">{{ $p->city }}</td>
              <td class="curto" data-r="Arquivado em">{{ \App\Support\Hora::local($p->deleted_at)->format('d/m/Y') }}</td>
              <td class="col-acoes">
                <div class="linha-acoes">
                  <a class="mini" href="{{ route('paciente.generatePdf',$p->id) }}" target="_blank" aria-label="Imprimir {{ $p->name }}">Imprimir</a>
                  <form action="{{ route('paciente.restaurar',$p->id) }}" method="post">
                    @csrf
                    @method('put')
                    <button type="submit" class="mini" aria-label="Restaurar {{ $p->name }}">Restaurar</button>
                  </form>
                </div>
              </td>
            </tr>
            @endforeach
          </tbody>
        </table>
      @endif
    </div>
  </div>
</div>

@endsection
