@extends('layout')
@section('title','Cadastro de paciente · Clínica ULBRA')
@section('vlibras', 'sim')
@section('aviso-proprio', 'sim')
@section('content')

<div class="cad">
  <div class="cad-sala" aria-hidden="true">
    <picture>
      <source media="(max-width: 1000px)" srcset="@ativo('img/cadastro-faixa.webp')" width="1200" height="420">
      <img src="@ativo('img/cadastro.webp')" width="1080" height="1986" alt="">
    </picture>
    <span class="legenda">Ilustração</span>
  </div>
  <div>
    <div class="cad-topo">
      @if(session()->has('paciente'))
        <div class="aviso aviso-certo" role="status" aria-live="polite">{{ session()->get('paciente') }}</div>
      @endif
      <h1>Cadastro de paciente</h1>
      <p>Preencha seus dados para solicitar atendimento na Clínica Escola.</p>
      @if(session('preencher_de_novo'))
        <div class="erro-campo" role="alert">Por segurança, preencha de novo o CPF, o RG e o motivo da consulta.</div>
      @endif
    </div>

    <form action="{{ route('paciente.store') }}" method="post" data-ajuda-erro>
      @csrf
      {{-- honeypot anti-spam: humano nao ve nem preenche --}}
      <input class="isca" type="text" name="website" value="" tabindex="-1" autocomplete="off" aria-hidden="true">

      <div class="grade">
          <div class="campo c6"><label for="f-name">Nome completo *</label><input id="f-name" class="entrada" name="name" value="{{ old('name') }}" @invalido('name', 'f-name') autocomplete="name" required><x-erro campo="name" id="f-name" /></div>
          <div class="campo c3"><label for="f-birth_date">Data de nascimento *</label><input id="f-birth_date" class="entrada" name="birth_date" type="date" value="{{ old('birth_date') }}" @invalido('birth_date', 'f-birth_date') autocomplete="bday" required><x-erro campo="birth_date" id="f-birth_date" /></div>
          <div class="campo c3"><label for="f-marital_status">Estado civil</label><input id="f-marital_status" class="entrada" name="marital_status" value="{{ old('marital_status') }}" @invalido('marital_status', 'f-marital_status')><x-erro campo="marital_status" id="f-marital_status" /></div>
      </div>

      {{-- Responsável: logo depois do estado civil, como no formulário de 2022. Só é obrigatório para menor de 18 anos (public/js/app.js). --}}
      <fieldset class="resp" id="bloco-responsavel">
        <legend>Responsável (para menores de idade)</legend>
        <div class="grade">
          <div class="campo c6"><label for="f-name_father">Nome do responsável</label><input id="f-name_father" class="entrada" name="name_father" value="{{ old('name_father') }}" @invalido('name_father', 'f-name_father')><x-erro campo="name_father" id="f-name_father" /></div>
          <div class="campo c4"><label for="f-address_father">Endereço do responsável</label><input id="f-address_father" class="entrada" name="address_father" value="{{ old('address_father') }}" @invalido('address_father', 'f-address_father')><x-erro campo="address_father" id="f-address_father" /></div>
          <div class="campo c2"><label for="f-city_father">Cidade do responsável</label><input id="f-city_father" class="entrada" name="city_father" value="{{ old('city_father') }}" @invalido('city_father', 'f-city_father')><x-erro campo="city_father" id="f-city_father" /></div>
        </div>
      </fieldset>

      <div class="grade">
          <div class="campo c6"><label for="f-email">E-mail *</label><input id="f-email" class="entrada" name="email" type="email" value="{{ old('email') }}" @invalido('email', 'f-email') autocomplete="email" placeholder="voce@email.com" required><x-erro campo="email" id="f-email" /></div>
          <div class="campo c2"><label for="f-telephone">Telefone *</label><input id="f-telephone" class="entrada" name="telephone" value="{{ old('telephone') }}" @invalido('telephone', 'f-telephone') data-mask="(00) 00000-0000" inputmode="numeric" placeholder="(00) 00000-0000" autocomplete="tel-national" required><x-erro campo="telephone" id="f-telephone" /></div>
          <div class="campo c2"><label for="f-rg">RG *</label><input id="f-rg" class="entrada" name="rg" value="{{ old('rg') }}" @invalido('rg', 'f-rg') data-mask="00.000.000-0" inputmode="numeric" placeholder="00.000.000-0" autocomplete="off" required><x-erro campo="rg" id="f-rg" />@if(session('preencher_de_novo'))<span class="apoio">Preencha de novo.</span>@endif</div>
          <div class="campo c2"><label for="f-cpf">CPF *</label><input id="f-cpf" class="entrada" name="cpf" value="{{ old('cpf') }}" @invalido('cpf', 'f-cpf') data-mask="000.000.000-00" inputmode="numeric" placeholder="000.000.000-00" autocomplete="off" required><x-erro campo="cpf" id="f-cpf" />@if(session('preencher_de_novo'))<span class="apoio">Preencha de novo.</span>@endif</div>
      </div>

      <div class="grade">
          <div class="campo c6"><label for="f-address">Endereço *</label><input id="f-address" class="entrada" name="address" value="{{ old('address') }}" @invalido('address', 'f-address') autocomplete="address-line1" required><x-erro campo="address" id="f-address" /></div>
          <div class="campo c4"><label for="f-Complement">Complemento *</label><input id="f-Complement" class="entrada" name="Complement" value="{{ old('Complement') }}" @invalido('Complement', 'f-Complement') autocomplete="address-line2" required><x-erro campo="Complement" id="f-Complement" /></div>
          <div class="campo c2"><label for="f-house_number">Número *</label><input id="f-house_number" class="entrada" name="house_number" value="{{ old('house_number') }}" @invalido('house_number', 'f-house_number') required><x-erro campo="house_number" id="f-house_number" /></div>
          <div class="campo c3"><label for="f-city">Cidade *</label><input id="f-city" class="entrada" name="city" value="{{ old('city') }}" @invalido('city', 'f-city') autocomplete="address-level2" required><x-erro campo="city" id="f-city" /></div>
          <div class="campo c3"><label for="f-district">Bairro *</label><input id="f-district" class="entrada" name="district" value="{{ old('district') }}" @invalido('district', 'f-district') autocomplete="address-level3" required><x-erro campo="district" id="f-district" /></div>
      </div>

      <div class="grade">
          <div class="campo c3"><label for="f-time_service">Horário de preferência *</label><input id="f-time_service" class="entrada" name="time_service" value="{{ old('time_service') }}" @invalido('time_service', 'f-time_service') data-mask="00:00" inputmode="numeric" placeholder="14:00" required><x-erro campo="time_service" id="f-time_service" /></div>
          <div class="campo c6"><label for="f-consultation">Motivo da consulta *</label><textarea id="f-consultation" class="entrada" name="consultation" @invalido('consultation', 'f-consultation') required>{{ old('consultation') }}</textarea><x-erro campo="consultation" id="f-consultation" />@if(session('preencher_de_novo'))<span class="apoio">Preencha de novo.</span>@endif</div>
      </div>

      <div class="lgpd">
        <p class="lgpd-titulo">Proteção de dados (LGPD)</p>
        <p>Os dados informados serão usados exclusivamente pela <b>Clínica Escola de Psicologia da ULBRA</b> para o agendamento e a realização do seu atendimento, ficando sob sigilo profissional. Você pode solicitar a qualquer momento a correção ou a remoção do seu cadastro da lista de atendimento. Por obrigação legal de guarda de prontuário (Resolução CFP 001/2009), o histórico clínico é mantido em arquivo, com acesso restrito.</p>
        <label class="marcar">
          <input id="f-consentimento" type="checkbox" name="consentimento" value="1" @invalido('consentimento', 'f-consentimento') required>
          <span>Li e concordo com o uso dos meus dados conforme a <a href="{{ route('privacidade') }}" target="_blank">Política de Privacidade</a>.</span>
        </label>
        <x-erro campo="consentimento" id="f-consentimento" />
      </div>

      <div class="acoes">
        <p class="lembrete">Projeto de portfólio: não envie dados reais.</p>
        <button type="submit" class="botao botao-passo botao-grande">Enviar cadastro</button>
        <a href="{{ route('paciente.homeScreen') }}" class="botao botao-linha botao-grande">Voltar</a>
      </div>
    </form>
  </div>
</div>

@endsection
