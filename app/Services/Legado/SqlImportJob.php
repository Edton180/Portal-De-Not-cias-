<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services\Legado;

use App\Services\Importer;
use App\Services\MediaService;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Importação de um backup .sql do site antigo pelo painel, em etapas: o arquivo fica em
 * storage/app/importacoes/<id>/, e um job.json guarda o formato, as opções e onde parou.
 */
class SqlImportJob
{
    public const STEP = 20;

    /** @param array<string, mixed> $data */
    private function __construct(public readonly string $id, private array $data) {}

    public static function dir(?string $id = null): string
    {
        return storage_path('app/importacoes'.($id ? '/'.$id : ''));
    }

    /**
     * Cria a importação a partir de um .sql, .zip (com um .sql dentro) ou .gz.
     *
     * @param  array<string, mixed>  $options
     */
    public static function create(string $source, string $originalName, array $options): self
    {
        $id = now()->format('YmdHis').'-'.Str::lower(Str::random(6));
        $dir = self::dir($id);
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new RuntimeException('Não foi possível criar a pasta storage/app/importacoes. Confira as permissões.');
        }
        $sql = $dir.'/banco.sql';
        $ext = Str::lower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'zip') {
            $zip = new ZipArchive;
            if ($zip->open($source) !== true) {
                throw new RuntimeException('O arquivo .zip está corrompido.');
            }
            $entry = null;
            $maior = -1;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (Str::endsWith(Str::lower($name), '.sql') && ! str_contains($name, '__MACOSX')) {
                    $tam = (int) ($zip->statIndex($i)['size'] ?? 0);
                    if ($tam > $maior) {
                        $entry = $name;
                        $maior = $tam;
                    }
                }
            }
            if ($entry === null) {
                $zip->close();
                throw new RuntimeException('O .zip não tem nenhum arquivo .sql dentro.');
            }
            $in = $zip->getStream($entry);
            $out = fopen($sql, 'wb');
            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);
            $zip->close();
        } elseif ($ext === 'gz') {
            $in = gzopen($source, 'rb');
            $out = fopen($sql, 'wb');
            while (! gzeof($in)) {
                fwrite($out, (string) gzread($in, 1 << 20));
            }
            gzclose($in);
            fclose($out);
        } else {
            if (! copy($source, $sql)) {
                throw new RuntimeException('Não foi possível copiar o arquivo .sql.');
            }
        }

        $tables = self::tables($sql);
        if (in_array('noticias_table', $tables, true)) {
            $format = 'sistema_antigo';
            $prefix = '';
        } elseif (($prefix = WordpressSqlImporter::detectPrefix($tables)) !== null) {
            $format = 'wordpress';
        } else {
            self::remove($id);
            throw new RuntimeException('Formato não reconhecido. Este importador aceita backups do WordPress e do sistema antigo (PHP próprio). Tabelas encontradas: '.Str::limit(implode(', ', $tables), 300));
        }

        $job = new self($id, [
            'format' => $format,
            'prefix' => $prefix,
            'original' => $originalName,
            'options' => $options,
            'last_id' => 0,
            'processed' => 0,
            'total' => 0,
            'prepared' => false,
            'finished' => false,
            'report' => ['created' => 0, 'updated' => 0, 'skipped' => 0, 'images' => 0, 'errors' => []],
            'created_at' => now()->toDateTimeString(),
        ]);
        $job->data['total'] = $job->importer(app(MediaService::class))->count();
        $job->save();

        return $job;
    }

    public static function find(string $id): ?self
    {
        if (! preg_match('/^[0-9]{14}-[a-z0-9]{6}$/', $id) || ! is_file(self::dir($id).'/job.json')) {
            return null;
        }

        return new self($id, (array) json_decode((string) file_get_contents(self::dir($id).'/job.json'), true));
    }

    public static function remove(string $id): void
    {
        foreach (glob(self::dir($id).'/*') ?: [] as $f) {
            @unlink($f);
        }
        @rmdir(self::dir($id));
    }

    /** @return list<string> nomes das tabelas do arquivo */
    public static function tables(string $sql): array
    {
        $tables = [];
        $fh = fopen($sql, 'rb');
        while (($line = fgets($fh)) !== false) {
            if (preg_match('/^(?:CREATE TABLE (?:IF NOT EXISTS )?|INSERT INTO )`([^`]+)`/i', $line, $m)) {
                $tables[] = $m[1];
            }
        }
        fclose($fh);

        return array_values(array_unique($tables));
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return $this->data;
    }

    /**
     * Uma etapa: a primeira prepara (editorias, equipe, logos, banners, mapas); as outras trazem matérias.
     *
     * @return array<string, mixed>
     */
    public function run(MediaService $media): array
    {
        if ($this->data['finished']) {
            return $this->data;
        }
        $lock = fopen(self::dir($this->id).'/job.lock', 'c');
        if (! $lock || ! flock($lock, LOCK_EX | LOCK_NB)) {
            return $this->data + ['busy' => true];
        }
        try {
            if ($this->data['format'] === 'sistema_antigo') {
                $imp = $this->sistemaAntigo($media);
                if (! $this->data['prepared']) {
                    $imp->categories();
                    $imp->users();
                    if (! ($this->data['options']['sem_fotos'] ?? false)) {
                        $imp->logos();
                        $imp->banners();
                    }
                    $this->data['prepared'] = true;
                    $this->merge(['created' => 0, 'images' => $imp->report()['fotos'], 'errors' => $imp->report()['erros']]);
                } else {
                    $r = $imp->step((int) $this->data['last_id'], self::STEP);
                    $this->advance($r);
                    $rep = $imp->report();
                    $this->merge(['created' => $rep['noticias'], 'skipped' => $rep['puladas'] + $rep['testes'], 'images' => $rep['fotos'], 'errors' => $rep['erros']]);
                }
            } else {
                $importer = $this->baseImporter($media);
                $wp = new WordpressSqlImporter(new SqlDumpReader($this->sqlPath()), (string) $this->data['prefix'], $importer, $this->data['options']['pasta'] ?? null);
                $mapsFile = self::dir($this->id).'/mapas.json';
                if (! $this->data['prepared']) {
                    file_put_contents($mapsFile, json_encode($wp->buildMaps(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
                    $this->data['prepared'] = true;
                } else {
                    $wp->useMaps((array) json_decode((string) file_get_contents($mapsFile), true));
                    $this->advance($wp->step((int) $this->data['last_id'], self::STEP));
                    $rep = $importer->report();
                    $this->merge(['created' => $rep['created'], 'updated' => $rep['updated'], 'skipped' => $rep['skipped'], 'images' => $rep['images'], 'errors' => $rep['errors']]);
                }
            }
            $this->save();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }

        return $this->data + ['just_finished' => $this->data['finished']];
    }

    private function importer(MediaService $media): SistemaAntigoImporter|WordpressSqlImporter
    {
        return $this->data['format'] === 'sistema_antigo'
            ? $this->sistemaAntigo($media)
            : new WordpressSqlImporter(new SqlDumpReader($this->sqlPath()), (string) $this->data['prefix'], $this->baseImporter($media), $this->data['options']['pasta'] ?? null);
    }

    private function sistemaAntigo(MediaService $media): SistemaAntigoImporter
    {
        $o = $this->data['options'];

        return new SistemaAntigoImporter(new SqlDumpReader($this->sqlPath()), $media, [
            'pasta' => $o['pasta'] ?? null,
            'url' => $o['url'] ?? null,
            'autor' => $o['autor'] ?? null,
            'status' => $o['status'] ?? 'published',
            'atualizar' => (bool) ($o['atualizar'] ?? false),
            'sem_fotos' => (bool) ($o['sem_fotos'] ?? false),
        ]);
    }

    private function baseImporter(MediaService $media): Importer
    {
        $o = $this->data['options'];

        return (new Importer($media))->options([
            'category_id' => $o['category_id'] ?? null,
            'user_id' => $o['autor'] ?? null,
            'download_images' => ! ($o['sem_fotos'] ?? false),
            'create_authors' => true,
            'update_existing' => (bool) ($o['atualizar'] ?? false),
            'status' => $o['status'] ?? 'published',
        ]);
    }

    /** @param array{last_id: int, processed: int, finished: bool} $r */
    private function advance(array $r): void
    {
        $this->data['last_id'] = $r['last_id'];
        $this->data['processed'] += $r['processed'];
        $this->data['finished'] = $r['finished'];
    }

    /** @param array<string, mixed> $r */
    private function merge(array $r): void
    {
        foreach (['created', 'updated', 'skipped', 'images'] as $k) {
            $this->data['report'][$k] = (int) ($this->data['report'][$k] ?? 0) + (int) ($r[$k] ?? 0);
        }
        $this->data['report']['errors'] = array_slice(array_merge($this->data['report']['errors'] ?? [], (array) ($r['errors'] ?? [])), -100);
    }

    private function sqlPath(): string
    {
        return self::dir($this->id).'/banco.sql';
    }

    private function save(): void
    {
        file_put_contents(self::dir($this->id).'/job.json', json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }
}
