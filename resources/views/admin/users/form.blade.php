@extends('admin.layouts.app')
@section('title', $user->exists ? 'Editar usuário' : 'Novo usuário')
@section('content')
<div class="split">
<form class="card" method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" enctype="multipart/form-data">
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
    <div class="field"><label>Foto (aparece pequena ao lado do nome nas matérias)</label>
        <div style="display:flex;gap:12px;align-items:center">
            @if ($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" alt="" width="56" height="56" style="border-radius:50%;object-fit:cover">@else<span class="avatar" style="width:56px;height:56px">{{ $user->exists ? $user->initials() : '?' }}</span>@endif
            <div><input type="file" name="avatar" accept="image/*">
            @if ($user->avatar_path)<label class="check" style="margin-top:4px"><input type="checkbox" name="remove_avatar" value="1"> remover a foto</label>@endif
            <small>Foto quadrada do rosto funciona melhor. Qualquer formato de imagem.</small></div>
        </div>
    </div>
    <div class="field"><label>Minibiografia</label><textarea name="bio" rows="3" maxlength="1000">{{ old('bio', $user->bio) }}</textarea></div>
    <div class="row"><div class="field"><label>{{ $user->exists ? 'Nova senha (em branco = não muda)' : 'Senha' }}</label><input type="password" name="password" autocomplete="new-password" @required(! $user->exists) minlength="8"></div><div class="field"><label>Repita a senha</label><input type="password" name="password_confirmation" autocomplete="new-password"></div></div>
    <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $user->is_active))> Conta ativa (desativada não entra no painel)</label>
    <label class="check"><input type="checkbox" name="show_author_page" value="1" @checked(old('show_author_page', $user->show_author_page))> Página de autor pública (/autor/{{ $user->slug ?: 'nome' }})</label>
    @if (auth()->user()->isSuperAdmin() && $user->role !== \App\Enums\Role::SuperAdmin)
        @php($custom = is_array(old('access_mode') === 'custom' ? old('access', []) : $user->permissions))
        @php($marcados = old('access', is_array($user->permissions) ? $user->permissions : ($user->role ?? \App\Enums\Role::Reporter)->permissions()))
        <fieldset class="card" style="margin:14px 0;padding:12px">
            <legend><b>Acessos desta pessoa</b></legend>
            <label class="check"><input type="radio" name="access_mode" value="role" @checked(! $custom)> Seguir o perfil escolhido acima</label>
            <label class="check"><input type="radio" name="access_mode" value="custom" @checked($custom)> Escolher os acessos desta pessoa</label>
            <div class="grid-checks" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:4px 14px;margin-top:8px">
                @foreach (\App\Enums\Role::catalog() as $perm => $label)
                    @continue($perm === 'system.manage')
                    <label class="check" style="margin:0"><input type="checkbox" name="access[]" value="{{ $perm }}" @checked(in_array($perm, (array) $marcados, true))> {{ $label }}</label>
                @endforeach
            </div>
            <p class="help">As caixas só valem com "Escolher os acessos desta pessoa" marcado. O acesso "Sistema" é exclusivo do super admin.</p>
        </fieldset>
    @endif
    <button class="btn" type="submit">Salvar</button>
</form>
@if ($user->exists)
@php($sa = $user->situacaoAcesso())
<div class="card">
    <h2>Histórico de entradas</h2>
    <p><span class="pill pill-{{ $sa['cor'] }}">{{ $sa['rotulo'] }}</span> @if ($sa['detalhe'])<small>último movimento em {{ $sa['detalhe'] }}</small>@endif</p>
    <p class="help">Última entrada com senha: {{ $user->last_login_at ? $user->last_login_at->timezone(config('app.timezone'))->format('d/m/Y H\hi').' ('.tempo_atras($user->last_login_at).')' : 'nunca' }}. Entradas nos últimos 30 dias: <b>{{ $entradas30 }}</b>.</p>
    @if ($entradas->isNotEmpty())
        <div class="table-wrap"><table class="t">
            <thead><tr><th>Quando</th><th>Aparelho</th><th>IP</th></tr></thead>
            @foreach ($entradas as $e)
                <tr><td>{{ $e->created_at->timezone(config('app.timezone'))->format('d/m/Y H\hi') }} <small>({{ tempo_atras($e->created_at) }})</small></td><td>{{ \Illuminate\Support\Str::of($e->description)->after('(')->beforeLast(')') }}</td><td>{{ $e->ip }}</td></tr>
            @endforeach
        </table></div>
    @else
        <p class="empty">Nenhuma entrada registrada ainda.</p>
    @endif
</div>
@endif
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
