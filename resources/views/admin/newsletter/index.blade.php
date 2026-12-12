@extends('admin.layouts.app')
@section('title', 'Newsletter')
@section('subtitle', 'Inscritos com confirmação por e-mail (LGPD) e envio de resumos com as notícias escolhidas.')
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.newsletter.export') }}">Baixar lista (CSV)</a>@endsection
@section('content')
<div class="cards">
    <div class="stat"><span>Inscritos confirmados</span><strong>{{ number_br($active) }}</strong></div>
    <div class="stat"><span>Aguardando confirmação</span><strong>{{ number_br($pending) }}</strong></div>
</div>
<div class="split">
    <div>
        <form class="filters" method="get"><input type="search" name="q" value="{{ request('q') }}" placeholder="Buscar e-mail"><button class="btn btn-ghost">Buscar</button></form>
        <div class="table-wrap"><table class="t">
            <thead><tr><th>E-mail</th><th>Situação</th><th class="hide-sm">Desde</th><th></th></tr></thead>
            @forelse ($subscribers as $s)
                <tr><td>{{ $s->email }}<br><span class="muted small">{{ $s->name }}</span></td><td><span class="pill pill-{{ $s->unsubscribed_at ? 'gray' : ($s->confirmed_at ? 'green' : 'amber') }}">{{ $s->situation() }}</span></td><td class="hide-sm">{{ $s->created_at->format('d/m/Y') }}</td>
                    <td class="actions"><form method="post" action="{{ route('admin.newsletter.destroy', $s) }}" data-confirm="Remover este e-mail?">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Remover</button></form></td></tr>
            @empty
                <tr><td colspan="4" class="empty">Nenhum inscrito ainda. O formulário aparece no rodapé, na coluna lateral e na página inicial.</td></tr>
            @endforelse
        </table></div>
        {{ $subscribers->links() }}
    </div>
    <form class="card" method="post" action="{{ route('admin.newsletter.send') }}" data-confirm="Enviar a newsletter para todos os inscritos confirmados?">
        @csrf
        <h2>Enviar newsletter</h2>
        <div class="field" style="margin-top:12px"><label>Assunto</label><input type="text" name="subject" required maxlength="150" value="{{ old('subject', 'As principais notícias de hoje - '.setting('site.name')) }}"></div>
        <div class="field"><label>Introdução (opcional)</label><textarea name="intro" rows="3"></textarea></div>
        <div class="field"><label>Notícias (marque até 15)</label>
            <div style="max-height:320px;overflow:auto;border:1px solid var(--bd);border-radius:8px;padding:8px">
                @foreach ($recent as $p)<label class="check"><input type="checkbox" name="posts[]" value="{{ $p->id }}" @checked($loop->index < 6)> <span>{{ $p->title }} <small>{{ date_br($p->published_at) }}</small></span></label>@endforeach
            </div>
        </div>
        <button class="btn" type="submit">Enviar para {{ number_br($active) }} inscrito(s)</button>
        <p class="help">O envio é feito em segundo plano pela fila (cron). Configure o e-mail no arquivo .env (veja a documentação).</p>
    </form>
</div>
@endsection
