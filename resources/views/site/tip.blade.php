@extends('site.layouts.app')
@section('title', 'Envie sua notícia')
@section('content')
<div class="wrap narrow">
    <article class="post page">
        <span class="kicker">Participe</span>
        <h1 class="post-title">Envie sua notícia</h1>
        <p class="post-sub">Viu um fato que merece virar notícia? Mande fotos, vídeos e o que aconteceu. A redação apura antes de publicar.</p>
        @if (session('status'))<p class="form-ok">{{ session('status') }}</p>@endif
        <form class="form" method="post" action="{{ route('tips.store') }}" enctype="multipart/form-data">
            @csrf
            <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
            <label>Assunto<input type="text" name="title" required maxlength="200" value="{{ old('title') }}" placeholder="Ex.: Buraco na avenida principal"></label>
            <label>O que aconteceu?<textarea name="message" rows="7" required maxlength="8000">{{ old('message') }}</textarea></label>
            <label>Onde?<input type="text" name="location" maxlength="120" value="{{ old('location') }}" placeholder="Bairro, cidade"></label>
            <label>Foto, vídeo, áudio ou PDF (até 50 MB)<input type="file" name="attachment" accept="image/*,video/mp4,video/quicktime,video/webm,audio/*,application/pdf"></label>
            <div class="form-row">
                <label>Seu nome<input type="text" name="name" required maxlength="120" value="{{ old('name') }}"></label>
                <label>WhatsApp<input type="text" name="phone" maxlength="30" value="{{ old('phone') }}"></label>
            </div>
            <label>E-mail<input type="email" name="email" maxlength="150" value="{{ old('email') }}"></label>
            <label class="check"><input type="checkbox" name="allow_name" value="1"> Pode divulgar meu nome como autor da foto/vídeo.</label>
            <label class="check"><input type="checkbox" name="accept" value="1" required> Confirmo que o material é meu ou que tenho autorização para enviá-lo, e concordo com a <a href="{{ route('page.show', setting('privacy.policy_page', 'politica-de-privacidade')) }}">política de privacidade</a>.</label>
            @if ($errors->any())<div class="form-errors">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
            <button class="btn" type="submit">Enviar para a redação</button>
        </form>
    </article>
</div>
@endsection
