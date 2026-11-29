@extends('admin.layouts.app')
@section('title', $user->exists ? 'Editar usuário' : 'Novo usuário')
@section('content')
<div class="split">
<form class="card" method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}">
    @csrf @if ($user->exists) @method('PUT') @endif
    <div class="row"><div class="field"><label>Nome</label><input type="text" name="name" value="{{ old('name', $user->name) }}" required></div><div class="field"><label>E-mail (login)</label><input type="email" name="email" value="{{ old('email', $user->email) }}" required></div></div>
    <div class="row">
        <div class="field"><label>Perfil de acesso</label>
            <select name="role" @disabled($user->id === auth()->id())>@foreach ($roles + ($user->exists ? [$user->role->value => $user->role->label()] : []) as $k => $l)<option value="{{ $k }}" @selected(old('role', $user->role?->value) === $k)>{{ $l }}</option>@endforeach</select>
            @foreach (\App\Enums\Role::cases() as $r)<small data-show-when="role:{{ $r->value }}">{{ $r->description() }}</small>@endforeach
            @if ($user->id === auth()->id())<input type="hidden" name="role" value="{{ $user->role->value }}"><small>Você não pode mudar o próprio perfil.</small>@endif
        </div>
        <div class="field"><label>Cargo (aparece na assinatura)</label><input type="text" name="job_title" value="{{ old('job_title', $user->job_title) }}" placeholder="Repórter, Editor-chefe..."></div>
    </div>
    <div class="field"><label>Minibiografia</label><textarea name="bio" rows="3" maxlength="1000">{{ old('bio', $user->bio) }}</textarea></div>
    <div class="row"><div class="field"><label>{{ $user->exists ? 'Nova senha (em branco = não muda)' : 'Senha' }}</label><input type="password" name="password" autocomplete="new-password" @required(! $user->exists) minlength="8"></div><div class="field"><label>Repita a senha</label><input type="password" name="password_confirmation" autocomplete="new-password"></div></div>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Conta ativa (desativada não entra no painel)</label>
    <label class="check"><input type="checkbox" name="show_author_page" value="1" @checked(old('show_author_page', $user->show_author_page))> Página de autor pública (/autor/{{ $user->slug ?: 'nome' }})</label>
    <button class="btn" type="submit">Salvar</button>
</form>
@if ($user->exists && $user->id !== auth()->id())
<form class="card" method="post" action="{{ route('admin.users.destroy', $user) }}" data-confirm="Excluir {{ $user->name }}?">
    @csrf @method('DELETE')
    <h2>Excluir usuário</h2>
    <p class="help">Prefira desativar a conta. Ao excluir, as notícias vão para outra pessoa.</p>
    <div class="field" style="margin-top:10px"><label>Transferir notícias para</label><select name="transfer_to">@foreach (\App\Models\User::where('id', '!=', $user->id)->orderBy('name')->get() as $o)<option value="{{ $o->id }}" @selected($o->id === auth()->id())>{{ $o->name }}</option>@endforeach</select></div>
    <button class="btn btn-danger">Excluir</button>
</form>
@endif
</div>
@endsection
