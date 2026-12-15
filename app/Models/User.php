<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Models;

use App\Enums\Role;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    /** O nome do autor aparece no feed RSS: se mudou, o feed guardado em cache é refeito (login e outras alterações não mexem nele). */
    protected static function booted(): void
    {
        static::updated(static function (self $user): void {
            if ($user->wasChanged('name')) {
                \App\Services\RssFeed::bump();
            }
        });
    }

    protected $fillable = [
        'name', 'slug', 'email', 'password', 'role', 'job_title', 'bio', 'avatar_path', 'social',
        'is_active', 'show_author_page', 'last_login_at', 'last_seen_at',
    ];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    /** Valores padrão antes de gravar (iguais aos do banco). */
    protected $attributes = ['is_active' => true, 'show_author_page' => true, 'role' => 'reporter'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Role::class,
            'social' => 'array',
            'permissions' => 'array',
            'is_active' => 'boolean',
            'show_author_page' => 'boolean',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'two_factor_secret' => 'encrypted',
            'two_factor_recovery_codes' => 'encrypted:array',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    /** Verificação em duas etapas ligada e confirmada. */
    public function hasTwoFactor(): bool
    {
        return $this->two_factor_confirmed_at !== null && ! empty($this->two_factor_secret);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function hasPermission(string $permission): bool
    {
        if (! $this->is_active) {
            return false;
        }
        if ($this->role === Role::SuperAdmin) {
            return true;
        }

        return in_array($permission, $this->accessList(), true);
    }

    /**
     * Acessos desta pessoa: os escolhidos para ela pelo super admin, ou os do perfil.
     *
     * @return list<string>
     */
    public function accessList(): array
    {
        return is_array($this->permissions) ? Role::clean($this->permissions) : $this->role->permissions();
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [Role::SuperAdmin, Role::Admin], true);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function avatarUrl(): ?string
    {
        return $this->avatar_path ? media_url($this->avatar_path, 'thumb') : null;
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];
        $first = mb_substr($parts[0] ?? '?', 0, 1);
        $last = count($parts) > 1 ? mb_substr((string) end($parts), 0, 1) : '';

        return mb_strtoupper($first.$last);
    }

    /** Última vez que a pessoa fez qualquer coisa no painel (ou entrou), a mais recente das duas. */
    public function ultimoAcesso(): ?\Illuminate\Support\Carbon
    {
        $a = $this->last_seen_at;
        $b = $this->last_login_at;

        return $a && $b ? ($a->greaterThan($b) ? $a : $b) : ($a ?: $b);
    }

    /** @return array{rotulo: string, cor: string, detalhe: string} situação de acesso para mostrar no painel */
    public function situacaoAcesso(): array
    {
        $u = $this->ultimoAcesso();
        if ($u === null) {
            return ['rotulo' => 'Nunca acessou', 'cor' => 'gray', 'detalhe' => ''];
        }
        $min = (int) $u->diffInMinutes(now(), true);
        $dias = (int) floor($min / 1440);
        $cor = $min < 5 ? 'green' : ($dias >= 30 ? 'red' : ($dias >= 7 ? 'gray' : 'blue'));

        return [
            'rotulo' => $min < 5 ? 'Online agora' : tempo_atras($u),
            'cor' => $cor,
            'detalhe' => $u->copy()->timezone(config('app.timezone'))->format('d/m/Y H\hi'),
        ];
    }
}
