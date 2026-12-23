@extends('layout')
@section('title','Editar · '.$patient->name)
@section('content')

<div class="painel-faixa">
  <div class="painel-linha">
    <div>
      <h1>Editar paciente</h1>
      <p class="painel-sub">{{ $patient->name }}</p>
    </div>
    <div class="acoes"><a class="botao botao-linha botao-p" href="{{ route('paciente.index') }}">Voltar</a></div>
  </div>
</div>

<div class="painel">
  <div class="painel-corpo estreito">
    <div class="quadro miolo">
      <form class="form-interno" action="{{ route('paciente.update',$patient->id) }}" method="post" data-ajuda-erro>
        @csrf
        @method('put')

        <div class="grade">
          <div class="campo c6"><label for="f-name">Nome completo</label><input id="f-name" class="entrada" name="name" value="{{ old('name',$patient->name) }}" @invalido('name', 'f-name') required><x-erro campo="name" id="f-name" /></div>
          <div class="campo c3"><label for="f-birth_date">Data de nascimento</label><input id="f-birth_date" class="entrada" name="birth_date" type="date" value="{{ old('birth_date',$patient->birth_date) }}" @invalido('birth_date', 'f-birth_date') required><x-erro campo="birth_date" id="f-birth_date" /></div>
          <div class="campo c3"><label for="f-marital_status">Estado civil</label><input id="f-marital_status" class="entrada" name="marital_status" value="{{ old('marital_status',$patient->marital_status) }}" @invalido('marital_status', 'f-marital_status')><x-erro campo="marital_status" id="f-marital_status" /></div>
          <div class="campo c6"><label for="f-email">E-mail</label><input id="f-email" class="entrada" name="email" type="email" value="{{ old('email',$patient->email) }}" @invalido('email', 'f-email')><x-erro campo="email" id="f-email" /></div>
        </div>
        <div class="grade">
          <div class="campo c2"><label for="f-telephone">Telefone</label><input id="f-telephone" class="entrada" name="telephone" value="{{ old('telephone',$patient->telephone) }}" @invalido('telephone', 'f-telephone') data-mask="(00) 00000-0000" inputmode="numeric" required><x-erro campo="telephone" id="f-telephone" /></div>
          <div class="campo c2"><label for="f-rg">RG</label><input id="f-rg" class="entrada" name="rg" value="{{ old('rg',$patient->rg) }}" @invalido('rg', 'f-rg') data-mask="00.000.000-0" inputmode="numeric" required><x-erro campo="rg" id="f-rg" /></div>
          <div class="campo c2"><label for="f-cpf">CPF</label><input id="f-cpf" class="entrada" name="cpf" value="{{ old('cpf',$patient->cpf) }}" @invalido('cpf', 'f-cpf') data-mask="000.000.000-00" inputmode="numeric" required><x-erro campo="cpf" id="f-cpf" /></div>
        </div>
        <div class="grade">
          <div class="campo c6"><label for="f-address">Endereço</label><input id="f-address" class="entrada" name="address" value="{{ old('address',$patient->address) }}" @invalido('address', 'f-address') required><x-erro campo="address" id="f-address" /></div>
          <div class="campo c4"><label for="f-Complement">Complemento</label><input id="f-Complement" class="entrada" name="Complement" value="{{ old('Complement',$patient->Complement) }}" @invalido('Complement', 'f-Complement') required><x-erro campo="Complement" id="f-Complement" /></div>
          <div class="campo c2"><label for="f-house_number">Número</label><input id="f-house_number" class="entrada" name="house_number" value="{{ old('house_number',$patient->house_number) }}" @invalido('house_number', 'f-house_number') required><x-erro campo="house_number" id="f-house_number" /></div>
          <div class="campo c3"><label for="f-city">Cidade</label><input id="f-city" class="entrada" name="city" value="{{ old('city',$patient->city) }}" @invalido('city', 'f-city') required><x-erro campo="city" id="f-city" /></div>
          <div class="campo c3"><label for="f-district">Bairro</label><input id="f-district" class="entrada" name="district" value="{{ old('district',$patient->district) }}" @invalido('district', 'f-district') required><x-erro campo="district" id="f-district" /></div>
        </div>
        <div class="grade">
          <div class="campo c3"><label for="f-time_service">Horário de preferência</label><input id="f-time_service" class="entrada" name="time_service" value="{{ old('time_service',$patient->time_service) }}" @invalido('time_service', 'f-time_service') data-mask="00:00" inputmode="numeric" required><x-erro campo="time_service" id="f-time_service" /></div>
          <div class="campo c6"><label for="f-consultation">Motivo da consulta</label><textarea id="f-consultation" class="entrada" name="consultation" @invalido('consultation', 'f-consultation') required>{{ old('consultation',$patient->consultation) }}</textarea><x-erro campo="consultation" id="f-consultation" /></div>
        </div>
        <div class="grade">
          <div class="campo c6"><label for="f-name_father">Nome do responsável</label><input id="f-name_father" class="entrada" name="name_father" value="{{ old('name_father',$patient->name_father) }}" @invalido('name_father', 'f-name_father')><x-erro campo="name_father" id="f-name_father" /></div>
          <div class="campo c4"><label for="f-address_father">Endereço do responsável</label><input id="f-address_father" class="entrada" name="address_father" value="{{ old('address_father',$patient->address_father) }}" @invalido('address_father', 'f-address_father')><x-erro campo="address_father" id="f-address_father" /></div>
          <div class="campo c2"><label for="f-city_father">Cidade do responsável</label><input id="f-city_father" class="entrada" name="city_father" value="{{ old('city_father',$patient->city_father) }}" @invalido('city_father', 'f-city_father')><x-erro campo="city_father" id="f-city_father" /></div>
        </div>
        <button type="submit" class="botao botao-passo">Salvar alterações</button>
      </form>
    </div>
  </div>
</div>

@endsection
