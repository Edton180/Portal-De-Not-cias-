@extends('admin.layouts.app')
@section('title', 'Meu perfil')
@section('subtitle', 'Nome, foto e minibiografia aparecem na assinatura das suas matérias.')
@section('content')
<form class="card" method="post" action="{{ route('admin.profile.update') }}" enctype="multipart/form-data" style="max-width:820px">
    @csrf @method('PUT')
    <div style="display:flex;gap:14px;align-items:center;margin-bottom:14px">
        @if ($user->avatarUrl())<img id="av" class="avatar" style="width:72px;height:72px" src="{{ $user->avatarUrl() }}" alt="">@else<span class="avatar" style="width:72px;height:72px;font-size:24px">{{ $user->initials() }}</span>@endif
        <div class="field" style="margin:0"><label>Foto</label><input type="file" name="avatar" accept="image/*"></div>
        <span class="pill pill-blue">{{ $user->role->label() }}</span>
    </div>
    <div class="row"><div class="field"><label>Nome</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required></div><div class="field"><label>E-mail</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required></div></div>
    <div class="field"><label>Cargo</label><input type="text" name="job_title" value="{{ old('job_title', $user->job_title) }}"></div>
    <div class="field"><label>Minibiografia</label><textarea name="bio" rows="3">{{ old('bio', $user->bio) }}</textarea></div>
    <div class="row-3">
        <div class="field"><label>Instagram</label><input type="url" name="social[instagram]" value="{{ old('social.instagram', $user->social['instagram'] ?? '') }}"></div>
        <div class="field"><label>X (Twitter)</label><input type="url" name="social[x]" value="{{ old('social.x', $user->social['x'] ?? '') }}"></div>
        <div class="field"><label>LinkedIn</label><input type="url" name="social[linkedin]" value="{{ old('social.linkedin', $user->social['linkedin'] ?? '') }}"></div>
    </div>
    <details class="more"><summary>Trocar senha</summary>
        <div class="row-3" style="margin-top:10px">
            <div class="field"><label>Senha atual</label><input type="password" name="current_password" autocomplete="current-password"></div>
            <div class="field"><label>Nova senha</label><input type="password" name="password" autocomplete="new-password"></div>
            <div class="field"><label>Repita</label><input type="password" name="password_confirmation" autocomplete="new-password"></div>
        </div>
    </details>
    <button class="btn">Salvar</button>
</form>
@include('admin.users._2fa')
@endsection
