@extends('admin.layouts.app')
@section('title', 'Rádio e músicas')
@section('subtitle', 'Envie suas músicas e monte as listas. Com o modo "Rádio própria", o site toca tudo sozinho, como uma rádio no ar.')
@section('content')
<div class="card">
    <h2>Programa ao vivo</h2>
    @php($liveOn = (bool) setting('radio.live_on'))
    <p>@if ($liveOn)<b style="color:#d90f1a">● NO AR:</b> {{ setting('radio.live_title') ?: 'Programa ao vivo' }}@else Nenhum programa ao vivo agora. A rádio segue a programação normal.@endif</p>
    <form method="post" action="{{ route('admin.radio.live.toggle') }}" style="display:inline">@csrf<button class="btn {{ $liveOn ? 'btn-danger' : '' }}" type="submit">{{ $liveOn ? 'Sair do ar' : 'Entrar no ar ao vivo' }}</button></form>
    <a class="btn btn-light" href="{{ route('admin.settings.edit', 'aovivo') }}">Configurar o programa ao vivo</a>
</div>

<div class="card">
    <h2>Situação</h2>
    @php($auto = \App\Support\AutoDj::isOn())
    <p>Modo da rádio: <b>{{ $auto ? 'Rádio própria (toca as músicas daqui)' : 'Link de uma rádio no ar (stream)' }}</b>
        · <a href="{{ route('admin.settings.edit', 'aovivo') }}">mudar em Configurações › Rádio, TV e extras</a></p>
    @if ($now)
        <p>Tocando agora: <b>{{ $now['track']->label() }}</b> ({{ $now['track']->durationLabel() }}) · começou há {{ gmdate('i:s', $now['offset']) }}@if ($now['next']) · a seguir: {{ $now['next']->label() }}@endif</p>
    @elseif ($auto)
        <p class="help">Nenhuma música tocável ainda: envie ao menos uma abaixo.</p>
    @endif
    <p class="help">{{ $tracks->count() }} música(s) · {{ floor($totalSeconds / 3600) }}h{{ str_pad((string) floor(($totalSeconds % 3600) / 60), 2, '0', STR_PAD_LEFT) }}min no ar antes de repetir. O relógio do servidor define a faixa de cada momento: todos os ouvintes escutam a mesma música no mesmo ponto.</p>
</div>

<div class="card" data-radio-upload data-url="{{ route('admin.radio.upload') }}" data-max="{{ $maxUpload }}">
    <h2>Enviar músicas</h2>
    <p class="help">MP3, M4A, AAC, OGG ou WAV, até 60 MB cada. Pode escolher várias de uma vez. Limite do seu servidor por arquivo: <b>{{ number_format($maxUpload / 1048576, 0) }} MB</b>. Envie apenas músicas e locuções que você tem direito de transmitir (no Brasil, rádio na internet pede a licença do ECAD para músicas de terceiros).</p>
    <input type="file" accept=".mp3,.m4a,.aac,.ogg,.wav,audio/*" multiple data-radio-files>
    <ul class="upload-list" data-radio-upload-list></ul>
</div>

<div class="card">
    <h2>Biblioteca</h2>
    <div class="table-wrap"><table class="t">
        <thead><tr><th>Música</th><th>Artista</th><th>Duração</th><th>No ar</th><th>Ouvir</th><th></th></tr></thead>
        @forelse ($tracks as $t)
            <tr>
                <td><input form="trk-{{ $t->id }}" type="text" name="title" value="{{ $t->title }}" maxlength="120" required></td>
                <td><input form="trk-{{ $t->id }}" type="text" name="artist" value="{{ $t->artist }}" maxlength="120"></td>
                <td>{{ $t->durationLabel() }}</td>
                <td><label class="check"><input form="trk-{{ $t->id }}" type="checkbox" name="active" value="1" @checked($t->active)> tocar</label></td>
                <td><audio controls preload="none" src="{{ $t->url() }}" style="height:32px;max-width:220px"></audio></td>
                <td class="actions">
                    <form id="trk-{{ $t->id }}" method="post" action="{{ route('admin.radio.track.update', $t) }}">@csrf @method('PUT')<button class="btn btn-xs btn-ghost">Salvar</button></form>
                    <form method="post" action="{{ route('admin.radio.track.destroy', $t) }}" data-confirm="Excluir a música {{ $t->title }}? O arquivo também é apagado.">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Excluir</button></form></td>
            </tr>
        @empty
            <tr><td colspan="6" class="empty">Nenhuma música ainda.</td></tr>
        @endforelse
    </table></div>
</div>

<div class="card">
    <h2>Listas de reprodução</h2>
    <p class="help">Uma lista é um conjunto de músicas numa ordem. Escolha a lista padrão em Configurações › Rádio, TV e extras, ou ligue uma lista a um programa da grade (ex.: "Manhã" toca a lista Pop, "Noite" toca a lista Calma). Sem nenhuma lista, toca a biblioteca inteira.</p>
    <form class="inline-form" method="post" action="{{ route('admin.radio.playlist.store') }}">@csrf
        <div class="field"><label>Nova lista</label><input type="text" name="name" maxlength="80" required placeholder="Pop da manhã"></div><button class="btn">Criar lista</button>
    </form>
    @foreach ($playlists as $pl)
        @php($inList = $pl->tracks->pluck('pivot.position', 'id'))
        <form method="post" action="{{ route('admin.radio.playlist.update', $pl) }}" class="playlist-box">@csrf @method('PUT')
            <div class="row"><div class="field"><label>Nome</label><input type="text" name="name" value="{{ $pl->name }}" maxlength="80" required></div>
                <div class="field"><label class="check"><input type="checkbox" name="shuffle" value="1" @checked($pl->shuffle)> Ordem aleatória (muda todo dia, igual para todos)</label></div></div>
            <div class="table-wrap"><table class="t">
                <thead><tr><th>Na lista</th><th>Música</th><th>Ordem</th></tr></thead>
                @foreach ($tracks as $t)
                    <tr><td><input type="checkbox" name="tracks[]" value="{{ $t->id }}" @checked($inList->has($t->id))></td><td>{{ $t->label() }} <small>({{ $t->durationLabel() }})</small></td><td><input type="number" name="order[{{ $t->id }}]" value="{{ $inList->get($t->id, 0) }}" min="0" max="9999" style="width:80px"></td></tr>
                @endforeach
            </table></div>
            <button class="btn">Salvar lista</button>
        </form>
        <form method="post" action="{{ route('admin.radio.playlist.destroy', $pl) }}" data-confirm="Excluir a lista {{ $pl->name }}?" style="margin-bottom:18px">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Excluir lista {{ $pl->name }}</button></form>
    @endforeach
</div>
@endsection
