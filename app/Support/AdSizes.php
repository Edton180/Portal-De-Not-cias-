<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */
namespace App\Support;

/** Tamanhos padrão de anúncio do Google AdSense; o banner é mostrado no tamanho padrão mais parecido com a imagem. */
class AdSizes
{
    /** @var array<string, array{0:int,1:int}> */
    public const PADRAO = [
        'Mobile (320x50)' => [320, 50],
        'Mobile grande (320x100)' => [320, 100],
        'Banner (468x60)' => [468, 60],
        'Leaderboard (728x90)' => [728, 90],
        'Leaderboard grande (970x90)' => [970, 90],
        'Billboard (970x250)' => [970, 250],
        'Panorama (980x120)' => [980, 120],
        'Quadrado pequeno (200x200)' => [200, 200],
        'Quadrado (250x250)' => [250, 250],
        'Retângulo médio (300x250)' => [300, 250],
        'Retângulo grande (336x280)' => [336, 280],
        'Meia página (300x600)' => [300, 600],
        'Arranha-céu largo (160x600)' => [160, 600],
        'Retrato (300x1050)' => [300, 1050],
    ];

    /** @return array{nome:string,largura:int,altura:int} */
    public static function maisParecido(int $largura, int $altura): array
    {
        $r = $largura / max(1, $altura);
        $melhor = null;
        $dist = INF;
        foreach (self::PADRAO as $nome => [$w, $h]) {
            $d = abs(log($r / ($w / $h)));
            // empate de proporção (300x250 e 336x280, por exemplo): fica o maior que ainda cabe na imagem
            if ($d < $dist - 1e-9 || (abs($d - $dist) < 1e-9 && $w <= $largura)) {
                $dist = $d;
                $melhor = [$nome, $w, $h];
            }
        }

        return ['nome' => $melhor[0], 'largura' => $melhor[1], 'altura' => $melhor[2]];
    }
}
