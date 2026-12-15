@extends('auth._layout')
@section('title', 'Esqueci a senha')
@section('content')
<h1>Esqueci a senha</h1>
<p>Informe o e-mail da sua conta. Enviaremos um link para criar uma nova senha.</p>
@if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('password.email') }}">
    @csrf
    <div class="field"><label for="email">E-mail</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus></div>
    <button class="btn" type="submit">Enviar link</button>
</form>
<p style="text-align:center;margin:14px 0 0"><a href="{{ route('login') }}">Voltar para o login</a></p>
@endsection
