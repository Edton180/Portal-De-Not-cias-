@extends('site.layouts.app')
@section('title', 'Fale conosco')
@section('content')
<div class="wrap narrow">
    <article class="post page">
        <h1 class="post-title">Fale conosco</h1>
        <p class="post-sub">{{ setting('contact.intro') }}</p>
        <ul class="contact-info">
            @if (setting('site.email'))<li>@include('site.partials.icon', ['n' => 'mail']) <a href="mailto:{{ setting('site.email') }}">{{ setting('site.email') }}</a></li>@endif
            @if (setting('site.whatsapp'))<li>@include('site.partials.icon', ['n' => 'whatsapp']) <a href="{{ whatsapp_url(setting('site.whatsapp')) }}" target="_blank" rel="noopener">{{ setting('site.whatsapp') }}</a></li>@endif
            @if (setting('site.phone'))<li>Telefone: {{ setting('site.phone') }}</li>@endif
            @if (setting('site.address'))<li>{{ setting('site.address') }}</li>@endif
        </ul>
        @if (session('status'))<p class="form-ok">{{ session('status') }}</p>@endif
        <form class="form" method="post" action="{{ route('contact.store') }}">
            @csrf
            <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
            <div class="form-row">
                <label>Nome<input type="text" name="name" required maxlength="120" value="{{ old('name') }}" autocomplete="name"></label>
                <label>E-mail<input type="email" name="email" required maxlength="150" value="{{ old('email') }}" autocomplete="email"></label>
            </div>
            <div class="form-row">
                @if (setting('contact.show_phone', true))<label>Telefone / WhatsApp<input type="text" name="phone" maxlength="30" value="{{ old('phone') }}" autocomplete="tel"></label>@endif
                <label>Assunto
                    @if ($subjects)
                        <select name="subject" required><option value="">Escolha...</option>@foreach ($subjects as $s)<option value="{{ str_replace(',', '', $s) }}" @selected(old('subject') === str_replace(',', '', $s))>{{ $s }}</option>@endforeach</select>
                    @else
                        <input type="text" name="subject" maxlength="150" value="{{ old('subject') }}">
                    @endif
                </label>
            </div>
            @foreach ($fields as $f)
                @php($name = 'extra['.$f['key'].']')
                @php($val = old('extra.'.$f['key']))
                @if ($f['type'] === 'checkbox')
                    <label class="check"><input type="checkbox" name="{{ $name }}" value="1" @checked($val) @required($f['required'])> {{ $f['label'] }}</label>
                @elseif ($f['type'] === 'textarea')
                    <label>{{ $f['label'] }}<textarea name="{{ $name }}" rows="3" @required($f['required'])>{{ $val }}</textarea></label>
                @elseif ($f['type'] === 'select')
                    <label>{{ $f['label'] }}<select name="{{ $name }}" @required($f['required'])><option value="">Escolha...</option>@foreach (preg_split('/[\r\n;]+/', (string) $f['options']) as $o)@if (trim($o) !== '')<option value="{{ str_replace(',', '', trim($o)) }}" @selected($val === str_replace(',', '', trim($o)))>{{ trim($o) }}</option>@endif @endforeach</select></label>
                @else
                    <label>{{ $f['label'] }}<input type="{{ $f['type'] }}" name="{{ $name }}" value="{{ $val }}" @required($f['required'])></label>
                @endif
            @endforeach
            <label>Mensagem<textarea name="message" rows="6" required maxlength="5000">{{ old('message') }}</textarea></label>
            <label class="check"><input type="checkbox" name="accept" value="1" required> Concordo com o uso dos meus dados para responder a esta mensagem (<a href="{{ route('page.show', setting('privacy.policy_page', 'politica-de-privacidade')) }}">política de privacidade</a>).</label>
            @if ($errors->any())<div class="form-errors">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
            <button class="btn" type="submit">Enviar mensagem</button>
        </form>
    </article>
</div>
@endsection
