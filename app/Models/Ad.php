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

class Ad extends Model
{
    protected $attributes = ['is_active' => true, 'weight' => 1, 'device' => 'all', 'new_tab' => true, 'only_home' => false, 'impressions' => 0, 'clicks' => 0];

    protected $fillable = [
        'advertiser_id', 'name', 'position', 'type', 'image_path', 'image_mobile_path', 'alt', 'link_url',
        'new_tab', 'html', 'adsense_slot', 'adsense_format', 'adsense_layout_key', 'gam_unit', 'gam_sizes', 'width', 'height',
        'device', 'category_ids', 'post_ids', 'only_home', 'starts_at', 'ends_at', 'weight', 'max_impressions',
        'max_clicks', 'is_active', 'impressions', 'clicks', 'video_path',
    ];

    protected function casts(): array
    {
        return [
            'new_tab' => 'boolean',
            'only_home' => 'boolean',
            'is_active' => 'boolean',
            'category_ids' => 'array',
            'post_ids' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function advertiser(): BelongsTo
    {
        return $this->belongsTo(Advertiser::class);
    }

    public function stats(): HasMany
    {
        return $this->hasMany(AdStat::class);
    }

    /** Ativos, dentro do período e abaixo dos limites de impressões e cliques. */
    public function scopeRunning(Builder $q): Builder
    {
        return $q->where('is_active', true)
            ->where(fn ($w) => $w->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn ($w) => $w->whereNull('ends_at')->orWhere('ends_at', '>=', now()))
            ->where(fn ($w) => $w->whereNull('max_impressions')->orWhereColumn('impressions', '<', 'max_impressions'))
            ->where(fn ($w) => $w->whereNull('max_clicks')->orWhereColumn('clicks', '<', 'max_clicks'));
    }

    public function positionLabel(): string
    {
        return config("ads.positions.{$this->position}.label", $this->position);
    }

    public function typeLabel(): string
    {
        return config("ads.types.{$this->type}", $this->type);
    }

    public function ctr(): float
    {
        return $this->impressions > 0 ? round($this->clicks / $this->impressions * 100, 2) : 0.0;
    }

    /** Situação para a lista do painel. */
    public function situation(): string
    {
        return match (true) {
            ! $this->is_active => 'Pausado',
            $this->starts_at && $this->starts_at->isFuture() => 'Agendado',
            $this->ends_at && $this->ends_at->isPast() => 'Encerrado',
            $this->max_impressions && $this->impressions >= $this->max_impressions => 'Limite de impressões',
            $this->max_clicks && $this->clicks >= $this->max_clicks => 'Limite de cliques',
            default => 'No ar',
        };
    }
}
