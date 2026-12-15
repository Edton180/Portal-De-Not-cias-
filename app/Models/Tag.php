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
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Tag extends Model
{
    protected $fillable = ['name', 'slug'];

    public function posts(): BelongsToMany
    {
        return $this->belongsToMany(Post::class);
    }

    public function url(): string
    {
        return route('tag.show', $this->slug);
    }

    /**
     * Converte "eleições, Tucuruí, saúde" em ids, criando as tags que ainda não existem.
     *
     * @return list<int>
     */
    public static function idsFromString(?string $list): array
    {
        $ids = [];
        foreach (array_filter(array_map('trim', explode(',', (string) $list))) as $name) {
            $name = mb_substr($name, 0, 60);
            $slug = Str::slug($name);
            if ($slug === '') {
                continue;
            }
            $ids[] = self::firstOrCreate(['slug' => $slug], ['name' => $name])->id;
        }

        return array_values(array_unique($ids));
    }
}
