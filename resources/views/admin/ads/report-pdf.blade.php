<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8">
<style>
body{font-family:DejaVu Sans,sans-serif;font-size:11px;color:#222}
h1{font-size:18px;margin:0 0 4px}
.muted{color:#666}
table{width:100%;border-collapse:collapse;margin-top:14px}
th,td{border-bottom:1px solid #ddd;padding:6px;text-align:left}
th{background:#f3f3f3;font-size:10px;text-transform:uppercase}
.tot td{font-weight:bold;border-top:2px solid #333}
.foot{margin-top:24px;font-size:9px;color:#888}
</style></head>
<body>
<h1>Relatório de anúncios · {{ setting('site.name') }}</h1>
<p class="muted">Período: {{ $from->format('d/m/Y') }} a {{ $to->format('d/m/Y') }}@if ($advertiser) · Anunciante: {{ $advertiser->name }}@endif · Gerado em {{ now()->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
<table>
    <tr><th>Anúncio</th><th>Posição</th><th>Tipo</th><th>Impressões</th><th>Cliques</th><th>CTR</th></tr>
    @foreach ($rows as $r)
        <tr><td>{{ $r->name }}</td><td>{{ $r->position }}</td><td>{{ $r->type }}</td><td>{{ number_br((int) $r->impressions) }}</td><td>{{ number_br((int) $r->clicks) }}</td><td>{{ number_br($r->ctr, 2) }}%</td></tr>
    @endforeach
    @php($ti = $rows->sum('impressions'))
    @php($tc = $rows->sum('clicks'))
    <tr class="tot"><td colspan="3">Total</td><td>{{ number_br((int) $ti) }}</td><td>{{ number_br((int) $tc) }}</td><td>{{ number_br($ti ? $tc / $ti * 100 : 0, 2) }}%</td></tr>
</table>
<p class="foot">Impressões contam cada exibição do anúncio para leitores (robôs de busca não contam). Cliques contam quem clicou no banner.</p>
</body></html>
