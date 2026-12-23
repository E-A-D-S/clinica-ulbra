@extends('layout')
@section('title','Painel · Pacientes')
@section('content')

<div class="painel-faixa">
  <div class="painel-linha">
    <div>
      <h1>Pacientes cadastrados</h1>
      <p class="painel-sub">
        <span>Painel administrativo&nbsp; @if(auth()->user())<span class="selo">{{ \App\Support\Rbac::rotulo(auth()->user()->getRoleNames()->first()) }}</span>@endif</span>
        @can('pacientes.arquivar')<a href="{{ route('paciente.arquivados') }}">Arquivados</a>@endcan
        @can('usuarios.gerenciar')<a href="{{ route('paciente.usuarios') }}">Equipe</a>@endcan
        @can('auditoria.ver')<a href="{{ route('paciente.auditoria') }}">Auditoria</a>@endcan
      </p>
    </div>
    <form class="busca" action="{{ route('paciente.index') }}" method="GET" role="search">
      <label class="so-leitor" for="busca">Buscar por nome</label>
      <input id="busca" class="entrada" type="search" name="search" value="{{ is_string(request('search')) ? request('search') : '' }}" placeholder="Buscar por nome">
      <button class="botao botao-passo" type="submit">Buscar</button>
    </form>
  </div>
</div>

<div class="painel">
  <div class="painel-corpo">
    @if(auth()->user() && is_null(auth()->user()->two_factor_confirmed_at) && ! auth()->user()->ehDemo())
      <div class="aviso aviso-conta">
        <span>Proteja sua conta: ative a <b>verificação em duas etapas</b> com um aplicativo autenticador.</span>
        <a class="botao botao-linha botao-p" href="{{ route('seguranca') }}">Ativar agora</a>
      </div>
    @endif

    <div class="quadro">
      @if(count($patient) === 0)
        <p class="vazio">Nenhum paciente encontrado.</p>
      @else
        <table class="tabela">
          <thead>
            <tr><th scope="col">Nome</th><th scope="col" class="num">Idade</th><th scope="col">Cidade</th><th scope="col">Motivo</th><th scope="col"><span class="so-leitor">Ações</span></th></tr>
          </thead>
          <tbody>
            @foreach($patient as $p)
            <tr>
              <td>@can('pacientes.ver')<a class="nome" href="{{ route('paciente.view',$p->id) }}">{{ $p->name }}</a>@else<b class="nome">{{ $p->name }}</b>@endcan</td>
              <td class="num">{{ \Carbon\Carbon::parse($p->birth_date)->age }}</td>
              <td class="cidade">{{ $p->city }}</td>
              <td class="motivo" title="{{ $p->consultation }}">{{ $p->consultation }}</td>
              <td class="col-acoes">
                <div class="linha-acoes">
                  @can('pacientes.ver')<a class="mini" href="{{ route('paciente.view',$p->id) }}" aria-label="Ver {{ $p->name }}">Ver</a>@endcan
                  @can('pacientes.editar')<a class="mini" href="{{ route('paciente.edit',$p->id) }}" aria-label="Editar {{ $p->name }}">Editar</a>@endcan
                  @can('pacientes.imprimir')<a class="mini" href="{{ route('paciente.generatePdf',$p->id) }}" target="_blank" aria-label="Imprimir {{ $p->name }}">Imprimir</a>@endcan
                  @can('pacientes.arquivar')
                  <form action="{{ route('paciente.destroy',$p->id) }}" method="post" data-confirmar="Arquivar este paciente? O histórico continua guardado e pode ser restaurado.">
                    @csrf
                    @method('delete')
                    <button type="submit" class="mini" aria-label="Arquivar {{ $p->name }}">Arquivar</button>
                  </form>
                  @endcan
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
