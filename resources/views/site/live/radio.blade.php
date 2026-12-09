@extends('site.layouts.app')
@section('title', setting('radio.name') ?: 'Rádio ao vivo')
@section('description', 'Ouça ao vivo: '.(setting('radio.name') ?: 'rádio').'.')
@section('content')
<div class="wrap narrow live-page">
    <h1 class="page-title">{{ setting('radio.name') ?: 'Rádio ao vivo' }}</h1>
    @include('site.partials.radio-player', ['variant' => 'block'])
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
