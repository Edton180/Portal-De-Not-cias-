@php
    $cat = $section->category;
    $style = $section->option('style', $cat?->home_style ?: 'grade');
    $color = $cat?->color;
    $link = $cat?->url();
    $subs = $cat?->children ?? collect();
@endphp
<section class="home-sec sec-block block-{{ $style }}" @if ($color) style="--sec: {{ $color }}" @endif>
    <div class="wrap">
        @include('site.home._block-body')
    </div>
</section>
@if ($index % 2 === 1)<div class="wrap">@ad('home_between_sections', ['home' => true])</div>@endif
