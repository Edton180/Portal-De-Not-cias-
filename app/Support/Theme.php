<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

/**
 * Tema ativo do site: junta o tema escolhido (config/themes.php) com o que foi personalizado em
 * Painel › Aparência › Temas e gera as variáveis CSS usadas por public/css/site.css.
 */
final class Theme
{
    /** @var array<string, mixed>|null */
    private static ?array $current = null;

    /** @return array<string, mixed> */
    public static function current(): array
    {
        if (self::$current !== null) {
            return self::$current;
        }

        return self::$current = self::build((string) setting('theme.active', 'aurora'), (array) setting('theme.custom', []));
    }

    public static function reset(): void
    {
        self::$current = null;
    }

    /**
     * @param  array<string, mixed>  $custom
     * @return array<string, mixed>
     */
    public static function build(string $key, array $custom = []): array
    {
        $themes = config('themes.themes');
        $base = $themes[$key] ?? $themes['aurora'];
        $base['key'] = array_key_exists($key, $themes) ? $key : 'aurora';

        $overrides = (array) ($custom[$base['key']] ?? []);
        foreach (['layout', 'header', 'font_heading', 'font_body', 'radius'] as $field) {
            if (! empty($overrides[$field])) {
                $base[$field] = $overrides[$field];
            }
        }
        foreach ((array) ($overrides['colors'] ?? []) as $name => $color) {
            if (isset($base['colors'][$name]) && is_string($color) && preg_match('/^#[0-9a-f]{3,8}$/i', $color)) {
                $base['colors'][$name] = $color;
            }
        }
        if (! array_key_exists($base['layout'], config('themes.layouts'))) {
            $base['layout'] = 'classico';
        }
        if (! array_key_exists($base['header'], config('themes.headers'))) {
            $base['header'] = 'esquerda';
        }

        return $base;
    }

    /** Bloco ":root { --c-primary: ... }" para o <style> do cabeçalho. */
    public static function cssVariables(?array $theme = null): string
    {
        $theme ??= self::current();
        $fonts = config('themes.fonts');
        $vars = [];
        foreach ($theme['colors'] as $name => $value) {
            $vars[] = '--c-'.str_replace('_', '-', $name).':'.$value;
        }
        $vars[] = '--f-heading:'.($fonts[$theme['font_heading']]['stack'] ?? $fonts['sans']['stack']);
        $vars[] = '--f-body:'.($fonts[$theme['font_body']]['stack'] ?? $fonts['sans']['stack']);
        $radius = preg_match('/^\d{1,2}px$/', (string) $theme['radius']) ? $theme['radius'] : '6px';
        $vars[] = '--radius:'.$radius;

        return ':root{'.implode(';', $vars).'}';
    }

    /** Pasta de telas próprias do tema, para quem programa (resources/themes/<chave>/views). */
    public static function viewPath(string $key): string
    {
        return resource_path('themes/'.basename($key).'/views');
    }

    public static function isDark(?array $theme = null): bool
    {
        $theme ??= self::current();
        $hex = ltrim((string) $theme['colors']['bg'], '#');
        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) < 128;
    }
}
