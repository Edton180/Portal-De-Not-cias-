<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    /** Nome, endereço ou situação da editoria mudou: o feed RSS guardado em cache é refeito. */
    protected static function booted(): void
    {
        $bump = static fn () => \App\Services\RssFeed::bump();
        static::saved($bump);
        static::deleted($bump);
    }

    protected $attributes = ['is_active' => true, 'show_in_menu' => true, 'show_on_home' => true, 'home_style' => 'grade', 'position' => 0];

    protected $fillable = [
        'parent_id', 'name', 'slug', 'description', 'color', 'position', 'show_in_menu', 'show_on_home',
        'home_style', 'is_active', 'seo_title', 'seo_description', 'no_ads',
    ];

    protected function casts(): array
    {
        return [
            'show_in_menu' => 'boolean',
            'show_on_home' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /** Formatos do bloco da editoria na página inicial. */
    public const HOME_STYLES = [
        'grade' => 'Grade com 4 notícias',
        'destaque' => 'Uma grande + lista',
        'lista' => 'Lista com miniaturas',
        'faixa' => 'Faixa colorida com 4 notícias',
    ];

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    public function url(): string
    {
        return route('category.show', $this->slug);
    }

    public function colorOrDefault(): string
    {
        return $this->color ?: 'var(--c-primary)';
    }
}
