@extends('auth._layout')
@section('title', 'Nova senha')
@section('content')
<h1>Criar nova senha</h1>
<p>Use pelo menos 8 caracteres.</p>
@if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('password.update') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="field"><label>E-mail</label><input type="email" name="email" value="{{ old('email', $email) }}" required></div>
    <div class="field"><label>Nova senha</label><input type="password" name="password" required minlength="8" autocomplete="new-password"></div>
    <div class="field"><label>Repita a nova senha</label><input type="password" name="password_confirmation" required autocomplete="new-password"></div>
    <button class="btn" type="submit">Salvar nova senha</button>
</form>
@endsection
