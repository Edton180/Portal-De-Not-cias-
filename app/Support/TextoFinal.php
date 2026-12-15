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
 * Texto fixo do fim das matérias. Matérias que já trazem esse texto escrito no corpo (digitado ou importado)
 * não ganham uma segunda cópia: o parágrafo existente recebe o mesmo visual, só na hora de mostrar.
 * O que está salvo no banco nunca é alterado.
 */
final class TextoFinal
{
    /** Compara sem diferença de maiúsculas, espaços, entidades ou pontuação (hífen, travessão, ponto final...). */
    public static function normalizar(string $texto): string
    {
        $t = html_entity_decode(strip_tags($texto), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $t = mb_strtolower((string) preg_replace('/[\p{P}\p{S}\s]+/u', ' ', $t));

        return trim($t);
    }

    /**
     * @return array{html: string, tem: bool} tem = o texto já existe no corpo (então o bloco extra não deve aparecer)
     */
    public static function aplicar(string $html, string $texto, string $estilo): array
    {
        $alvo = self::normalizar($texto);
        if ($alvo === '') {
            return ['html' => $html, 'tem' => false];
        }

        $achou = false;
        $novo = preg_replace_callback('/<p\b([^>]*)>(.*?)<\/p>/isu', function (array $m) use ($alvo, $estilo, &$achou): string {
            if (self::normalizar($m[2]) !== $alvo) {
                return $m[0];
            }
            $achou = true;
            $attrs = preg_replace('/\s(class|style)="[^"]*"/i', '', $m[1]);

            return '<p'.$attrs.' class="post-fim" style="'.e($estilo).'">'.strip_tags($m[2]).'</p>';
        }, $html);

        $tem = $achou || str_contains(self::normalizar($html), $alvo);

        return ['html' => is_string($novo) ? $novo : $html, 'tem' => $tem];
    }
}
