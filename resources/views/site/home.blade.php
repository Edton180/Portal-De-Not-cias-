@extends('site.layouts.app')

@section('canonical', route('home'))

@section('jsonld')
<script type="application/ld+json">{!! json_encode([
    '@context' => 'https://schema.org',
    '@type' => 'WebSite',
    'name' => setting('site.name'),
    'url' => url('/'),
    'potentialAction' => ['@type' => 'SearchAction', 'target' => route('search').'?q={search_term_string}', 'query-input' => 'required name=search_term_string'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endsection

@section('content')
    <h1 class="sr-only">{{ setting('site.name') }} - {{ setting('site.tagline') }}</h1>
    @forelse ($blocks as $block)
        @include('site.home.'.$block->section->type, ['section' => $block->section, 'items' => $block->items, 'index' => $loop->index])
    @empty
        <div class="wrap empty-home">
            <h2>Bem-vindo ao {{ setting('site.name') }}</h2>
            <p>Ainda não há notícias publicadas. Entre no painel para escrever a primeira e organizar a página inicial.</p>
        </div>
    @endforelse
@endsection
