@extends('auth._layout')
@section('title', 'Verificação em duas etapas')
@section('content')
<h1>Verificação em duas etapas</h1>
<p>Digite o código de 6 dígitos que aparece no aplicativo autenticador do seu celular. Se perdeu o celular, use um código de recuperação.</p>
@if ($errors->any())<div class="alert err">{{ $errors->first() }}</div>@endif
<form method="post" action="{{ route('login.2fa.attempt') }}">
    @csrf
    <div class="field"><label for="codigo">Código</label><input id="codigo" type="text" name="codigo" inputmode="numeric" autocomplete="one-time-code" maxlength="20" required autofocus></div>
    <button class="btn" type="submit">Confirmar</button>
</form>
<p style="text-align:center;margin:14px 0 0"><a href="{{ route('login') }}">Voltar</a></p>
@endsection
