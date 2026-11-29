<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Enums;

enum PostType: string
{
    case News = 'news';
    case Opinion = 'opinion';
    case Live = 'live';
    case Video = 'video';

    public function label(): string
    {
        return match ($this) {
            self::News => 'Notícia',
            self::Opinion => 'Opinião / coluna',
            self::Live => 'Ao vivo (cobertura em tempo real)',
            self::Video => 'Vídeo',
        };
    }

    public function badge(): ?string
    {
        return match ($this) {
            self::News => null,
            self::Opinion => 'Opinião',
            self::Live => 'Ao vivo',
            self::Video => 'Vídeo',
        };
    }

    /** Tipo usado no JSON-LD (dados estruturados para o Google). */
    public function schemaType(): string
    {
        return match ($this) {
            self::Opinion => 'OpinionNewsArticle',
            self::Live => 'LiveBlogPosting',
            default => 'NewsArticle',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_combine(
            array_map(fn (self $s) => $s->value, self::cases()),
            array_map(fn (self $s) => $s->label(), self::cases()),
        );
    }
}
