@extends('admin.layouts.app')
@section('title', 'Envie sua notícia')
@section('subtitle', 'Pautas, fotos e vídeos enviados pelos leitores. Os arquivos ficam guardados fora da pasta pública.')
@section('content')
<nav class="tabs">
    <a href="{{ route('admin.tips.index') }}" class="{{ $status === '' ? 'on' : '' }}">Todas</a>
    @foreach (\App\Models\NewsTip::STATUSES as $k => $l)<a href="{{ route('admin.tips.index', ['status' => $k]) }}" class="{{ $status === $k ? 'on' : '' }}">{{ $l }}</a>@endforeach
</nav>
<div class="table-wrap"><table class="t">
    <thead><tr><th>Sugestão</th><th class="hide-sm">Leitor</th><th>Situação</th><th></th></tr></thead>
    @forelse ($tips as $t)
        <tr><td class="title"><a href="{{ route('admin.tips.show', $t) }}">{{ $t->title }}</a><small>{{ $t->location }} · {{ date_br($t->created_at) }}{{ $t->attachment_path ? ' · com anexo' : '' }}</small></td>
            <td class="hide-sm">{{ $t->name }}<br><span class="muted small">{{ $t->phone }} {{ $t->email }}</span></td>
            <td><span class="pill pill-{{ ['new' => 'amber', 'reviewing' => 'blue', 'used' => 'green', 'discarded' => 'gray'][$t->status] }}">{{ \App\Models\NewsTip::STATUSES[$t->status] }}</span></td>
            <td class="actions"><a class="btn btn-xs" href="{{ route('admin.tips.show', $t) }}">Abrir</a></td></tr>
    @empty
        <tr><td colspan="4" class="empty">Nenhuma sugestão.</td></tr>
    @endforelse
</table></div>
{{ $tips->links() }}
@endsection
