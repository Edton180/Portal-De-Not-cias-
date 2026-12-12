@extends('site.layouts.app')
@section('title', setting('radio.name') ?: 'Rádio ao vivo')
@section('description', 'Ouça ao vivo: '.(setting('radio.name') ?: 'rádio').'.')
@section('content')
@php
    $dayNames = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];
    $today = (int) now()->dayOfWeek;
    $order = array_merge(range($today, 6), $today > 0 ? range(0, $today - 1) : []);
    $default = isset($week[$today]) ? $today : array_key_first($week);
@endphp
<div class="wrap narrow live-page radio-page">
    <h1 class="page-title">{{ setting('radio.name') ?: 'Rádio ao vivo' }}</h1>
    @include('site.partials.radio-player', ['variant' => 'block'])
    @if ($week !== [])
        <h2 class="section-title">Programação da semana</h2>
        <div class="grade" data-grade>
            <div class="grade-tabs" role="tablist">
                @foreach ($order as $d)@if (isset($week[$d]))<button type="button" role="tab" data-grade-tab="{{ $d }}" aria-selected="{{ $d === $default ? 'true' : 'false' }}">{{ $d === $today ? 'Hoje' : $dayNames[$d] }}</button>@endif @endforeach
            </div>
            @foreach ($order as $d)
                @if (isset($week[$d]))
                <ul class="grade-list" data-grade-day="{{ $d }}" @if ($d !== $default) hidden @endif>
                    @foreach ($week[$d] as $row)
                        @php($isNow = $d === $today && $onAir && $onAir['name'] === $row['name'] && $onAir['from'] === $row['from'])
                        <li class="{{ $isNow ? 'on-air' : '' }}">
                            <span class="grade-time">{{ \App\Support\LiveMedia::fmtMinute($row['from']) }} – {{ \App\Support\LiveMedia::fmtMinute($row['to']) }}</span>
                            <span class="grade-info"><strong>{{ $row['name'] }}</strong>@if ($row['host'])<em>com {{ $row['host'] }}</em>@endif @if ($row['desc'])<small>{{ $row['desc'] }}</small>@endif</span>
                            @if ($isNow)<span class="badge-air">no ar</span>@endif
                        </li>
                    @endforeach
                </ul>
                @endif
            @endforeach
        </div>
    @endif
</div>
@endsection
