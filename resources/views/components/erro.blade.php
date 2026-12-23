{{-- aviso do servidor embaixo do campo, um por campo; o mesmo desenho e o mesmo id do aviso do navegador (public/js/app.js) --}}
@props(['campo', 'id'])
@error($campo)<p class="erro-campo" id="{{ $id }}-erro" data-servidor>{{ $message }}</p>@enderror
