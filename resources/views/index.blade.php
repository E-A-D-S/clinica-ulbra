@extends('layout')
@section('title','Cadastro de paciente · Clínica ULBRA')
@section('vlibras', 'sim')
@section('content')

<div class="form-page">
  <div class="card">
    <div class="form-head">
      <h1>Cadastro de paciente</h1>
      <p class="muted">Preencha seus dados para solicitar atendimento na Clínica Escola.</p>
    </div>

    @if ($errors->any())
      <div class="alert alert-danger">
        @foreach ($errors->all() as $erro)
          <div>{{ $erro }}</div>
        @endforeach
      </div>
    @endif

    <form action="{{ route('paciente.store') }}" method="post">
      @csrf
      {{-- honeypot anti-spam: humano nao ve nem preenche --}}
      <input type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true" style="position:absolute;left:-9999px;height:0;width:0;opacity:0">

      <div class="form-grid">
        <div class="field"><label for="f-name">Nome completo *</label><input id="f-name" class="input" name="name" value="{{ old('name') }}" required></div>
        <div class="field"><label for="f-birth_date">Data de nascimento *</label><input id="f-birth_date" class="input" type="date" name="birth_date" value="{{ old('birth_date') }}" required></div>
        <div class="field"><label for="f-marital_status">Estado civil</label><input id="f-marital_status" class="input" name="marital_status" value="{{ old('marital_status') }}"></div>
      </div>

      {{-- Responsável: logo depois do estado civil, como no formulário de 2022. Só é obrigatório para menor de 18 anos (public/js/app.js). --}}
      <fieldset class="resp-details" id="bloco-responsavel">
        <legend>Responsável (para menores de idade)</legend>
        <div class="form-grid">
          <div class="field"><label for="f-name_father">Nome do responsável</label><input id="f-name_father" class="input" name="name_father" value="{{ old('name_father') }}"></div>
          <div class="field"><label for="f-address_father">Endereço do responsável</label><input id="f-address_father" class="input" name="address_father" value="{{ old('address_father') }}"></div>
          <div class="field"><label for="f-city_father">Cidade do responsável</label><input id="f-city_father" class="input" name="city_father" value="{{ old('city_father') }}"></div>
        </div>
      </fieldset>

      <div class="form-grid">
        <div class="field"><label for="f-email">E-mail *</label><input id="f-email" class="input" type="email" name="email" value="{{ old('email') }}" placeholder="voce@email.com" required></div>
      </div>

      <div class="form-grid">
        <div class="field"><label for="f-telephone">Telefone *</label><input id="f-telephone" class="input" name="telephone" value="{{ old('telephone') }}" data-mask="(00) 00000-0000" placeholder="(00) 00000-0000" required></div>
        <div class="field"><label for="f-rg">RG *</label><input id="f-rg" class="input" name="rg" value="{{ old('rg') }}" data-mask="00.000.000-0" placeholder="00.000.000-0" required></div>
        <div class="field"><label for="f-cpf">CPF *</label><input id="f-cpf" class="input" name="cpf" value="{{ old('cpf') }}" data-mask="000.000.000-00" placeholder="000.000.000-00" required></div>
      </div>

      <div class="form-grid">
        <div class="field"><label for="f-address">Endereço *</label><input id="f-address" class="input" name="address" value="{{ old('address') }}" required></div>
        <div class="field"><label for="f-Complement">Complemento *</label><input id="f-Complement" class="input" name="Complement" value="{{ old('Complement') }}" required></div>
        <div class="field"><label for="f-house_number">Número *</label><input id="f-house_number" class="input" name="house_number" value="{{ old('house_number') }}" required></div>
        <div class="field"><label for="f-city">Cidade *</label><input id="f-city" class="input" name="city" value="{{ old('city') }}" required></div>
        <div class="field"><label for="f-district">Bairro *</label><input id="f-district" class="input" name="district" value="{{ old('district') }}" required></div>
      </div>

      <div class="form-grid">
        <div class="field"><label for="f-time_service">Horário de preferência *</label><input id="f-time_service" class="input" name="time_service" value="{{ old('time_service') }}" data-mask="00:00" placeholder="14:00" required></div>
      </div>

      <div class="field"><label for="f-consultation">Motivo da consulta *</label><textarea id="f-consultation" class="input" name="consultation" required>{{ old('consultation') }}</textarea></div>

      <div class="lgpd-box">
        <p class="lgpd-title">Proteção de dados (LGPD)</p>
        <p>Os dados informados serão usados exclusivamente pela <b>Clínica Escola de Psicologia da ULBRA</b> para o agendamento e a realização do seu atendimento, ficando sob sigilo profissional. Você pode solicitar a qualquer momento a correção ou a remoção do seu cadastro da lista de atendimento. Por obrigação legal de guarda de prontuário (Resolução CFP 001/2009), o histórico clínico é mantido em arquivo, com acesso restrito.</p>
        <label class="check">
          <input type="checkbox" name="consentimento" value="1" required>
          <span>Li e concordo com o uso dos meus dados conforme a <a class="link" href="{{ route('privacidade') }}" target="_blank">Política de Privacidade</a>.</span>
        </label>
      </div>

      <div style="margin-top:20px;display:flex;gap:10px;flex-wrap:wrap">
        <button type="submit" class="btn btn-primary">Enviar cadastro</button>
        <a href="{{ route('paciente.homeScreen') }}" class="btn btn-ghost">Voltar</a>
      </div>
    </form>
  </div>
</div>

@endsection
