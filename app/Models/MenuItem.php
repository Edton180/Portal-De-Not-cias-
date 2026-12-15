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

class MenuItem extends Model
{
    public const LOCATIONS = ['header' => 'Menu principal (editorias)', 'top' => 'Barra do topo', 'footer' => 'Rodapé'];

    protected $fillable = ['location', 'parent_id', 'label', 'url', 'category_id', 'page_id', 'position', 'new_tab'];

    protected function casts(): array
    {
        return ['new_tab' => 'boolean'];
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function href(): string
    {
        return match (true) {
            $this->category !== null => $this->category->url(),
            $this->page !== null => $this->page->url(),
            default => (string) $this->url,
        };
    }
}
