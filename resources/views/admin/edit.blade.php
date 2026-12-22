@extends('layout')
@section('title','Editar · '.$patient->name)
@section('content')

<div class="section-head">
  <div>
    <h1>Editar paciente</h1>
    <p class="muted">{{ $patient->name }}</p>
  </div>
  <a class="btn btn-ghost" href="{{ route('paciente.index') }}">Voltar</a>
</div>

@if ($errors->any())
  <div class="alert alert-danger">
    @foreach ($errors->all() as $erro)
      <div>{{ $erro }}</div>
    @endforeach
  </div>
@endif

<div class="card">
  <form action="{{ route('paciente.update',$patient->id) }}" method="post">
    @csrf
    @method('put')

    <div class="form-grid">
      <div class="field"><label for="f-name">Nome completo</label><input id="f-name" class="input" name="name" value="{{ old('name',$patient->name) }}" required></div>
      <div class="field"><label for="f-birth_date">Data de nascimento</label><input id="f-birth_date" class="input" type="date" name="birth_date" value="{{ old('birth_date',$patient->birth_date) }}" required></div>
      <div class="field"><label for="f-marital_status">Estado civil</label><input id="f-marital_status" class="input" name="marital_status" value="{{ old('marital_status',$patient->marital_status) }}"></div>
      <div class="field"><label for="f-email">E-mail</label><input id="f-email" class="input" type="email" name="email" value="{{ old('email',$patient->email) }}"></div>
    </div>

    <div class="form-grid">
      <div class="field"><label for="f-telephone">Telefone</label><input id="f-telephone" class="input" name="telephone" value="{{ old('telephone',$patient->telephone) }}" data-mask="(00) 00000-0000" required></div>
      <div class="field"><label for="f-rg">RG</label><input id="f-rg" class="input" name="rg" value="{{ old('rg',$patient->rg) }}" data-mask="00.000.000-0" required></div>
      <div class="field"><label for="f-cpf">CPF</label><input id="f-cpf" class="input" name="cpf" value="{{ old('cpf',$patient->cpf) }}" data-mask="000.000.000-00" required></div>
    </div>

    <div class="form-grid">
      <div class="field"><label for="f-address">Endereço</label><input id="f-address" class="input" name="address" value="{{ old('address',$patient->address) }}" required></div>
      <div class="field"><label for="f-Complement">Complemento</label><input id="f-Complement" class="input" name="Complement" value="{{ old('Complement',$patient->Complement) }}" required></div>
      <div class="field"><label for="f-house_number">Número</label><input id="f-house_number" class="input" name="house_number" value="{{ old('house_number',$patient->house_number) }}" required></div>
      <div class="field"><label for="f-city">Cidade</label><input id="f-city" class="input" name="city" value="{{ old('city',$patient->city) }}" required></div>
      <div class="field"><label for="f-district">Bairro</label><input id="f-district" class="input" name="district" value="{{ old('district',$patient->district) }}" required></div>
    </div>

    <div class="form-grid">
      <div class="field"><label for="f-time_service">Horário de preferência</label><input id="f-time_service" class="input" name="time_service" value="{{ old('time_service',$patient->time_service) }}" data-mask="00:00" required></div>
    </div>

    <div class="field"><label for="f-consultation">Motivo da consulta</label><textarea id="f-consultation" class="input" name="consultation" required>{{ old('consultation',$patient->consultation) }}</textarea></div>

    <div class="form-grid">
      <div class="field"><label for="f-name_father">Nome do responsável</label><input id="f-name_father" class="input" name="name_father" value="{{ old('name_father',$patient->name_father) }}"></div>
      <div class="field"><label for="f-address_father">Endereço do responsável</label><input id="f-address_father" class="input" name="address_father" value="{{ old('address_father',$patient->address_father) }}"></div>
      <div class="field"><label for="f-city_father">Cidade do responsável</label><input id="f-city_father" class="input" name="city_father" value="{{ old('city_father',$patient->city_father) }}"></div>
    </div>

    <div style="margin-top:8px">
      <button type="submit" class="btn btn-primary">Salvar alterações</button>
    </div>
  </form>
</div>

@endsection
