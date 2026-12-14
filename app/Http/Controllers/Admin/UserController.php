<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\MediaService;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Usuários da redação e níveis de acesso.
 * Regras: só o super admin cria ou altera administradores e outros super admins; ninguém exclui,
 * desativa ou rebaixa a si mesmo; o último super admin não pode ser excluído nem rebaixado.
 */
class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users.index', ['users' => User::withCount('posts')->orderByRaw("CASE role WHEN 'superadmin' THEN 0 WHEN 'admin' THEN 1 WHEN 'editor' THEN 2 ELSE 3 END")->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.users.form', ['user' => new User(['role' => Role::Reporter, 'is_active' => true, 'show_author_page' => true]), 'roles' => $this->assignableRoles()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $user = User::create($data + ['slug' => $this->slug($data['name'])]);
        $this->saveAccess($request, $user);
        $this->saveAvatar($request, $user);
        ActivityLog::record('create', 'Criou o usuário '.$user->name.' ('.$user->role->label().')', $user);

        return redirect()->route('admin.users.index')->with('success', 'Usuário criado. Passe o e-mail e a senha para a pessoa entrar em /entrar.');
    }

    public function edit(User $user): View
    {
        $this->guard($user);

        return view('admin.users.form', [
            'user' => $user,
            'roles' => $this->assignableRoles(),
            'entradas' => \App\Models\ActivityLog::query()->where('user_id', $user->id)->where('action', 'login')->latest('id')->limit(10)->get(),
            'entradas30' => \App\Models\ActivityLog::query()->where('user_id', $user->id)->where('action', 'login')->where('created_at', '>=', now()->subDays(30))->count(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guard($user);
        $data = $this->validated($request, $user);
        if (empty($data['password'])) {
            unset($data['password']);
        }
        if ($user->id === auth()->id()) {
            $data['role'] = $user->role->value;
            $data['is_active'] = true;
        }
        if ($user->role === Role::SuperAdmin && ($data['role'] ?? null) !== Role::SuperAdmin->value && User::where('role', Role::SuperAdmin->value)->count() <= 1) {
            return back()->withErrors(['role' => 'Este é o único super admin. Promova outra pessoa a super admin antes de mudar este perfil.']);
        }
        $user->update($data);
        $this->saveAccess($request, $user);
        $this->saveAvatar($request, $user);
        ActivityLog::record('update', 'Alterou o usuário '.$user->name, $user);

        return redirect()->route('admin.users.index')->with('success', 'Usuário atualizado.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        $this->guard($user);
        abort_if($user->id === auth()->id(), 403, 'Você não pode excluir a própria conta.');
        if ($user->role === Role::SuperAdmin && User::where('role', Role::SuperAdmin->value)->count() <= 1) {
            return back()->withErrors(['user' => 'O único super admin não pode ser excluído.']);
        }
        $to = (int) $request->input('transfer_to', auth()->id());
        $user->posts()->update(['user_id' => User::whereKey($to)->exists() ? $to : auth()->id()]);
        $user->delete();
        ActivityLog::record('delete', 'Excluiu o usuário '.$user->name);

        return redirect()->route('admin.users.index')->with('success', 'Usuário excluído. As notícias dele foram transferidas.');
    }

    /** Super admin escolhe o que cada perfil pode fazer (tabela em Usuários e acessos). */
    public function roles(Request $request): RedirectResponse
    {
        if ($request->boolean('restore')) {
            Settings::set(['roles.permissions' => null]);
            ActivityLog::record('update', 'Voltou os acessos dos perfis ao padrão');

            return back()->with('success', 'Acessos dos perfis voltaram ao padrão.');
        }
        $input = (array) $request->input('roles', []);
        $out = [];
        foreach (Role::cases() as $role) {
            if ($role !== Role::SuperAdmin) {
                $out[$role->value] = Role::clean((array) ($input[$role->value] ?? []));
            }
        }
        Settings::set(['roles.permissions' => $out]);
        ActivityLog::record('update', 'Alterou os acessos dos perfis');

        return back()->with('success', 'Acessos dos perfis salvos. Valem a partir da próxima tela que cada pessoa abrir.');
    }

    /** Foto da pessoa (aparece pequena ao lado do nome nas matérias que ela assina). */
    private function saveAvatar(Request $request, User $user): void
    {
        if ($request->boolean('remove_avatar')) {
            $user->avatar_path = null;
        }
        if ($request->hasFile('avatar')) {
            $user->avatar_path = app(MediaService::class)->store($request->file('avatar'), $request->user(), $user->name, null, 'autores')->path;
        }
        if ($user->isDirty('avatar_path')) {
            $user->save();
        }
    }

    /** Acessos escolhidos para uma pessoa (só o super admin; quem não é super admin não mexe nisso). */
    private function saveAccess(Request $request, User $user): void
    {
        if (! $request->user()->isSuperAdmin() || ! $request->has('access_mode')) {
            return;
        }
        $user->permissions = $request->input('access_mode') === 'custom' ? Role::clean((array) $request->input('access', [])) : null;
        $user->save();
    }

    /** @return array<string, string> */
    private function assignableRoles(): array
    {
        $roles = Role::options();
        if (! auth()->user()->isSuperAdmin()) {
            unset($roles[Role::SuperAdmin->value], $roles[Role::Admin->value]);
        }

        return $roles;
    }

    private function guard(User $user): void
    {
        if (! auth()->user()->isSuperAdmin() && $user->isAdmin() && $user->id !== auth()->id()) {
            abort(403, 'Só o super admin pode alterar administradores.');
        }
    }

    private function slug(string $name, ?int $ignore = null): string
    {
        $base = Str::slug($name) ?: 'autor';
        $slug = $base;
        $i = 2;
        while (User::where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?User $user = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user?->id)],
            'role' => ['required', Rule::in(array_keys($this->assignableRoles() + ($user ? [$user->role->value => ''] : [])))],
            'job_title' => ['nullable', 'string', 'max:120'],
            'bio' => ['nullable', 'string', 'max:1000'],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'avatar' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
        ], [], ['name' => 'nome', 'role' => 'perfil', 'password' => 'senha', 'avatar' => 'foto']);
        unset($data['avatar']);

        return $data + [
            'is_active' => $request->boolean('is_active'),
            'show_author_page' => $request->boolean('show_author_page'),
        ];
    }
}
