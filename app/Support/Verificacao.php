<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */
namespace App\Support;

/** Códigos de verificação de propriedade do site (Google, Bing, Facebook/Meta, Pinterest, Yandex, TikTok e outros). */
class Verificacao
{
    /** Nome da etiqueta => campo de Configurações › SEO. */
    public const METAS = [
        'facebook-domain-verification' => 'seo.facebook_verification',
        'p:domain_verify' => 'seo.pinterest_verification',
        'yandex-verification' => 'seo.yandex_verification',
        'tiktok-developers-site-verification' => 'seo.tiktok_verification',
    ];

    /**
     * Linhas <meta name="..." content="..."> coladas pela pessoa. Só entram etiquetas meta simples (nome/propriedade e conteúdo),
     * recriadas por nós, então nada de script ou atributo estranho passa.
     *
     * @return array{validas: list<array{0:string,1:string,2:string}>, recusadas: list<string>}
     */
    public static function metas(string $texto): array
    {
        $validas = [];
        $recusadas = [];
        foreach (preg_split('/\R+/', trim($texto)) ?: [] as $linha) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }
            if (preg_match('/^<meta\s+(name|property)\s*=\s*["\']([A-Za-z0-9_.:\-]{2,80})["\']\s+content\s*=\s*["\']([^"\'<>]{1,300})["\']\s*\/?>$/i', $linha, $m)) {
                $validas[] = [strtolower($m[1]), $m[2], $m[3]];
            } else {
                $recusadas[] = mb_substr($linha, 0, 60);
            }
        }

        return ['validas' => $validas, 'recusadas' => $recusadas];
    }

    /**
     * "google123.html => google-site-verification: google123.html" (uma por linha): nome do arquivo e o que ele deve mostrar.
     * Sem o "=>", o conteúdo é o próprio nome (é o caso do Google).
     *
     * @return array{arquivos: array<string,string>, recusados: list<string>}
     */
    public static function arquivos(string $texto): array
    {
        $ok = [];
        $ruins = [];
        foreach (preg_split('/\R+/', trim($texto)) ?: [] as $linha) {
            $linha = trim($linha);
            if ($linha === '') {
                continue;
            }
            [$nome, $conteudo] = array_pad(array_map('trim', explode('=>', $linha, 2)), 2, '');
            if (! preg_match('/^[A-Za-z0-9_\-]{3,80}\.(html|txt|xml)$/', $nome) || in_array(strtolower($nome), ['robots.txt', 'ads.txt', 'sitemap.xml'], true)) {
                $ruins[] = mb_substr($nome, 0, 40);

                continue;
            }
            $ok[$nome] = $conteudo !== '' ? $conteudo : ($nome !== '' && str_starts_with(strtolower($nome), 'google') ? 'google-site-verification: '.$nome : $nome);
        }

        return ['arquivos' => $ok, 'recusados' => $ruins];
    }

    /** Todas as etiquetas de verificação extras que vão no <head> (já escapadas). */
    public static function tagsDoTopo(): string
    {
        $out = '';
        foreach (self::METAS as $nome => $chave) {
            $v = trim((string) setting($chave));
            if ($v !== '') {
                $out .= '<meta name="'.e($nome).'" content="'.e($v).'">'."\n    ";
            }
        }
        foreach (self::metas((string) setting('seo.verify_meta'))['validas'] as [$tipo, $nome, $conteudo]) {
            $out .= '<meta '.$tipo.'="'.e($nome).'" content="'.e($conteudo).'">'."\n    ";
        }

        return rtrim($out);
    }
}
