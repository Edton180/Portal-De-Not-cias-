@extends('admin.layouts.app')
@section('title', 'Anunciantes')
@section('subtitle', 'Clientes da publicidade. Cada anúncio pode ser ligado a um anunciante para o relatório.')
@section('actions')<a class="btn" href="{{ route('admin.advertisers.create') }}">+ Novo anunciante</a>@endsection
@section('content')
<div class="table-wrap"><table class="t">
    <thead><tr><th>Anunciante</th><th class="hide-sm">Contato</th><th>Anúncios</th><th class="hide-sm">Impressões</th><th class="hide-sm">Cliques</th><th></th></tr></thead>
    @forelse ($advertisers as $a)
        <tr><td class="title"><a href="{{ route('admin.advertisers.edit', $a) }}">{{ $a->name }}</a><small>{{ $a->document }}</small></td>
            <td class="hide-sm">{{ $a->contact_name }}<br><span class="muted small">{{ $a->email }} {{ $a->phone }}</span></td>
            <td>{{ $a->ads_count }}</td><td class="hide-sm">{{ number_br((int) $a->ads_sum_impressions) }}</td><td class="hide-sm">{{ number_br((int) $a->ads_sum_clicks) }}</td>
            <td class="actions"><a class="btn btn-xs btn-ghost" href="{{ route('admin.ads.report', ['anunciante' => $a->id]) }}">Relatório</a> <a class="btn btn-xs btn-ghost" href="{{ route('admin.ads.report.pdf', ['anunciante' => $a->id]) }}" target="_blank" rel="noopener">PDF</a> <a class="btn btn-xs" href="{{ route('admin.advertisers.edit', $a) }}">Editar</a></td></tr>
    @empty
        <tr><td colspan="6" class="empty">Nenhum anunciante.</td></tr>
    @endforelse
</table></div>
@endsection
