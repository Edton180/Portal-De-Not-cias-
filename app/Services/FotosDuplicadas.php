<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

/**
 * Acha a mesma foto repetida em seguida dentro do texto de uma matéria (e a capa repetida no começo do texto)
 * e tira só a SEGUNDA cópia.
 *
 * Por que acontecia: o site antigo guardava cada foto em dois arquivos com o mesmo nome (o ".webp" e o
 * original ".jpeg"/".png"), e a importação tratava cada arquivo como uma foto diferente. No portal, cada cópia
 * ganha um sufixo aleatório e um tamanho no nome ("5067-midia-pcipal-img-1-ebfcbn-large.webp"), então comparar
 * o caminho inteiro não adianta.
 *
 * Como decide que é a mesma foto (as duas condições):
 *  1. mesmo nome-base normalizado (sem pasta, extensão, tamanho "-large" e sufixo aleatório de 6 letras);
 *  2. o conteúdo confere: mesmo arquivo (SHA-1) OU mesma proporção e impressão digital visual (dHash) quase igual.
 * Só remove se estiver colada na anterior (sem texto, vídeo ou outra coisa no meio). Foto que repete mais adiante
 * só é listada como "suspeita"; arquivo que não existe mais ou que não confere nunca é removido.
 */
final class FotosDuplicadas
{
    private const TAMANHOS = ['large', 'medium', 'small', 'thumb', 'thumbnail', 'original', 'full', 'xl', 'card', 'hero'];

    /** Diferença máxima (de 64 bits) entre as impressões visuais para valer como "mesma foto". */
    private const DISTANCIA = 10;

    /** @var array<string, ?string> */
    private array $impressoes = [];

    /** Nome-base normalizado da foto: igual para ".webp" e ".jpeg", para "-large" e para qualquer sufixo aleatório. */
    public function chave(string $src): ?string
    {
        $path = rawurldecode((string) parse_url(html_entity_decode($src), PHP_URL_PATH));
        $nome = strtolower(pathinfo($path, PATHINFO_FILENAME));
        $nome = str_replace('_', '-', $nome);
        $nome = (string) preg_replace('/-('.implode('|', self::TAMANHOS).')$/', '', $nome);
        $nome = (string) preg_replace('/-[a-z0-9]{6}$/', '', $nome);

        return $nome !== '' ? $nome : null;
    }

    /** Arquivo da foto neste servidor (a URL do texto ou o caminho da capa), ou null se não existir. */
    public function arquivo(string $src): ?string
    {
        $path = rawurldecode((string) parse_url(html_entity_decode($src), PHP_URL_PATH));
        $rel = preg_match('~(?:^|/)uploads/(.+)$~', $path, $m) ? $m[1] : ltrim($path, '/');
        if ($rel === '' || str_contains($rel, '..')) {
            return null;
        }
        $file = public_path('uploads/'.$rel);

        return is_file($file) ? $file : null;
    }

    /**
     * @return array{0: bool, 1: string}|null [é a mesma foto?, como foi conferido]; null quando não dá para conferir
     */
    public function mesmaFoto(string $a, string $b): ?array
    {
        $fa = $this->arquivo($a);
        $fb = $this->arquivo($b);
        if ($fa === null || $fb === null) {
            return null;
        }
        if ($fa === $fb || sha1_file($fa) === sha1_file($fb)) {
            return [true, 'sha1'];
        }
        $ia = @getimagesize($fa);
        $ib = @getimagesize($fb);
        if (! $ia || ! $ib || $ia[1] < 1 || $ib[1] < 1) {
            return null;
        }
        $ra = $ia[0] / $ia[1];
        $rb = $ib[0] / $ib[1];
        if (abs($ra - $rb) / max($ra, $rb) > 0.03) {
            return [false, 'proporção diferente'];
        }
        $ha = $this->impressao($fa);
        $hb = $this->impressao($fb);
        if ($ha === null || $hb === null) {
            return null;
        }
        $dist = 0;
        for ($i = 0; $i < 64; $i++) {
            $dist += $ha[$i] !== $hb[$i] ? 1 : 0;
        }

        return [$dist <= self::DISTANCIA, 'dhash '.$dist.'/64'];
    }

    /**
     * @return array{html: string, removidas: list<array<string, mixed>>, suspeitas: list<array<string, mixed>>, nao_confirmadas: list<array<string, mixed>>, diferentes: list<array<string, mixed>>}
     */
    public function limpar(string $html, ?string $capa = null): array
    {
        $out = ['html' => $html, 'removidas' => [], 'suspeitas' => [], 'nao_confirmadas' => [], 'diferentes' => []];
        if ($html === '' || stripos($html, '<img') === false) {
            return $out;
        }
        // cada foto do texto: "<figure>…</figure>", "<p><img></p>" ou "<img>" solta (sem aninhar outro figure)
        $ok = preg_match_all('~<figure\b(?:(?!<figure\b|</figure>).)*</figure>'
            .'|<p\b[^>]*>\s*(?:<a\b[^>]*>\s*)?<img\b[^>]*>\s*(?:</a>\s*)?</p>'
            .'|<a\b[^>]*>\s*<img\b[^>]*>\s*</a>'
            .'|<img\b[^>]*>~is', $html, $achados, PREG_OFFSET_CAPTURE);
        if ($ok === false) {
            return $out; // texto grande demais para a análise: não mexe em nada
        }

        $capaKey = $capa !== null && $capa !== '' ? $this->chave($capa) : null;
        $prevKey = $capaKey;
        $prevSrc = $capaKey !== null ? $capa : null;
        $prevEnd = 0;
        $vistas = [];
        $cortes = [];

        foreach ($achados[0] as [$bloco, $inicio]) {
            if (preg_match_all('~<img\b~i', $bloco) !== 1 || ! preg_match('~<img\b[^>]*\bsrc=(["\'])(.*?)\1~is', $bloco, $s)) {
                continue; // vários <img> num bloco só, ou figura sem foto (vídeo/embed): não é candidata
            }
            $src = html_entity_decode($s[2]);
            $key = $this->chave($src);
            $fim = $inicio + strlen($bloco);
            $colada = $this->semConteudo(substr($html, $prevEnd, $inicio - $prevEnd));

            if ($key !== null && $key === $prevKey && $colada && $prevSrc !== null) {
                $r = $this->mesmaFoto($src, $prevSrc);
                if ($r === null) {
                    $out['nao_confirmadas'][] = ['arquivo' => $src, 'igual_a' => $prevSrc, 'chave' => $key];
                } elseif ($r[0]) {
                    $file = $this->arquivo($src);
                    $out['removidas'][] = ['arquivo' => $src, 'igual_a' => $prevSrc, 'chave' => $key, 'conferido_por' => $r[1], 'sha1' => $file ? sha1_file($file) : null];
                    $cortes[] = [$inicio, $fim];
                    $prevEnd = $fim; // a anterior continua sendo a que fica

                    continue;
                } else {
                    $out['diferentes'][] = ['arquivo' => $src, 'igual_a' => $prevSrc, 'chave' => $key, 'motivo' => $r[1]];
                }
            } elseif ($key !== null && isset($vistas[$key])) {
                $out['suspeitas'][] = ['arquivo' => $src, 'igual_a' => $vistas[$key], 'chave' => $key];
            }
            if ($key !== null) {
                $vistas[$key] ??= $src;
            }
            $prevKey = $key;
            $prevSrc = $src;
            $prevEnd = $fim;
        }

        for ($i = count($cortes) - 1; $i >= 0; $i--) {
            $html = substr($html, 0, $cortes[$i][0]).substr($html, $cortes[$i][1]);
        }
        $out['html'] = $html;

        return $out;
    }

    /** true quando o trecho entre duas fotos não tem texto nem outro conteúdo (só espaços e quebras de linha). */
    private function semConteudo(string $trecho): bool
    {
        if (preg_match('~<(?:figure|iframe|video|audio|img|blockquote|object|embed|table|ul|ol|h[1-6]|a|hr|pre)\b~i', $trecho)) {
            return false;
        }
        $texto = html_entity_decode(strip_tags($trecho));

        return trim((string) preg_replace('/[\s\x{00A0}]+/u', '', $texto)) === '';
    }

    /** Impressão visual de 64 bits (dHash): parecida para a mesma foto em .webp, .jpeg ou .png, em qualquer tamanho. */
    private function impressao(string $file): ?string
    {
        if (array_key_exists($file, $this->impressoes)) {
            return $this->impressoes[$file];
        }
        if (count($this->impressoes) > 300) {
            $this->impressoes = [];
        }
        $hash = null;
        $dados = is_readable($file) && filesize($file) < 25_000_000 ? @file_get_contents($file) : false;
        $im = $dados !== false && function_exists('imagecreatefromstring') ? @imagecreatefromstring($dados) : false;
        if ($im) {
            $p = imagecreatetruecolor(9, 8);
            imagecopyresampled($p, $im, 0, 0, 0, 0, 9, 8, imagesx($im), imagesy($im));
            $hash = '';
            for ($y = 0; $y < 8; $y++) {
                for ($x = 0; $x < 8; $x++) {
                    $hash .= $this->brilho($p, $x, $y) > $this->brilho($p, $x + 1, $y) ? '1' : '0';
                }
            }
        }

        return $this->impressoes[$file] = $hash;
    }

    private function brilho(\GdImage $im, int $x, int $y): float
    {
        $c = imagecolorat($im, $x, $y);

        return (($c >> 16) & 255) * 0.299 + (($c >> 8) & 255) * 0.587 + ($c & 255) * 0.114;
    }
}
