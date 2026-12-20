<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Site de onde o portal traz matérias sozinho, de tempos em tempos (RSS/Atom, WordPress ou sitemap). */
class ImportSource extends Model
{
    public const TYPES = [
        'rss' => 'Feed RSS / Atom',
        'wordpress' => 'Site em WordPress (API)',
        'sitemap' => 'Mapa do site (sitemap / Google Notícias)',
    ];

    public const FREQUENCIES = [15 => 'a cada 15 minutos', 30 => 'a cada 30 minutos', 60 => 'de hora em hora', 180 => 'a cada 3 horas', 360 => 'a cada 6 horas', 720 => 'a cada 12 horas', 1440 => 'uma vez por dia'];

    protected $fillable = [
        'name', 'type', 'url', 'category_id', 'user_id', 'status', 'frequency', 'max_per_run', 'full_text',
        'download_images', 'credit_source', 'keep_date', 'credit_name', 'include_words', 'exclude_words',
        'remove_selectors', 'is_active', 'last_run_at', 'last_status', 'last_count', 'total_imported',
    ];

    protected $attributes = [
        'type' => 'rss', 'status' => 'draft', 'frequency' => 60, 'max_per_run' => 10, 'full_text' => true,
        'download_images' => true, 'credit_source' => true, 'keep_date' => false, 'is_active' => true,
        'last_count' => 0, 'total_imported' => 0,
    ];

    protected function casts(): array
    {
        return [
            'full_text' => 'boolean', 'download_images' => 'boolean', 'credit_source' => 'boolean', 'keep_date' => 'boolean',
            'is_active' => 'boolean', 'last_run_at' => 'datetime', 'frequency' => 'integer', 'max_per_run' => 'integer',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function isDue(): bool
    {
        return $this->is_active && ($this->last_run_at === null || $this->last_run_at->lte(now()->subMinutes(max(5, $this->frequency))->addSeconds(30)));
    }

    /** @return list<string> */
    public static function words(?string $list): array
    {
        return array_values(array_filter(array_map(fn ($w) => mb_strtolower(trim($w)), explode(',', (string) $list))));
    }
}
