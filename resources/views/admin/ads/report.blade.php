@extends('admin.layouts.app')
@section('title', 'Relatório de anúncios')
@section('subtitle', 'Impressões, cliques e CTR por anúncio no período. Exporte em planilha (CSV) ou PDF para enviar ao anunciante.')
@section('content')
<form class="filters" method="get">
    <label class="small">De <input type="date" name="de" value="{{ $from->format('Y-m-d') }}"></label>
    <label class="small">Até <input type="date" name="ate" value="{{ $to->format('Y-m-d') }}"></label>
    <select name="anunciante"><option value="">Todos os anunciantes</option>@foreach ($advertisers as $a)<option value="{{ $a->id }}" @selected(request('anunciante') == $a->id)>{{ $a->name }}</option>@endforeach</select>
    <select name="anuncio"><option value="">Todos os anúncios</option>@foreach ($ads as $a)<option value="{{ $a->id }}" @selected(request('anuncio') == $a->id)>{{ $a->name }}</option>@endforeach</select>
    <button class="btn btn-ghost">Filtrar</button>
    <a class="btn btn-ghost" href="{{ route('admin.ads.report.csv', request()->query()) }}">Baixar CSV</a>
    <a class="btn btn-ghost" href="{{ route('admin.ads.report.pdf', request()->query()) }}" target="_blank" rel="noopener">PDF</a>
</form>
@php($ti = $rows->sum('impressions'))
@php($tc = $rows->sum('clicks'))
<div class="cards">
    <div class="stat"><span>Impressões</span><strong>{{ number_br($ti) }}</strong></div>
    <div class="stat"><span>Cliques</span><strong>{{ number_br($tc) }}</strong></div>
    <div class="stat"><span>CTR</span><strong>{{ number_br($ti ? $tc / $ti * 100 : 0, 2) }}%</strong></div>
</div>
<div class="card">
    <h2>Impressões por dia</h2>
    @php($max = max(1, (int) $daily->max('i')))
    <div class="chart">
        @for ($d = $from->copy(); $d->lte($to); $d->addDay())
            @php($row = $daily[$d->toDateString()] ?? null)
            <div class="bar" style="height: {{ max(2, round(($row->i ?? 0) / $max * 100)) }}%"><span>{{ $d->format('d/m') }}: {{ number_br((int) ($row->i ?? 0)) }} imp. · {{ (int) ($row->c ?? 0) }} cliques</span></div>
        @endfor
    </div>
</div>
<div class="table-wrap"><table class="t">
    <thead><tr><th>Anúncio</th><th>Anunciante</th><th class="hide-sm">Posição</th><th>Impressões</th><th>Cliques</th><th>CTR</th></tr></thead>
    @forelse ($rows as $r)
        <tr><td class="title"><a href="{{ route('admin.ads.edit', $r->id) }}">{{ $r->name }}</a><small>{{ $r->type }}</small></td><td>{{ $r->advertiser ?? '—' }}</td><td class="hide-sm">{{ $r->position }}</td><td>{{ number_br((int) $r->impressions) }}</td><td>{{ number_br((int) $r->clicks) }}</td><td>{{ number_br($r->ctr, 2) }}%</td></tr>
    @empty
        <tr><td colspan="6" class="empty">Sem dados no período.</td></tr>
    @endforelse
</table></div>
@endsection
