<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

/** Etiqueta (tarja) de crédito sobre as fotos: onde ela fica. As cores vêm de Configurações › Logo e ícone. */
class CreditTag
{
    /** @var array<string, string> código => rótulo */
    public const POSITIONS = [
        'below' => 'Embaixo da foto (como legenda)',
        'band' => 'Faixa embaixo, na largura toda',
        'bl' => 'Sobre a foto: embaixo, à esquerda',
        'bc' => 'Sobre a foto: embaixo, no centro',
        'br' => 'Sobre a foto: embaixo, à direita',
        'ml' => 'Sobre a foto: no meio, à esquerda',
        'c' => 'Sobre a foto: no centro',
        'mr' => 'Sobre a foto: no meio, à direita',
        'tl' => 'Sobre a foto: em cima, à esquerda',
        'tc' => 'Sobre a foto: em cima, no centro',
        'tr' => 'Sobre a foto: em cima, à direita',
    ];

    /**
     * Créditos prontos (Configurações › Logo e ícone), um por linha: aparecem como sugestão ao digitar.
     *
     * @return list<string>
     */
    public static function presets(): array
    {
        $text = (string) setting('site.creditos_prontos', "Reprodução\nDivulgação\nFoto: Arquivo pessoal\nImagem: Redes sociais\nFoto: Agência Pará\nFoto: Agência Brasil");

        return array_values(array_unique(array_filter(array_map(fn ($l) => mb_substr(trim($l), 0, 150), preg_split('/\r?\n/', $text) ?: []))));
    }

    /** Converte valores antigos ("left", "right") e desconhecidos. */
    public static function normalize(?string $code, string $default = 'below'): string
    {
        $code = match ($code) {
            'left' => 'tl',
            'right' => 'tr',
            default => $code,
        };

        return isset(self::POSITIONS[(string) $code]) ? (string) $code : $default;
    }

    public static function isOverlay(?string $code): bool
    {
        return self::normalize($code) !== 'below';
    }

    /** Posição padrão da etiqueta (Configurações › Logo e ícone): sobre a foto, embaixo à esquerda. */
    public static function default(): string
    {
        return self::normalize((string) setting('site.etiqueta_posicao', 'bl'), 'bl');
    }

    /** Posição de uma foto: a escolhida, ou a padrão. */
    public static function resolve(?string $code): string
    {
        return $code === null || $code === '' ? self::default() : self::normalize($code, self::default());
    }
}
