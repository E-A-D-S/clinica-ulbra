@extends('layout')
@section('title','Equipe · Acessos')
@section('content')

<div class="painel-faixa">
  <h1>Equipe</h1>
  <p class="painel-sub"><span>Gestão de acessos por papel</span> <a href="{{ route('paciente.index') }}">Voltar ao painel</a></p>
</div>

<div class="painel">
  <div class="painel-corpo pilha">
    <section class="quadro miolo" aria-labelledby="liberar-t">
      <h2 id="liberar-t">Liberar novo acesso</h2>
      <p class="apoio">
        Informe o e-mail e o papel. A pessoa entra com o Google nesse e-mail e já recebe o acesso.
        @unless($ehDono)<br>Como tutor, você pode liberar acesso de <b>estagiário</b>.@endunless
      </p>
      <form class="form-interno" action="{{ route('paciente.usuarios.store') }}" method="post" data-ajuda-erro>
        @csrf
        <div class="grade">
          <div class="campo c3">
            <label for="email">E-mail (conta Google)</label>
            <input class="entrada" id="email" type="email" name="email" value="{{ old('email') }}" @invalido('email', 'email') required placeholder="pessoa@gmail.com">
            <x-erro campo="email" id="email" />
          </div>
          <div class="campo c3">
            <label for="role">Papel</label>
            <select class="entrada" id="role" name="role" @invalido('role', 'role') required>
              @if($ehDono)<option value="tutor">Tutor (professor/supervisor)</option>@endif
              <option value="estagiario">Estagiário</option>
            </select>
            <x-erro campo="role" id="role" />
          </div>
        </div>
        <button type="submit" class="botao botao-passo">Liberar acesso</button>
      </form>
    </section>

    <div class="quadro">
      @if(count($autorizados) === 0)
        <p class="vazio">Nenhum acesso liberado ainda.</p>
      @else
        <table class="tabela">
          <thead>
            <tr><th scope="col">E-mail</th><th scope="col">Papel</th><th scope="col">Status</th><th scope="col"><span class="so-leitor">Ações</span></th></tr>
          </thead>
          <tbody>
            @foreach($autorizados as $a)
            <tr>
              <td><b>{{ $a->email }}</b></td>
              <td data-r="Papel"><span class="marca-papel">{{ \App\Support\Rbac::rotulo($a->role) }}</span></td>
              <td data-r="Status">
                @if($a->active)
                  <span class="estado">Ativo</span>
                @else
                  <span class="estado-nao">Inativo</span>
                @endif
              </td>
              <td class="col-acoes">
                @if($a->role === 'dono' || in_array(strtolower($a->email), \App\Support\Acesso::donosConfigurados(), true))
                  <span class="apoio">Dono principal (protegido)</span>
                @else
                <div class="linha-acoes">
                  <form action="{{ route('paciente.usuarios.toggle',$a->id) }}" method="post">
                    @csrf @method('put')
                    <button type="submit" class="mini">{{ $a->active ? 'Desativar' : 'Ativar' }}</button>
                  </form>
                  <form action="{{ route('paciente.usuarios.destroy',$a->id) }}" method="post" data-confirmar="Remover o acesso de {{ $a->email }}?">
                    @csrf @method('delete')
                    <button type="submit" class="mini">Remover</button>
                  </form>
                </div>
                @endif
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
