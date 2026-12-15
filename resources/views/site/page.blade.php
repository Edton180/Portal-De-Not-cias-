@extends('site.layouts.app')
@section('title', $page->title)
@if ($page->seo_description)@section('description', $page->seo_description)@endif
@section('content')
<div class="wrap narrow">
    <article class="post page">
        <h1 class="post-title">{{ $page->title }}</h1>
        <div class="post-body richtext">{!! \App\Support\LiveMedia::shortcodes(\App\Support\HtmlSanitizer::clean($page->body)) !!}</div>
    </article>
</div>
@endsection
