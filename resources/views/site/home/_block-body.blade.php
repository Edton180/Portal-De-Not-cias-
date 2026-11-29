@include('site.home._head', ['color' => $color ?? null, 'link' => $link ?? null, 'subs' => $subs ?? []])
@if ($style === 'destaque')
    <div class="blk-feature">
        @include('site.partials.card', ['p' => $items->first(), 'v' => 'big'])
        <div class="blk-list">@foreach ($items->slice(1) as $p)@include('site.partials.card', ['p' => $p, 'v' => 'list', 'summary' => false])@endforeach</div>
    </div>
@elseif ($style === 'lista')
    <div class="blk-lines">@foreach ($items as $p)@include('site.partials.card', ['p' => $p, 'v' => 'list'])@endforeach</div>
@elseif ($style === 'faixa')
    <div class="blk-band"><div class="grid grid-4">@foreach ($items as $p)@include('site.partials.card', ['p' => $p, 'v' => 'medium', 'summary' => false])@endforeach</div></div>
@elseif ($style === 'carrossel')
    @include('site.home._carousel', ['items' => $items, 'v' => 'medium'])
@else
    <div class="grid grid-4">@foreach ($items as $p)@include('site.partials.card', ['p' => $p, 'v' => 'medium', 'summary' => false])@endforeach</div>
@endif
