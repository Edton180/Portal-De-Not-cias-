@extends('admin.layouts.app')
@section('title', 'Tags')
@section('subtitle', 'Assuntos das notícias. Renomear uma tag para o nome de outra junta as duas.')
@section('content')
<div class="card">
    <form class="inline-form" method="post" action="{{ route('admin.tags.store') }}">@csrf
        <div class="field"><label>Nova tag</label><input type="text" name="name" maxlength="60" required></div><button class="btn">Criar</button>
    </form>
</div>
<form class="filters" method="get"><input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar tag"><button class="btn btn-ghost">Buscar</button></form>
<div class="table-wrap"><table class="t">
    <thead><tr><th>Tag</th><th>Notícias</th><th></th></tr></thead>
    @forelse ($tags as $t)
        <tr>
            <td><form class="inline-form" method="post" action="{{ route('admin.tags.update', $t) }}">@csrf @method('PUT')<input type="text" name="name" value="{{ $t->name }}" style="max-width:260px"><button class="btn btn-xs btn-ghost">Salvar</button></form></td>
            <td>{{ $t->posts_count }}</td>
            <td class="actions"><a class="btn btn-xs btn-ghost" href="{{ $t->url() }}" target="_blank" rel="noopener">Ver</a>
                <form method="post" action="{{ route('admin.tags.destroy', $t) }}" data-confirm="Excluir a tag {{ $t->name }}?">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Excluir</button></form></td>
        </tr>
    @empty
        <tr><td colspan="3" class="empty">Nenhuma tag.</td></tr>
    @endforelse
</table></div>
{{ $tags->links() }}
@endsection
