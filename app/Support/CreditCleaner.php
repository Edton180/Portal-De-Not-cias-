<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Tira rótulos genéricos ("Crédito:", "Foto:", "Imagem:") dos créditos de fotos já gravados. */
final class CreditCleaner
{
    private const PREFIX = '/^\s*(cr[eé]ditos?|fotos?|imagem|imagens)\s*:\s*/iu';

    public static function text(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        $limpo = trim(preg_replace(self::PREFIX, '', $text) ?? $text);

        return $limpo === '' ? null : $limpo;
    }

    /** Limpa capas e fotos do corpo das matérias. Devolve quantas matérias mudaram. */
    public static function run(): int
    {
        $mudou = 0;
        DB::table('posts')->select('id', 'cover_credit', 'body')->orderBy('id')->chunkById(300, function ($posts) use (&$mudou): void {
            foreach ($posts as $p) {
                $novo = [];
                if ($p->cover_credit !== null && ($c = self::text($p->cover_credit)) !== $p->cover_credit) {
                    $novo['cover_credit'] = $c;
                }
                if ($p->body !== null && str_contains((string) $p->body, 'data-credito')) {
                    $b = preg_replace_callback('/data-credito="([^"]*)"/u', function (array $m): string {
                        $v = html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5, 'UTF-8');

                        return 'data-credito="'.htmlspecialchars((string) self::text($v), ENT_QUOTES | ENT_HTML5, 'UTF-8').'"';
                    }, (string) $p->body);
                    if ($b !== null && $b !== $p->body) {
                        $novo['body'] = $b;
                    }
                }
                if ($novo) {
                    DB::table('posts')->where('id', $p->id)->update($novo);
                    $mudou++;
                }
            }
        });

        return $mudou;
    }
}
