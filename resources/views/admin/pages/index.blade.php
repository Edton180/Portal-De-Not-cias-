@extends('admin.layouts.app')
@section('title', 'Páginas')
@section('subtitle', 'Quem somos, Expediente, Anuncie, Política de privacidade e outras páginas fixas. As marcadas aparecem no rodapé.')
@section('actions')<a class="btn" href="{{ route('admin.pages.create') }}">+ Nova página</a>@endsection
@section('content')
<div class="table-wrap"><table class="t">
    <thead><tr><th>Página</th><th>Situação</th><th class="hide-sm">Rodapé</th><th></th></tr></thead>
    @foreach ($pages as $p)
        <tr><td class="title"><a href="{{ route('admin.pages.edit', $p) }}">{{ $p->title }}</a><small>/pagina/{{ $p->slug }}</small></td>
            <td><span class="pill pill-{{ $p->is_published ? 'green' : 'gray' }}">{{ $p->is_published ? 'Publicada' : 'Rascunho' }}</span></td>
            <td class="hide-sm">{{ $p->show_in_footer ? 'Sim' : 'Não' }}</td>
            <td class="actions"><a class="btn btn-xs btn-ghost" href="{{ $p->url() }}" target="_blank" rel="noopener">Ver</a> <a class="btn btn-xs" href="{{ route('admin.pages.edit', $p) }}">Editar</a></td></tr>
    @endforeach
</table></div>
@endsection
