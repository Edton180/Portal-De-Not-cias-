@extends('admin.layouts.app')
@section('title', $tip->title)
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.tips.index') }}">← Voltar</a>@if (auth()->user()->hasPermission('posts.create'))<a class="btn" href="{{ route('admin.posts.create') }}">Escrever notícia</a>@endif @endsection
@section('content')
<div class="split">
    <div class="card">
        <p class="muted">{{ $tip->location }} · recebida em {{ $tip->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
        <div style="white-space:pre-wrap;line-height:1.6;font-size:15px">{{ $tip->message }}</div>
        @if ($tip->attachment_path)<p style="margin-top:16px"><a class="btn btn-ghost" href="{{ route('admin.tips.download', $tip) }}">Baixar anexo ({{ $tip->attachment_name }})</a></p>@endif
    </div>
    <div class="card">
        <h2>Leitor</h2>
        <p>{{ $tip->name }}<br>@if ($tip->phone){{ $tip->phone }} · <a href="{{ whatsapp_url($tip->phone) }}" target="_blank" rel="noopener">WhatsApp</a><br>@endif @if ($tip->email)<a href="mailto:{{ $tip->email }}">{{ $tip->email }}</a>@endif</p>
        <p class="{{ $tip->allow_name ? '' : 'muted' }}">{{ $tip->allow_name ? 'Autorizou divulgar o nome como crédito.' : 'Não autorizou divulgar o nome.' }}</p>
        <form method="post" action="{{ route('admin.tips.update', $tip) }}">@csrf @method('PUT')
            <div class="field"><label>Situação</label><select name="status">@foreach (\App\Models\NewsTip::STATUSES as $k => $l)<option value="{{ $k }}" @selected($tip->status === $k)>{{ $l }}</option>@endforeach</select></div>
            <button class="btn">Salvar</button>
        </form>
        <form method="post" action="{{ route('admin.tips.destroy', $tip) }}" data-confirm="Excluir esta sugestão e o anexo?" style="margin-top:10px">@csrf @method('DELETE')<button class="btn btn-danger btn-sm">Excluir</button></form>
    </div>
</div>
@endsection
