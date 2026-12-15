@extends('admin.layouts.app')
@section('title', 'Anúncios')
@section('subtitle', 'Banners próprios, Google AdSense, Google Ad Manager e código de qualquer rede (Taboola, Outbrain, MGID, Prebid, afiliados...). Vários anúncios na mesma posição entram em rodízio ou carrossel.')
@section('actions')
    <a class="btn btn-ghost" href="{{ route('admin.ads.positions') }}">Posições e carrossel</a>
    <a class="btn btn-ghost" href="{{ route('admin.ads.report') }}">Relatório</a>
    <a class="btn" href="{{ route('admin.ads.create') }}">+ Novo anúncio</a>
@endsection
@section('content')
@if (! setting('ads.enabled', true))<div class="alert warn">Os anúncios estão desligados no site inteiro. Ligue em Configurações › Anúncios.</div>@endif
<form class="filters" method="get">
    <select name="posicao"><option value="">Todas as posições</option>@foreach (config('ads.positions') as $k => $p)<option value="{{ $k }}" @selected(request('posicao') === $k)>{{ $p['label'] }}</option>@endforeach</select>
    <select name="anunciante"><option value="">Todos os anunciantes</option>@foreach ($advertisers as $a)<option value="{{ $a->id }}" @selected(request('anunciante') == $a->id)>{{ $a->name }}</option>@endforeach</select>
    <button class="btn btn-ghost">Filtrar</button>
</form>
<div class="table-wrap"><table class="t">
    <thead><tr><th></th><th>Anúncio</th><th>Posição</th><th class="hide-sm">Período</th><th>Situação</th><th class="hide-sm">Impressões</th><th class="hide-sm">Cliques</th><th class="hide-sm">CTR</th><th></th></tr></thead>
    @forelse ($ads as $ad)
        <tr>
            <td>@if ($ad->type === 'image' && $ad->image_path)<img class="thumb" src="{{ media_url($ad->image_path, 'original') }}" alt="">@else<span class="pill pill-purple">{{ ['adsense' => 'AdSense', 'admanager' => 'GAM', 'html' => 'Código'][$ad->type] ?? '' }}</span>@endif</td>
            <td class="title"><a href="{{ route('admin.ads.edit', $ad) }}">{{ $ad->name }}</a><small>{{ $ad->typeLabel() }}{{ $ad->advertiser ? ' · '.$ad->advertiser->name : '' }} · peso {{ $ad->weight }} · {{ config('ads.devices.'.$ad->device) }}</small></td>
            <td>{{ $ad->positionLabel() }}</td>
            <td class="hide-sm small">{{ $ad->starts_at?->format('d/m/Y') ?? 'sempre' }} → {{ $ad->ends_at?->format('d/m/Y') ?? 'sem fim' }}</td>
            <td>@php($sit = $ad->situation())<span class="pill pill-{{ $sit === 'No ar' ? 'green' : ($sit === 'Agendado' ? 'blue' : 'gray') }}">{{ $sit }}</span></td>
            <td class="hide-sm">{{ number_br($ad->impressions) }}</td>
            <td class="hide-sm">{{ number_br($ad->clicks) }}</td>
            <td class="hide-sm">{{ number_br($ad->ctr(), 2) }}%</td>
            <td class="actions">
                <form method="post" action="{{ route('admin.ads.toggle', $ad) }}">@csrf<button class="btn btn-xs btn-ghost">{{ $ad->is_active ? 'Pausar' : 'Ligar' }}</button></form>
                <form method="post" action="{{ route('admin.ads.duplicate', $ad) }}">@csrf<button class="btn btn-xs btn-ghost">Duplicar</button></form>
                <a class="btn btn-xs" href="{{ route('admin.ads.edit', $ad) }}">Editar</a>
            </td>
        </tr>
    @empty
        <tr><td colspan="9" class="empty">Nenhum anúncio cadastrado. Comece pelo botão "Novo anúncio".</td></tr>
    @endforelse
</table></div>
@endsection
