@extends('site.layouts.app')

@section('title', $post->metaTitle())
@section('description', $post->metaDescription())
@section('canonical', $post->url())
@section('og_type', 'article')
@section('og_image', $post->coverUrl('large') ?? '')
@section('body_class', 'is-post type-'.$post->type->value)
@if (! $post->isVisible())@section('noindex', '1')@endif

@section('meta')
    @if (empty($isPreview ?? false))
        <meta property="article:published_time" content="{{ $post->published_at?->toIso8601String() }}">
        @if ($post->displayModifiedAt())<meta property="article:modified_time" content="{{ $post->displayModifiedAt()->toIso8601String() }}">@endif
        @if ($post->author)<meta name="author" content="{{ $post->author->name }}">@endif
        @if ($post->category)<meta property="article:section" content="{{ $post->category->name }}">@endif
        @foreach ($post->tags as $postTag)<meta property="article:tag" content="{{ $postTag->name }}">@endforeach
    @endif
@endsection

@section('jsonld')
@if (empty($isPreview ?? false))
@php
    $ld = array_filter([
        '@context' => 'https://schema.org',
        '@type' => $post->type->schemaType(),
        'headline' => \Illuminate\Support\Str::limit($post->title, 110, ''),
        'description' => $post->metaDescription(),
        'image' => $post->coverUrl('large') ? [$post->coverUrl('large')] : null,
        'datePublished' => $post->published_at?->toIso8601String(),
        'dateModified' => ($post->displayModifiedAt() ?? $post->published_at)?->toIso8601String(),
        'mainEntityOfPage' => $post->url(),
        'articleSection' => $post->category?->name,
        'keywords' => $post->tags->pluck('name')->implode(', ') ?: null,
        'author' => $post->author ? ['@type' => 'Person', 'name' => $post->author->name, 'url' => $post->author->show_author_page ? route('author.show', $post->author->slug) : null] : null,
        'publisher' => array_filter(['@type' => 'NewsMediaOrganization', 'name' => setting('site.name'), 'logo' => setting('site.logo') ? ['@type' => 'ImageObject', 'url' => media_url(setting('site.logo'), 'original')] : null]),
        'coverageStartTime' => $post->type->value === 'live' ? $post->published_at?->toIso8601String() : null,
    ]);
    $crumbs = ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => array_values(array_filter([
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Início', 'item' => url('/')],
        $post->category ? ['@type' => 'ListItem', 'position' => 2, 'name' => $post->category->name, 'item' => $post->category->url()] : null,
    ]))];
@endphp
<script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/ld+json">{!! json_encode($crumbs, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@if ($post->youtubeId())
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'VideoObject',
    'name' => $post->title,
    'description' => $post->metaDescription(),
    'thumbnailUrl' => ['https://i.ytimg.com/vi/'.$post->youtubeId().'/hqdefault.jpg'],
    'uploadDate' => $post->published_at?->toIso8601String(),
    'embedUrl' => 'https://www.youtube.com/embed/'.$post->youtubeId(),
    'contentUrl' => 'https://www.youtube.com/watch?v='.$post->youtubeId(),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endif
@endif
@endsection

@section('content')
@php($adCtx = ['category_id' => $post->category_id, 'post_id' => $post->id])
<div class="wrap with-side post-wrap" @if ($post->category?->color) style="--cat: {{ $post->category->color }}" @endif>
    <article class="post" data-reading-progress>
        @if (! empty($isPreview ?? false))
            <div class="preview-bar">Prévia não salva: o que você está digitando ainda não foi publicado — nada aqui foi salvo, contado ou enviado ao Google.@if ($post->id) <a href="{{ route('admin.posts.edit', $post->id) }}">Voltar a editar</a>@endif</div>
        @elseif (! $post->isVisible())
            <div class="preview-bar">Pré-visualização: esta notícia está como <strong>{{ $post->statusLabel() }}</strong> e só você (logado no painel) consegue vê-la. <a href="{{ route('admin.posts.edit', $post) }}">Editar</a></div>
        @endif
        <nav class="crumbs" aria-label="Você está em">
            <a href="{{ route('home') }}">Início</a>
            @if ($post->category?->parent)<span>›</span><a href="{{ $post->category->parent->url() }}">{{ $post->category->parent->name }}</a>@endif
            @if ($post->category)<span>›</span><a href="{{ $post->category->url() }}">{{ $post->category->name }}</a>@endif
        </nav>

        <header class="post-head">
            @if ($post->type->value === 'live')<span class="badge-live big">● Ao vivo</span>@endif
            @php($nomesCaminho = collect([$post->category?->name, $post->category?->parent?->name])->filter()->map(fn ($n) => mb_strtolower(trim($n)))->all())
            @if ($post->kickerText() !== '' && ! in_array(mb_strtolower(trim($post->kickerText())), $nomesCaminho, true))<span class="kicker">{{ $post->kickerText() }}</span>@endif
            <h1 class="post-title">{{ $post->title }}</h1>
            @if ($post->subtitle)<p class="post-sub"@if ($post->subStyle() !== '') style="{{ $post->subStyle() }}"@endif>{{ $post->subtitle }}</p>@endif
            @if ($post->is_sponsored)<p class="sponsored-box">Conteúdo patrocinado{{ $post->sponsor_name ? ' por '.$post->sponsor_name : '' }}. Produzido com apoio comercial e identificado conforme as boas práticas de publicidade.</p>@endif

        </header>

        @unless ($post->semAnuncios())@ad('article_top', $adCtx)@endunless

        @if ($post->video_url && $post->video_link_out && in_array(\App\Support\Embed::provider($post->video_url), \App\Support\Embed::LINKABLE, true))
            <figure class="post-cover embed">{!! \App\Support\Embed::card($post->video_url, $post->cover_path, 'auto', $post->coverUrl('large'), $post->title) !!}
                @if ($post->cover_caption || $post->cover_credit)<figcaption>{{ $post->cover_caption }}@if ($post->cover_credit) <span class="credit">— {{ $post->cover_credit }}</span>@endif</figcaption>@endif
            </figure>
        @elseif ($post->video_url && \App\Support\Embed::supports($post->video_url))
            <figure class="post-cover embed">{!! \App\Support\Embed::render($post->video_url) !!}</figure>
        @elseif ($post->coverUrl())
            @php($posCredito = \App\Support\CreditTag::resolve($post->cover_credit_position))
            @php($sobre = $posCredito !== 'below' && $post->cover_credit)
            <figure class="post-cover">
            @php($marca = setting('site.marca_foto') && setting('site.marca_foto_posicao', 'none') !== 'none')
                <div class="photo-frame" style="--bg:url('{{ $post->coverUrl('thumb') }}')"><img src="{{ $post->coverUrl('large') }}" alt="{{ $post->cover_caption ?: $post->title }}" fetchpriority="high">
                    @if ($marca)
                        <img class="marca-foto marca-{{ setting('site.marca_foto_posicao') }}" src="{{ media_url(setting('site.marca_foto'), 'original') }}" alt="" style="width:{{ (int) setting('site.marca_foto_tamanho', 22) }}%">
                    @endif
                    @if ($sobre)
                        @php($estiloCredito = trim(($post->cover_credit_bg ? '--etiq-bg:'.$post->cover_credit_bg.';' : '').($post->cover_credit_opacity !== null ? '--etiq-op:'.(int) $post->cover_credit_opacity.'%;' : '').($post->cover_credit_text_opacity !== null ? '--etiq-top:'.(int) $post->cover_credit_text_opacity.'%;' : '').($post->cover_credit_color ? '--etiq-txt:'.$post->cover_credit_color.';' : '')))
                        <span class="etq etq-{{ $posCredito }}"{!! $estiloCredito !== '' ? ' style="'.e($estiloCredito).'"' : '' !!}>{{ $post->cover_credit }}</span>
                    @endif
                </div>
                @if ($post->cover_caption || ($post->cover_credit && ! $sobre))
                    <figcaption>{{ $post->cover_caption }}@if ($post->cover_credit && ! $sobre) <span class="credit">— {{ $post->cover_credit }}</span>@endif</figcaption>
                @endif
            </figure>
        @endif

        @unless ($post->semAnuncios())
            @ad('article_carousel', $adCtx)
            @ad('article_before', $adCtx)
        @endunless

        @php($fimTexto = trim((string) setting('site.fim_texto')))
        @php($fimAtivo = setting('site.fim_ativo') && $fimTexto !== '')
        @php($fimFundo = preg_match('/^#[0-9a-fA-F]{6}$/', (string) setting('site.fim_fundo')) ? setting('site.fim_fundo') : '#0b57d0')
        @php($fimCor = preg_match('/^#[0-9a-fA-F]{6}$/', (string) setting('site.fim_cor')) ? setting('site.fim_cor') : '#ffffff')
        @php($fimEstilo = 'background:'.$fimFundo.';color:'.$fimCor.';font-weight:'.(setting('site.fim_negrito', true) ? 800 : 400))
        @php($fim = $fimAtivo ? \App\Support\TextoFinal::aplicar((string) $body, $fimTexto, $fimEstilo) : ['html' => (string) $body, 'tem' => true])
        <div class="post-body richtext"@if ($post->bodyStyle() !== '') style="{{ $post->bodyStyle() }}"@endif>{!! $fim['html'] !!}</div>
        @if ($fimAtivo && ! $fim['tem'])<p class="post-fim" style="{{ $fimEstilo }}">{{ $fimTexto }}</p>@endif

        @if (empty($isPreview ?? false) && $post->type->value === 'live')
            <section class="live" data-live data-endpoint="{{ route('post.live', [$post->category?->slug ?? 'noticias', $post->slug]) }}" data-last="{{ (int) $liveUpdates->max('id') }}">
                <header class="live-head"><h2>Atualizações</h2><span class="live-note">A página se atualiza sozinha a cada 30 segundos.</span></header>
                <div class="live-list" data-live-list>
                    @forelse ($liveUpdates as $u)@include('site.partials.live-update', ['u' => $u])@empty<p class="muted" data-live-empty>As atualizações aparecem aqui assim que forem publicadas.</p>@endforelse
                </div>
            </section>
        @endif

        @if ($post->source_name)
            <p class="post-source">Fonte: @if ($post->source_url)<a href="{{ $post->source_url }}" target="_blank" rel="noopener nofollow">{{ $post->source_name }}</a>@else{{ $post->source_name }}@endif</p>
        @endif

        @if ($post->tags->isNotEmpty())
            <div class="post-tags"><span>Assuntos:</span>@foreach ($post->tags as $postTag)<a href="{{ $postTag->url() }}">{{ $postTag->name }}</a>@endforeach</div>
        @endif

        <div class="post-end">
            <div class="byline">
                @if ($post->author)
                    <a class="byline-author" href="{{ $post->author->show_author_page ? route('author.show', $post->author->slug) : '#' }}">
                        @if ($post->author->avatarUrl())<img src="{{ $post->author->avatarUrl() }}" alt="" width="40" height="40">@else<span class="avatar">{{ $post->author->initials() }}</span>@endif
                        <span><strong>Por {{ $post->author->name }}</strong>@if ($post->location)<em>{{ $post->location }}</em>@endif</span>
                    </a>
                @elseif ($post->location)<span>{{ $post->location }}</span>@endif
                <div class="byline-dates">
                    <time datetime="{{ $post->published_at?->toIso8601String() }}">{{ $post->published_at?->timezone(config('app.timezone'))->format('d/m/Y H\hi') }}</time>
                    @if ($post->displayModifiedAt())
                        <span>· Atualizado em <time datetime="{{ $post->displayModifiedAt()->toIso8601String() }}">{{ $post->displayModifiedAt()->timezone(config('app.timezone'))->format('d/m/Y H\hi') }}</time></span>
                    @endif
                    <span>· @include('site.partials.icon', ['n' => 'clock', 'size' => 14]) {{ $post->reading_time }} min de leitura</span>
                </div>
            </div>
            @if (empty($isPreview ?? false) && setting('post.share_buttons', true))@include('site.partials.share')@endif
        </div>

        @php($redesHtml = setting('ui.redes_materia', true) ? trim(view('site.partials.social', ['size' => 26])->render()) : '')
        @if ($redesHtml !== '' && empty($isPreview ?? false))
            <aside class="post-redes" aria-label="{{ setting('social.titulo') ?: 'Nossas redes sociais' }}">
                <strong class="post-redes-titulo">{{ setting('social.titulo') ?: 'Nossas redes sociais' }}</strong>
                <div class="post-redes-icones">{!! $redesHtml !!}</div>
            </aside>
        @endif

        @unless ($post->semAnuncios())@ad('article_after', $adCtx)@endunless

        @if ($post->author && $post->author->bio)
            <aside class="author-box">
                @if ($post->author->avatarUrl())<img src="{{ $post->author->avatarUrl() }}" alt="" width="72" height="72">@else<span class="avatar big">{{ $post->author->initials() }}</span>@endif
                <div>
                    <strong>{{ $post->author->name }}</strong>@if ($post->author->job_title)<span>{{ $post->author->job_title }}</span>@endif
                    <p>{{ $post->author->bio }}</p>
                    @if ($post->author->show_author_page)<a href="{{ route('author.show', $post->author->slug) }}">Ver todas as matérias</a>@endif
                </div>
            </aside>
        @endif

        @unless ($post->semAnuncios())@ad('article_related', $adCtx)@endunless

        @if ($related->isNotEmpty())
            <section class="related">
                <h2 class="box-title">Veja também</h2>
                <div class="grid grid-{{ min(4, max(2, $related->count())) }}">@foreach ($related as $r)@include('site.partials.card', ['p' => $r, 'v' => 'medium', 'summary' => false])@endforeach</div>
            </section>
        @endif

        @if (empty($isPreview ?? false) && $post->allow_comments && setting('comments.mode') === 'native')
            @include('site.partials.comments')
        @endif
    </article>

    @include('site.partials.sidebar', ['mostRead' => $mostRead, 'context' => $adCtx])
</div>
@endsection

