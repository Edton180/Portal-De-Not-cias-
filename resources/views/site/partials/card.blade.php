{{-- Cartão de notícia. $v (variante): lead, big, medium, small, list, text, overlay, opinion --}}
@php
    $v = $v ?? 'medium';
    // estilo escolhido na matéria (ou o padrão do site): foto em cima e texto embaixo em vez do título sobre a foto
    if ($v === 'overlay' && ($p->card_estilo ?: setting('ui.card_estilo', 'sobre')) === 'separado') { $v = 'big'; }
    $img = in_array($v, ['lead', 'big', 'overlay'], true) ? 'large' : ($v === 'medium' ? 'medium' : 'thumb');
    $cover = $p->coverUrl($img);
    $kicker = $p->kickerText();
    // só um título HTML válido: qualquer outro valor (inclusive objeto vindo de fora do cartão) vira h3
    $tag = (isset($tag) && is_string($tag) && in_array($tag, ['h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'div', 'span'], true)) ? $tag : 'h3';
    $catColor = $p->category?->color;
@endphp
<article class="card card-{{ $v }} {{ $cover ? 'has-img' : 'no-img' }}" @if ($catColor) style="--cat: {{ $catColor }}" @endif>
    @if ($cover && $v !== 'text' && $v !== 'opinion')
        <a class="card-img" href="{{ $p->url() }}" tabindex="-1" aria-hidden="true" style="--bg:url('{{ $p->coverUrl('thumb') }}')">
            <img src="{{ $cover }}" alt="" loading="{{ ($eager ?? false) ? 'eager' : 'lazy' }}" @if ($eager ?? false) fetchpriority="high" @endif>
            @if ($p->video_url || $p->type->value === 'video')<span class="card-play">@include('site.partials.icon', ['n' => 'play', 'size' => 44])</span>@endif
            @if ($p->type->value === 'live')<span class="badge-live">● Ao vivo</span>@endif
        </a>
    @endif
    <div class="card-body">
        @if ($v === 'opinion' && $p->author)
            <a class="opinion-author" href="{{ route('author.show', $p->author->slug) }}">
                @if ($p->author->avatarUrl())<img src="{{ $p->author->avatarUrl() }}" alt="" loading="lazy">@else<span class="avatar">{{ $p->author->initials() }}</span>@endif
                <span>{{ $p->author->name }}</span>
            </a>
        @endif
        @if ($kicker !== '' && $v !== 'opinion')<span class="kicker">{{ $kicker }}</span>@endif
        @if ($p->is_sponsored)<span class="sponsored">Conteúdo patrocinado{{ $p->sponsor_name ? ' · '.$p->sponsor_name : '' }}</span>@endif
        <{{ $tag }} class="card-title"><a href="{{ $p->url() }}">{{ $p->title }}</a></{{ $tag }}>
        @if (in_array($v, ['lead', 'big', 'medium', 'list'], true) && ($summary ?? true) && $p->summary(10) !== '')
            <p class="card-sub">{{ $p->subtitle ?: $p->summary(160) }}</p>
        @endif
        @if (($meta ?? true) && $v !== 'overlay')
            <span class="card-meta"><time datetime="{{ $p->published_at?->toIso8601String() }}">{{ date_br($p->published_at) }}</time>@if (($showCat ?? false) && $p->category) <span class="dot">·</span> {{ $p->category->name }}@endif</span>
        @endif
    </div>
</article>
