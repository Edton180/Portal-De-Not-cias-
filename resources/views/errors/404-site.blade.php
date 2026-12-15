@extends('site.layouts.app')
@section('title', 'Página não encontrada')
@section('noindex', '1')
@section('content')
<div class="wrap narrow"><div class="message-box">
    <h1>Página não encontrada</h1>
    <p>A notícia pode ter mudado de endereço ou sido retirada do ar. Tente a busca:</p>
    <form class="search-big" action="{{ route('search') }}"><input type="search" name="q" placeholder="O que você procura?" aria-label="Buscar"><button class="btn">Buscar</button></form>
    <a href="{{ route('home') }}">Ir para a página inicial</a>
</div></div>
@endsection
