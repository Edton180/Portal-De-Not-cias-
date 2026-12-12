@php($title = $section->displayTitle())
@if ($title !== '' && ! $section->option('hide_title'))
    <header class="section-head" @if (! empty($color)) style="--sec: {{ $color }}" @endif>
        <h2>@if (! empty($link))<a href="{{ $link }}">{{ $title }}</a>@else{{ $title }}@endif</h2>
        @if (! empty($subs))
            <nav class="section-subs">@foreach ($subs as $sub)<a href="{{ $sub->url() }}">{{ $sub->name }}</a>@endforeach</nav>
        @endif
        @if (! empty($link))<a class="section-more" href="{{ $link }}">Ver mais ›</a>@endif
    </header>
@endif
