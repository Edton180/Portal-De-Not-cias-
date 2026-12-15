<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Models;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Support\Embed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class Post extends Model
{
    use SoftDeletes;

    /** Matéria criada, editada, apagada ou restaurada: o feed RSS guardado em cache é refeito. */
    protected static function booted(): void
    {
        $bump = static fn () => \App\Services\RssFeed::bump();
        static::saved($bump);
        static::deleted($bump);
        static::restored($bump);
    }

    protected $attributes = ['type' => 'news', 'status' => 'draft', 'allow_comments' => true, 'hide_ads' => false, 'is_headline' => false, 'is_featured' => false, 'is_breaking' => false, 'is_sponsored' => false, 'views' => 0, 'reading_time' => 1, 'show_updated' => true];

    protected $fillable = [
        'type', 'status', 'user_id', 'editor_id', 'category_id', 'kicker', 'title', 'subtitle', 'slug',
        'excerpt', 'body', 'cover_path', 'cover_caption', 'cover_credit', 'cover_credit_position', 'cover_credit_bg', 'cover_credit_color', 'cover_credit_opacity', 'cover_credit_text_opacity', 'card_estilo', 'sub_font_family', 'sub_font_size', 'font_family', 'font_size', 'video_url', 'location',
        'source_name', 'source_url', 'is_headline', 'is_featured', 'is_breaking', 'is_sponsored',
        'sponsor_name', 'allow_comments', 'hide_ads', 'seo_title', 'seo_description', 'reading_time',
        'published_at', 'breaking_until', 'modified_at', 'show_updated', 'import_source_id', 'video_link_out',
    ];

    /** Sem anúncios: a matéria foi marcada ou a editoria dela é de conteúdo restrito. */
    public function semAnuncios(): bool
    {
        return $this->hide_ads || (bool) $this->category?->no_ads;
    }

    protected function casts(): array
    {
        return [
            'type' => PostType::class,
            'status' => PostStatus::class,
            'is_headline' => 'boolean',
            'is_featured' => 'boolean',
            'is_breaking' => 'boolean',
            'is_sponsored' => 'boolean',
            'allow_comments' => 'boolean',
            'hide_ads' => 'boolean',
            'published_at' => 'datetime',
            'breaking_until' => 'datetime',
            'modified_at' => 'datetime',
            'show_updated' => 'boolean',
            'video_link_out' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function revisions(): HasMany
    {
        return $this->hasMany(PostRevision::class)->latest('id');
    }

    public function liveUpdates(): HasMany
    {
        return $this->hasMany(LiveUpdate::class)->orderByDesc('is_pinned')->latest('id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** Publicadas e com data de publicação já alcançada (as agendadas ficam de fora até a hora). */
    public function scopePublished(Builder $q): Builder
    {
        return $q->where('status', PostStatus::Published->value)
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }

    public function scopeLatestPublished(Builder $q): Builder
    {
        return $q->published()->orderByDesc('published_at')->orderByDesc('id');
    }

    public function isScheduled(): bool
    {
        return $this->status === PostStatus::Published && $this->published_at && $this->published_at->isFuture();
    }

    public function isVisible(): bool
    {
        return $this->status === PostStatus::Published && $this->published_at && ! $this->published_at->isFuture();
    }

    public function statusLabel(): string
    {
        return $this->isScheduled() ? 'Agendada' : $this->status->label();
    }

    public function url(): string
    {
        return route('post.show', [$this->category?->slug ?? 'noticias', $this->slug]);
    }

    /** Fonte e tamanho da linha fina (subtítulo): o da matéria, senão o padrão do site. */
    public function subStyle(): string
    {
        $fonts = config('themes.fonts');
        $key = $this->sub_font_family ?: (string) setting('typo.sub_font', '');
        $size = (int) ($this->sub_font_size ?: setting('typo.sub_size', 0));
        $css = '';
        if ($key !== '' && isset($fonts[$key])) {
            $css .= 'font-family:'.$fonts[$key]['stack'].';';
        }
        if ($size >= 14 && $size <= 36) {
            $css .= 'font-size:'.$size.'px;';
        }

        return $css;
    }

    /** Fonte e tamanho do texto: o que foi escolhido na matéria, senão o padrão do site (Configurações › Conteúdo). */
    public function bodyStyle(): string
    {
        $fonts = config('themes.fonts');
        $key = $this->font_family ?: (string) setting('typo.post_font', '');
        $size = (int) ($this->font_size ?: setting('typo.post_size', 0));
        $css = '';
        if ($key !== '' && isset($fonts[$key])) {
            $css .= 'font-family:'.$fonts[$key]['stack'].';';
        }
        if ($size >= 14 && $size <= 28) {
            $css .= 'font-size:'.$size.'px;';
        }

        return $css;
    }

    public function coverUrl(string $size = 'large'): ?string
    {
        if ($this->cover_path) {
            return media_url($this->cover_path, $size);
        }
        // sem capa, usa a miniatura do vídeo do YouTube
        $yt = $this->youtubeId();

        return $yt ? 'https://i.ytimg.com/vi/'.$yt.'/'.($size === 'thumb' ? 'mqdefault' : 'hqdefault').'.jpg' : null;
    }

    public function summary(int $limit = 180): string
    {
        $text = $this->excerpt ?: $this->subtitle ?: preg_replace('/\[(?:radio|tv)\]/i', '', strip_tags((string) $this->body));

        return Str::limit(trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8')), $limit);
    }

    public function metaTitle(): string
    {
        return $this->seo_title ?: $this->title;
    }

    public function metaDescription(): string
    {
        return $this->seo_description ?: $this->summary(160);
    }

    /** Chapéu: o texto curto acima do título. Sem chapéu próprio, usa o nome da editoria. */
    public function kickerText(): string
    {
        return $this->kicker ?: ($this->type->badge() ?? ($this->category?->name ?? ''));
    }

    /**
     * Data de atualização que o leitor vê ("Atualizado em") e que vai para o Google (dateModified).
     * Null quando a redação escolheu não mostrar a edição ou quando não houve edição depois da publicação.
     */
    public function displayModifiedAt(): ?Carbon
    {
        if (! $this->show_updated || ! $this->published_at) {
            return null;
        }
        $m = $this->modified_at;

        return $m && $m->gt($this->published_at->copy()->addMinutes(5)) ? $m : null;
    }

    /** Embed do YouTube com miniatura, para os dados estruturados VideoObject. */
    public function youtubeId(): ?string
    {
        return $this->video_url ? Embed::youtubeId($this->video_url) : null;
    }

    public function isBreakingNow(): bool
    {
        return $this->is_breaking && ($this->breaking_until === null || $this->breaking_until->isFuture());
    }

    public static function readingTime(?string $html): int
    {
        $words = str_word_count(strip_tags((string) $html));

        return max(1, (int) ceil($words / 200));
    }

    public static function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = Str::slug(Str::limit($title, 90, '')) ?: 'noticia';
        $slug = $base;
        $i = 2;
        while (self::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
