@extends('auth._layout')
@section('title', 'Entrar')
@section('content')
<h1>Entrar no painel</h1>
<p>Acesso da redação, editores e equipe comercial.</p>
@if (session('status'))<div class="alert ok">{{ session('status') }}</div>@endif
@if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('login.attempt') }}">
    @csrf
    <div class="field"><label for="email">E-mail</label><input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"></div>
    <div class="field"><label for="password">Senha</label><input id="password" type="password" name="password" required autocomplete="current-password"></div>
    <label class="check"><input type="checkbox" name="remember" value="1"> Manter conectado neste aparelho</label>
    <button class="btn" type="submit">Entrar</button>
</form>
<p style="text-align:center;margin:14px 0 0"><a href="{{ route('password.request') }}">Esqueci a senha</a></p>
@endsection
