@php
    $style = $section->option('style', 'grade');
    $color = $section->option('color');
    $link = route('tag.show', (string) $section->option('tag'));
@endphp
<section class="home-sec sec-block block-{{ $style }} sec-special" @if ($color) style="--sec: {{ $color }}" @endif>
    <div class="wrap">@include('site.home._block-body')</div>
</section>
