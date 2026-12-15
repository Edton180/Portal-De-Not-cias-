@extends('site.layouts.app')

@section('title', $metaTitle ?? $title)
@if (! empty($metaDescription ?? $description))@section('description', \Illuminate\Support\Str::limit(strip_tags((string) ($metaDescription ?? $description)), 160))@endif
@if (! empty($noindex))@section('noindex', '1')@endif
@php
    // sem matérias não há conteúdo para anúncio; editoria de conteúdo restrito fica sem anúncio
    if (($posts ?? null) === null || (method_exists($posts, 'isEmpty') && $posts->isEmpty()) || ! empty($category?->no_ads)) {
        app(\App\Services\AdService::class)->disableForPage();
    }
@endphp
@if ($posts->currentPage() > 1)@section('canonical', $posts->url($posts->currentPage()))@endif

@section('content')
<div class="list-hero" @if ($color) style="--sec: {{ $color }}" @endif>
    <div class="wrap">
        @if ($category?->parent)<a class="list-parent" href="{{ $category->parent->url() }}">{{ $category->parent->name }}</a>@endif
        <h1>{{ $title }}</h1>
        @if (! empty($author))
            <div class="author-head">
                @if ($author->avatarUrl())<img src="{{ $author->avatarUrl() }}" alt="" width="64" height="64">@else<span class="avatar big">{{ $author->initials() }}</span>@endif
                <div>@if ($author->job_title)<strong>{{ $author->job_title }}</strong>@endif @if ($description)<p>{{ $description }}</p>@endif</div>
            </div>
        @elseif ($description)<p>{{ $description }}</p>@endif
        @if ($category && $category->children->isNotEmpty())
            <nav class="list-subs">@foreach ($category->children as $ch)<a href="{{ $ch->url() }}">{{ $ch->name }}</a>@endforeach</nav>
        @endif
        @if (isset($searchTerm))
            <form class="search-big" action="{{ route('search') }}"><input type="search" name="q" value="{{ $searchTerm }}" placeholder="O que você procura?" aria-label="Buscar"><button class="btn">Buscar</button></form>
        @endif
    </div>
</div>
<div class="wrap with-side">
    <div>
        @ad('list_top', $context ?? [])
        @if ($posts->isEmpty())
            <p class="empty">{{ isset($searchTerm) && $searchTerm !== '' ? 'Nenhuma notícia encontrada. Tente outras palavras.' : 'Nenhuma notícia por aqui ainda.' }}</p>
        @else
            @if ($posts->currentPage() === 1 && empty($ranked) && empty($opinion) && $posts->count() > 3)
                <div class="list-top">@include('site.partials.card', ['p' => $posts->first(), 'v' => 'big', 'tag' => 'h2'])</div>
            @endif
            <div class="latest-list {{ ! empty($ranked) ? 'is-ranked' : '' }}">
                @foreach ($posts as $p)
                    @continue($loop->first && $posts->currentPage() === 1 && empty($ranked) && empty($opinion) && $posts->count() > 3)
                    @if (! empty($ranked))<span class="rank">{{ $loop->iteration }}</span>@endif
                    @include('site.partials.card', ['p' => $p, 'v' => ! empty($opinion) ? 'opinion' : 'list', 'showCat' => true, 'tag' => 'h2'])
                    @if ($loop->iteration === 6)@ad('list_inside', $context ?? [])@endif
                @endforeach
            </div>
            {{ $posts->links() }}
            @ad('list_bottom', $context ?? [])
        @endif
        @if (! empty($feedUrl))<p class="rss-link"><a href="{{ $feedUrl }}">@include('site.partials.icon', ['n' => 'rss', 'size' => 14]) RSS desta editoria</a></p>@endif
    </div>
    @include('site.partials.sidebar', ['mostRead' => $mostRead, 'context' => $context ?? []])
</div>
@endsection
