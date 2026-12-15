<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services\Legado;

use ZipArchive;

/**
 * Os arquivos do site antigo, venham de uma pasta ou do .zip baixado da hospedagem (sem precisar extrair).
 * Acha sozinha onde o site começa: a pasta indicada, ou uma subpasta como public_html/.
 */
final class PastaAntiga
{
    private ?ZipArchive $zip = null;

    /** @var array<string, true> nomes dentro do zip, já sem o prefixo */
    private array $entries = [];

    private string $root = '';

    private string $prefix = '';

    private function __construct() {}

    /** @param  string  $marker  pasta que identifica o site (ex.: editor/midia, wp-content) */
    public static function open(?string $path, string $marker): ?self
    {
        $path = rtrim(trim((string) $path), '/\\');
        if ($path === '') {
            return null;
        }
        $self = new self;
        if (is_file($path) && preg_match('/\.zip$/i', $path)) {
            if (! class_exists(ZipArchive::class)) {
                return null;
            }
            $zip = new ZipArchive;
            if ($zip->open($path, ZipArchive::RDONLY) !== true) {
                return null;
            }
            $prefix = null;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if ($prefix === null && ($pos = strpos($name, $marker.'/')) !== false && ($pos === 0 || $name[$pos - 1] === '/')) {
                    $prefix = substr($name, 0, $pos);
                }
            }
            if ($prefix === null) {
                $zip->close();

                return null;
            }
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
                if (str_starts_with($name, $prefix) && ! str_ends_with($name, '/')) {
                    $self->entries[substr($name, strlen($prefix))] = true;
                }
            }
            $self->zip = $zip;
            $self->prefix = $prefix;

            return $self;
        }
        if (! is_dir($path)) {
            return null;
        }
        foreach ([$path, ...(glob($path.'/*', GLOB_ONLYDIR) ?: []), ...(glob($path.'/*/*', GLOB_ONLYDIR) ?: [])] as $dir) {
            if (is_dir($dir.'/'.$marker)) {
                $self->root = $dir;

                return $self;
            }
        }

        return null;
    }

    /** Ex.: "/home/x/public_html" ou "site.zip › public_html/". */
    public function describe(): string
    {
        return $this->zip ? basename((string) $this->zip->filename).($this->prefix !== '' ? ' › '.$this->prefix : '') : $this->root;
    }

    /** @return list<string> nomes dos arquivos direto dentro de $dir (ex.: editor/midia) */
    public function list(string $dir): array
    {
        $dir = trim($dir, '/').'/';
        if ($this->zip) {
            $out = [];
            foreach (array_keys($this->entries) as $name) {
                if (str_starts_with($name, $dir) && ! str_contains(substr($name, strlen($dir)), '/')) {
                    $out[] = substr($name, strlen($dir));
                }
            }

            return $out;
        }

        return array_values(array_filter(scandir($this->root.'/'.$dir) ?: [], fn ($f) => is_file($this->root.'/'.$dir.$f)));
    }

    public function has(string $relative): bool
    {
        return $this->zip ? isset($this->entries[$relative]) : is_file($this->root.'/'.$relative);
    }

    /**
     * Caminho local do arquivo. Vindo do zip, é copiado para um temporário: $temp fica true e quem chamou apaga.
     */
    public function local(string $relative, ?bool &$temp = null): ?string
    {
        $temp = false;
        if (str_contains($relative, '..') || ! $this->has($relative)) {
            return null;
        }
        if (! $this->zip) {
            return $this->root.'/'.$relative;
        }
        $in = $this->zip->getStream($this->prefix.$relative);
        if (! $in) {
            return null;
        }
        $tmp = tempnam(sys_get_temp_dir(), 'antigo');
        $out = fopen($tmp, 'wb');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        $temp = true;

        return $tmp;
    }
}
