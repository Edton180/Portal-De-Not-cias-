@php
    $style = $section->option('style') ?: theme('layout');
    $lead = $items->first();
    $rest = $items->slice(1)->values();
@endphp
<section class="home-sec sec-headlines hl-{{ $style }}">
    <div class="wrap">
        @if ($section->title)@include('site.home._head')@endif
        @if ($style === 'revista')
            <div class="hl-mosaic">
                @include('site.partials.card', ['p' => $lead, 'v' => 'overlay', 'tag' => 'h2', 'eager' => true])
                @foreach ($rest->take(4) as $p)@include('site.partials.card', ['p' => $p, 'v' => 'overlay'])@endforeach
            </div>
        @elseif ($style === 'jornal')
            <div class="hl-paper">
                <div class="hl-col">@foreach ($rest->take(3) as $p)@include('site.partials.card', ['p' => $p, 'v' => 'small'])@endforeach</div>
                <div class="hl-center">@include('site.partials.card', ['p' => $lead, 'v' => 'lead', 'tag' => 'h2', 'eager' => true])</div>
                <div class="hl-col">@foreach ($rest->slice(3)->take(4) as $p)@include('site.partials.card', ['p' => $p, 'v' => 'text'])@endforeach</div>
            </div>
        @elseif ($style === 'compacto')
            <div class="hl-compact">
                @include('site.partials.card', ['p' => $lead, 'v' => 'big', 'tag' => 'h2', 'eager' => true])
                <div class="hl-list">@foreach ($rest->take(6) as $p)@include('site.partials.card', ['p' => $p, 'v' => 'list', 'summary' => false])@endforeach</div>
            </div>
        @else
            <div class="hl-classic">
                @include('site.partials.card', ['p' => $lead, 'v' => 'lead', 'tag' => 'h2', 'eager' => true])
                <div class="hl-side">
                    @foreach ($rest->take(2) as $p)@include('site.partials.card', ['p' => $p, 'v' => 'medium', 'summary' => false])@endforeach
                </div>
                <div class="hl-list">
                    @foreach ($rest->slice(2)->take(4) as $p)@include('site.partials.card', ['p' => $p, 'v' => 'text'])@endforeach
                </div>
            </div>
        @endif
    </div>
</section>
