@extends('admin.layouts.app')
@section('title', 'Usuários e acessos')
@section('subtitle', 'Níveis de acesso: Super admin (dono do sistema), Dono/Administrador, Editor, Repórter, Colunista, Moderador e Comercial.')
@section('actions')<a class="btn" href="{{ route('admin.users.create') }}">+ Novo usuário</a>@endsection
@section('content')
<div class="table-wrap"><table class="t">
    <thead><tr><th>Pessoa</th><th>Perfil</th><th class="hide-sm">Notícias</th><th class="hide-sm">Último acesso</th><th>Situação</th><th></th></tr></thead>
    @foreach ($users as $u)
        <tr>
            <td class="title" style="display:flex;gap:10px;align-items:center">@if ($u->avatarUrl())<img class="avatar" src="{{ $u->avatarUrl() }}" alt="">@else<span class="avatar">{{ $u->initials() }}</span>@endif<span><a href="{{ route('admin.users.edit', $u) }}">{{ $u->name }}</a><small>{{ $u->email }}</small></span></td>
            <td><span class="pill pill-{{ in_array($u->role->value, ['superadmin', 'admin'], true) ? 'red' : ($u->role->value === 'editor' ? 'blue' : 'gray') }}">{{ $u->role->label() }}</span></td>
            <td class="hide-sm">{{ $u->posts_count }}</td>
            <td class="hide-sm">@php($sa = $u->situacaoAcesso())<span class="pill pill-{{ $sa['cor'] }}">{{ $sa['rotulo'] }}</span>@if ($sa['detalhe'])<br><small>{{ $sa['detalhe'] }}</small>@endif @if ($u->is_active && $u->ultimoAcesso() && $u->ultimoAcesso()->diffInDays(now(), true) >= 30)<br><small>Sem acessar há 30 dias ou mais</small>@endif</td>
            <td><span class="pill pill-{{ $u->is_active ? 'green' : 'gray' }}">{{ $u->is_active ? 'Ativo' : 'Desativado' }}</span></td>
            <td class="actions">@if (! $u->isAdmin() || auth()->user()->isSuperAdmin() || $u->id === auth()->id())<a class="btn btn-xs" href="{{ route('admin.users.edit', $u) }}">Editar</a>@endif</td>
        </tr>
    @endforeach
</table></div>
<div class="card" style="margin-top:18px">
    <h2>O que cada perfil pode fazer</h2>
    @php($editavel = auth()->user()->isSuperAdmin())
    @if ($editavel)<p class="help">Marque o que cada perfil pode fazer e clique em <b>Salvar acessos</b>. Para uma pessoa específica, use "Acessos desta pessoa" no cadastro dela.</p>@endif
    <form method="post" action="{{ route('admin.users.roles') }}">
        @csrf @method('PUT')
        <div class="table-wrap" style="margin-top:10px"><table class="t">
            <thead><tr><th>Permissão</th>@foreach (\App\Enums\Role::cases() as $r)<th>{{ \Illuminate\Support\Str::before($r->label(), ' (') }}</th>@endforeach</tr></thead>
            @foreach (\App\Enums\Role::catalog() as $perm => $label)
                <tr><td>{{ $label }}</td>@foreach (\App\Enums\Role::cases() as $r)
                    <td>@if ($editavel && $r !== \App\Enums\Role::SuperAdmin && $perm !== 'system.manage')<input type="checkbox" name="roles[{{ $r->value }}][]" value="{{ $perm }}" aria-label="{{ $label }}: {{ $r->label() }}" @checked($r->can($perm))>@else{!! $r->can($perm) ? '<span style="color:var(--ok)">✔</span>' : '<span class="muted">—</span>' !!}@endif</td>
                @endforeach</tr>
            @endforeach
        </table></div>
        @if ($editavel)
            <div style="display:flex;gap:10px;margin-top:12px"><button class="btn" type="submit">Salvar acessos</button>
            <button class="btn btn-ghost" type="submit" name="restore" value="1" data-confirm-click="Voltar todos os perfis aos acessos de fábrica?">Restaurar padrão</button></div>
        @endif
    </form>
</div>
@endsection
