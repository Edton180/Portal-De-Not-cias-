@extends('site.layouts.app')
@section('title', $title)
@section('noindex', '1')
@section('content')
<div class="wrap narrow"><div class="message-box"><h1>{{ $title }}</h1><p>{{ $text }}</p><a class="btn" href="{{ route('home') }}">Voltar para a página inicial</a></div></div>
@endsection
