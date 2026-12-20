@extends('site.layouts.app')
@section('title', setting('tv.name') ?: 'TV ao vivo')
@section('description', 'Assista ao vivo: '.(setting('tv.name') ?: 'TV').'.')
@section('content')
<div class="wrap live-page">
    <h1 class="page-title">{{ setting('tv.name') ?: 'TV ao vivo' }}@if ($now)<small class="now-on">No ar: {{ $now }}</small>@endif</h1>
    @include('site.partials.tv-embed')
    @ad('footer_top')
    @if ($schedule !== [])
        <h2 class="section-title">Programação</h2>
        <table class="schedule"><tbody>
            @foreach ($schedule as $row)
                <tr class="{{ $now && $row['name'] === $now ? 'on-air' : '' }}"><th>{{ $row['label'] }}</th><td>{{ $row['time'] }}</td><td>{{ $row['name'] }}@if ($now && $row['name'] === $now) <span class="badge-air">no ar</span>@endif</td></tr>
            @endforeach
        </tbody></table>
    @endif
</div>
@endsection
