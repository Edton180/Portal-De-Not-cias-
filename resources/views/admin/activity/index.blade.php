@extends('admin.layouts.app')
@section('title', 'Atividades')
@section('subtitle', 'Quem publicou, editou, apagou ou mudou configurações, e quando.')
@section('content')
<form class="filters" method="get"><select name="usuario"><option value="">Todas as pessoas</option>@foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('usuario') == $u->id)>{{ $u->name }}</option>@endforeach</select><button class="btn btn-ghost">Filtrar</button></form>
<div class="table-wrap"><table class="t">
    <thead><tr><th>Quando</th><th>Quem</th><th>O quê</th><th class="hide-sm">IP</th></tr></thead>
    @forelse ($logs as $l)
        <tr><td class="nowrap">{{ $l->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td><td>{{ $l->user?->name ?? 'sistema' }}</td><td>{{ $l->description }}@if ($l->subject_type === 'Post' && $l->subject_id) · <a href="{{ route('admin.posts.edit', $l->subject_id) }}">abrir</a>@endif</td><td class="hide-sm small muted">{{ $l->ip }}</td></tr>
    @empty
        <tr><td colspan="4" class="empty">Sem registros.</td></tr>
    @endforelse
</table></div>
{{ $logs->links() }}
@endsection
