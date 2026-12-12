@extends('admin.layouts.app')
@section('title', 'Comentários')
@section('subtitle', 'Comentários dos leitores. Só aparecem no site depois de aprovados (ou automaticamente para quem já teve um aprovado, se você ativar em Configurações).')
@section('content')
<nav class="tabs">
    @foreach (['pending' => 'Aguardando', 'approved' => 'Aprovados', 'spam' => 'Spam', 'all' => 'Todos'] as $k => $l)
        <a href="{{ route('admin.comments.index', ['status' => $k]) }}" class="{{ $status === $k ? 'on' : '' }}">{{ $l }} @if ($k !== 'all')<span class="n">{{ $counts[$k] ?? 0 }}</span>@endif</a>
    @endforeach
</nav>
<form class="bulkbar" method="post" action="{{ route('admin.comments.bulk') }}" data-bulk-form>
    @csrf
    <select name="action" style="width:auto"><option value="approved">Aprovar</option><option value="spam">Marcar como spam</option><option value="pending">Voltar para aguardando</option><option value="delete">Excluir</option></select>
    <button class="btn btn-ghost btn-sm">Aplicar às marcadas</button>
</form>
<div class="table-wrap"><table class="t">
    <thead><tr><th><input type="checkbox" data-check-all></th><th>Comentário</th><th class="hide-sm">Notícia</th><th></th></tr></thead>
    @forelse ($comments as $c)
        <tr>
            <td><input type="checkbox" value="{{ $c->id }}" data-check-item></td>
            <td class="title"><strong>{{ $c->name }}</strong> <span class="muted small">{{ $c->email }} · {{ date_br($c->created_at) }}</span> <span class="pill pill-{{ ['pending' => 'amber', 'approved' => 'green', 'spam' => 'red'][$c->status] }}">{{ \App\Models\Comment::STATUSES[$c->status] }}</span><div style="margin-top:4px">{{ $c->body }}</div></td>
            <td class="hide-sm">@if ($c->post)<a href="{{ $c->post->url() }}#comentarios" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($c->post->title, 60) }}</a>@endif</td>
            <td class="actions">
                @if ($c->status !== 'approved')<form method="post" action="{{ route('admin.comments.update', $c) }}">@csrf @method('PUT')<input type="hidden" name="status" value="approved"><button class="btn btn-xs btn-ok">Aprovar</button></form>@endif
                @if ($c->status !== 'spam')<form method="post" action="{{ route('admin.comments.update', $c) }}">@csrf @method('PUT')<input type="hidden" name="status" value="spam"><button class="btn btn-xs btn-ghost">Spam</button></form>@endif
                <form method="post" action="{{ route('admin.comments.destroy', $c) }}" data-confirm="Excluir este comentário?">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Excluir</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="4" class="empty">Nada por aqui.</td></tr>
    @endforelse
</table></div>
{{ $comments->links() }}
@endsection
