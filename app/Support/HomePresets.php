<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use App\Models\Category;
use App\Models\HomeSection;
use Illuminate\Support\Facades\DB;

/**
 * Modelos prontos de organização da página inicial (Painel › Página inicial › Aplicar modelo).
 * Cada modelo é uma lista de seções; os blocos de editoria usam as editorias existentes, na ordem
 * do menu. Depois de aplicado, tudo pode ser mudado à vontade.
 */
final class HomePresets
{
    /** @return array<string, array{label: string, description: string}> */
    public static function list(): array
    {
        return [
            'completo' => ['label' => 'Grande portal', 'description' => 'Manchetes, últimas com coluna lateral, editorias em formatos variados, vídeos, colunistas, mais lidas e newsletter.'],
            'regional' => ['label' => 'Portal regional', 'description' => 'Foco na cidade e na região: manchetes, últimas, bloco da região, polícia, vídeos e "Envie sua notícia" em destaque.'],
            'revista' => ['label' => 'Revista', 'description' => 'Mosaico de destaques, grade grande e blocos em carrossel. Mais imagem, menos lista.'],
            'enxuto' => ['label' => 'Enxuto', 'description' => 'Manchetes, últimas notícias e mais lidas. Ideal para começar ou para blogs de notícia.'],
        ];
    }

    public static function apply(string $preset): void
    {
        $cats = Category::active()->whereNull('parent_id')->orderBy('position')->get()->values();
        $cat = fn (int $i) => $cats[$i] ?? null;
        $find = fn (string $slug, int $fallback) => $cats->firstWhere('slug', $slug) ?? $cat($fallback);
        $styles = ['grade', 'destaque', 'faixa', 'lista', 'carrossel'];

        $sections = match ($preset) {
            'regional' => array_values(array_filter([
                ['headlines', null, null, ['count' => 7]],
                ['ad', null, null, ['position' => 'home_after_headline']],
                ['latest', 'Últimas notícias', null, ['count' => 10]],
                ($c = $find('regiao', 0)) ? ['category', null, $c->id, ['style' => 'destaque', 'count' => 6]] : null,
                ['ad', null, null, ['position' => 'home_carousel']],
                ($c = $find('policia', 1)) ? ['category', null, $c->id, ['style' => 'grade', 'count' => 4]] : null,
                ['tips', null, null, []],
                ['videos', 'Vídeos', null, ['count' => 8]],
                ($c = $find('esportes', 2)) ? ['category', null, $c->id, ['style' => 'faixa', 'count' => 4]] : null,
                ['most_read', 'Mais lidas', null, ['count' => 6]],
                ($c = $find('politica', 3)) ? ['category', null, $c->id, ['style' => 'lista', 'count' => 6]] : null,
                ['newsletter', null, null, []],
            ])),
            'revista' => array_values(array_filter([
                ['headlines', null, null, ['count' => 5, 'style' => 'revista']],
                ['featured', 'Destaques', null, ['count' => 6, 'columns' => 3]],
                ['ad', null, null, ['position' => 'home_carousel']],
                ...$cats->take(6)->values()->map(fn ($c, $i) => ['category', null, $c->id, ['style' => $i % 2 ? 'carrossel' : 'grade', 'count' => 8]])->all(),
                ['videos', 'Vídeos', null, ['count' => 8]],
                ['opinion', 'Colunistas', null, ['count' => 4]],
                ['newsletter', null, null, []],
            ])),
            'enxuto' => [
                ['headlines', null, null, ['count' => 5]],
                ['latest', 'Últimas notícias', null, ['count' => 15]],
                ['most_read', 'Mais lidas', null, ['count' => 6]],
            ],
            default => array_values(array_filter([
                ['headlines', null, null, ['count' => 7]],
                ['ad', null, null, ['position' => 'home_after_headline']],
                ['live', 'Ao vivo agora', null, ['count' => 3]],
                ['latest', 'Últimas notícias', null, ['count' => 10]],
                ['ad', null, null, ['position' => 'home_carousel']],
                ...$cats->take(3)->values()->map(fn ($c, $i) => ['category', null, $c->id, ['style' => $styles[$i % 3], 'count' => $i === 1 ? 5 : 4]])->all(),
                ['videos', 'Vídeos', null, ['count' => 8]],
                ...$cats->slice(3, 2)->values()->map(fn ($c, $i) => ['category', null, $c->id, ['style' => $i ? 'carrossel' : 'lista', 'count' => 6]])->all(),
                ['opinion', 'Colunistas', null, ['count' => 4]],
                ['most_read', 'Mais lidas', null, ['count' => 6]],
                ['tips', null, null, []],
                ...$cats->slice(5, 3)->values()->map(fn ($c, $i) => ['category', null, $c->id, ['style' => $styles[($i + 3) % 5], 'count' => 4]])->all(),
                ['newsletter', null, null, []],
            ])),
        };

        DB::transaction(function () use ($sections): void {
            HomeSection::query()->delete();
            foreach ($sections as $i => [$type, $title, $categoryId, $options]) {
                HomeSection::create(['type' => $type, 'title' => $title, 'category_id' => $categoryId, 'options' => $options, 'position' => $i + 1, 'is_active' => true]);
            }
        });
    }
}
