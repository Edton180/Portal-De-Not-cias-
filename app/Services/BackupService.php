<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Enums\PostStatus;
use App\Models\Category;
use App\Models\LiveUpdate;
use App\Models\Media;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Support\Settings;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Cópias de segurança em um único arquivo .zip, sem depender do mysqldump nem de acesso SSH:
 * funciona igual em VPS, hospedagem cPanel e no computador (localhost), com MySQL, PostgreSQL ou SQLite.
 *
 * Tipos:
 *  - completo: banco de dados inteiro + imagens enviadas (public/uploads) + chave do sistema (APP_KEY);
 *  - banco: só o banco de dados (rápido e pequeno);
 *  - materias: notícias, editorias, tags, cobertura ao vivo e as imagens delas, em formato portátil
 *    (pode ser restaurado em outro portal: junta com o que existe, sem apagar nada);
 *  - imagens: só a pasta de imagens.
 *
 * Os arquivos ficam em storage/app/private/backups, fora da pasta pública do site.
 */
final class BackupService
{
    public const TYPES = [
        'completo' => 'Completo (banco + imagens)',
        'banco' => 'Só o banco de dados',
        'materias' => 'Só as matérias (com imagens)',
        'imagens' => 'Só as imagens',
    ];

    /** Ordem de gravação na restauração (tabelas "pai" primeiro); as demais vêm depois, em ordem alfabética. */
    private const ORDER = ['users', 'settings', 'advertisers', 'categories', 'tags', 'media', 'pages', 'menu_items', 'home_sections', 'import_sources', 'posts', 'post_tag', 'post_revisions', 'live_updates', 'comments', 'ads'];

    /** Tabelas que não precisam de cópia (dados temporários). */
    private const SKIP_TABLES = ['migrations', 'sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];

    /** Extensões aceitas ao devolver arquivos para public/uploads. */
    private const SAFE_EXT = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif', 'ico', 'pdf', 'mp4', 'webm', 'mp3'];

    public function directory(): string
    {
        $dir = storage_path('app/private/backups');
        if (! is_dir($dir)) {
            @mkdir($dir, 0750, true);
            @file_put_contents($dir.'/.htaccess', "Require all denied\nDeny from all\n");
        }

        return $dir;
    }

    public static function available(): bool
    {
        return class_exists(ZipArchive::class);
    }

    /** @return list<array{file: string, size: int, created_at: Carbon, type: string, label: string, auto: bool, note: string, counts: array<string, int>, version: string}> */
    public function list(): array
    {
        $out = [];
        foreach (glob($this->directory().'/*.zip') ?: [] as $path) {
            $m = $this->manifest($path);
            if ($m === null) {
                continue;
            }
            $out[] = [
                'file' => basename($path),
                'size' => (int) filesize($path),
                'created_at' => Carbon::parse($m['created_at'] ?? filemtime($path))->timezone(config('app.timezone')),
                'type' => (string) ($m['type'] ?? '?'),
                'label' => self::TYPES[$m['type'] ?? ''] ?? (string) ($m['type'] ?? '?'),
                'auto' => (bool) ($m['auto'] ?? false),
                'note' => (string) ($m['note'] ?? ''),
                'counts' => (array) ($m['counts'] ?? []),
                'version' => (string) ($m['version'] ?? ''),
            ];
        }
        usort($out, fn ($a, $b) => $b['created_at'] <=> $a['created_at']);

        return $out;
    }

    public function path(string $file): string
    {
        $file = basename($file);
        if (! preg_match('/^[A-Za-z0-9._\-]+\.zip$/', $file) || ! is_file($this->directory().'/'.$file)) {
            throw new RuntimeException('Backup não encontrado.');
        }

        return $this->directory().'/'.$file;
    }

    /** @return array<string, mixed>|null */
    public function manifest(string $path): ?array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return null;
        }
        $raw = $zip->getFromName('manifest.json');
        $zip->close();
        $m = $raw ? json_decode($raw, true) : null;

        return is_array($m) && ($m['app'] ?? null) === 'portal-de-noticias' ? $m : null;
    }

    /**
     * Cria um backup e devolve o nome do arquivo.
     *
     * @param  array{auto?: bool, note?: string, with_key?: bool, with_images?: bool}  $options
     */
    public function create(string $type, array $options = []): string
    {
        if (! self::available()) {
            throw new RuntimeException('A extensão zip do PHP não está ativa neste servidor. Ative-a no painel da hospedagem (Selecionar versão do PHP › Extensões).');
        }
        if (! isset(self::TYPES[$type])) {
            throw new RuntimeException('Tipo de backup inválido.');
        }
        sem_limite_de_tempo(0);
        aumentar_memoria('1024M');

        $name = 'backup-'.$type.'-'.now()->format('Y-m-d_His').'-'.Str::lower(Str::random(5)).'.zip';
        $final = $this->directory().'/'.$name;
        $partial = $final.'.parcial';
        $zip = new ZipArchive;
        if ($zip->open($partial, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível criar o arquivo de backup em '.$this->directory().'. Verifique a permissão de escrita da pasta storage.');
        }
        $temp = [];
        $counts = [];
        try {
            if (in_array($type, ['completo', 'banco'], true)) {
                foreach ($this->tables() as $table) {
                    $tmp = tempnam(sys_get_temp_dir(), 'bkp');
                    $temp[] = $tmp;
                    $fh = fopen($tmp, 'w');
                    $n = 0;
                    foreach (DB::table($table)->cursor() as $row) {
                        fwrite($fh, json_encode((array) $row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                        $n++;
                    }
                    fclose($fh);
                    $zip->addFile($tmp, 'database/'.$table.'.jsonl');
                    $counts[$table] = $n;
                }
            }
            if ($type === 'materias') {
                $counts = $this->exportPosts($zip, $temp, $options['with_images'] ?? true);
            }
            if (in_array($type, ['completo', 'imagens'], true)) {
                $counts['arquivos de imagem'] = $this->addUploads($zip);
            }
            $manifest = [
                'app' => 'portal-de-noticias',
                'version' => config('portal.version'),
                'type' => $type,
                'created_at' => now()->toIso8601String(),
                'site' => setting('site.name'),
                'url' => config('app.url'),
                'driver' => DB::connection()->getDriverName(),
                'auto' => (bool) ($options['auto'] ?? false),
                'note' => Str::limit((string) ($options['note'] ?? ''), 120, ''),
                'counts' => $counts,
            ];
            if ($type === 'completo' && ($options['with_key'] ?? true)) {
                // a chave decifra a senha do e-mail guardada nas configurações; necessária ao trocar de servidor
                $manifest['app_key'] = config('app.key');
            }
            $zip->addFromString('manifest.json', json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $zip->addFromString('LEIA-ME.txt', "Backup do Portal de Notícias ({$type}) gerado em ".now()->format('d/m/Y H:i').".\nPara restaurar: Painel › Backups › Enviar backup, ou php artisan portal:restaurar {$name}\nGuarde este arquivo em local seguro: ele contém os dados do portal.\n");
            if (! $zip->close()) {
                throw new RuntimeException('Falha ao gravar o arquivo de backup (espaço em disco?).');
            }
            rename($partial, $final);
            @chmod($final, 0640);
        } catch (Throwable $e) {
            @$zip->close();
            @unlink($partial);
            throw $e;
        } finally {
            foreach ($temp as $t) {
                @unlink($t);
            }
        }
        Settings::set(['backup.last_at' => now()->toIso8601String(), 'backup.last_file' => $name]);

        return $name;
    }

    /**
     * Restaura um backup.
     *
     * @param  array{use_key?: bool, safety?: bool}  $options
     * @return array<string, int|string>
     */
    public function restore(string $path, array $options = []): array
    {
        $manifest = $this->manifest($path);
        if ($manifest === null) {
            throw new RuntimeException('O arquivo não é um backup do Portal de Notícias.');
        }
        sem_limite_de_tempo(0);
        aumentar_memoria('1024M');
        if ($options['safety'] ?? true) {
            $this->create('banco', ['auto' => false, 'note' => 'Cópia automática antes de restaurar']);
        }
        $zip = new ZipArchive;
        $zip->open($path);
        $result = ['tipo' => (string) $manifest['type']];
        try {
            if (in_array($manifest['type'], ['completo', 'banco'], true)) {
                $result += $this->restoreDatabase($zip);
            }
            if ($manifest['type'] === 'materias') {
                $result += $this->importPosts($zip);
            }
            if (in_array($manifest['type'], ['completo', 'imagens', 'materias'], true)) {
                $result['arquivos de imagem'] = $this->extractUploads($zip);
            }
        } finally {
            $zip->close();
        }
        if (($options['use_key'] ?? false) && ! empty($manifest['app_key']) && $manifest['app_key'] !== config('app.key')) {
            $this->writeAppKey((string) $manifest['app_key']);
            $result['chave'] = 'APP_KEY do backup aplicada';
        }
        Settings::flush();
        try {
            Artisan::call('optimize:clear');
        } catch (Throwable) {
        }

        return $result;
    }

    public function delete(string $file): void
    {
        @unlink($this->path($file));
    }

    /** Apaga backups automáticos antigos, mantendo os mais recentes. */
    public function prune(int $keep): int
    {
        $auto = array_values(array_filter($this->list(), fn ($b) => $b['auto']));
        $removed = 0;
        foreach (array_slice($auto, max(1, $keep)) as $b) {
            $this->delete($b['file']);
            $removed++;
        }

        return $removed;
    }

    public function totalSize(): int
    {
        return array_sum(array_map(fn ($b) => $b['size'], $this->list()));
    }

    // ------------------------------------------------------------------ banco de dados

    /** @return list<string> */
    public function tables(): array
    {
        $names = [];
        foreach (Schema::getTables() as $t) {
            $name = (string) ($t['name'] ?? '');
            $schema = $t['schema'] ?? null;
            if (DB::connection()->getDriverName() === 'pgsql' && $schema && $schema !== 'public') {
                continue;
            }
            if ($name === '' || str_starts_with($name, 'sqlite_') || in_array($name, self::SKIP_TABLES, true)) {
                continue;
            }
            $names[] = $name;
        }
        sort($names);

        return array_values(array_unique($names));
    }

    /** @return array<string, int> */
    private function restoreDatabase(ZipArchive $zip): array
    {
        $files = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $n = (string) $zip->getNameIndex($i);
            if (preg_match('#^database/([a-z0-9_]+)\.jsonl$#i', $n, $m)) {
                $files[$m[1]] = $n;
            }
        }
        if ($files === []) {
            throw new RuntimeException('O backup não tem dados do banco.');
        }
        uksort($files, function ($a, $b) {
            $ia = array_search($a, self::ORDER, true);
            $ib = array_search($b, self::ORDER, true);

            return [$ia === false ? 999 : $ia, $a] <=> [$ib === false ? 999 : $ib, $b];
        });
        $counts = [];
        $driver = DB::connection()->getDriverName();
        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($zip, $files, &$counts) {
                // apaga primeiro as tabelas "filhas", depois grava das "pais" para as "filhas"
                foreach (array_reverse(array_keys($files)) as $table) {
                    if (Schema::hasTable($table) && ! in_array($table, self::SKIP_TABLES, true)) {
                        DB::table($table)->delete();
                    }
                }
                foreach ($files as $table => $entry) {
                    if (! Schema::hasTable($table) || in_array($table, self::SKIP_TABLES, true)) {
                        continue;
                    }
                    $columns = array_flip(Schema::getColumnListing($table));
                    $stream = $zip->getStream($entry);
                    if ($stream === false) {
                        continue;
                    }
                    $batch = [];
                    $n = 0;
                    while (($line = fgets($stream)) !== false) {
                        $row = json_decode($line, true);
                        if (! is_array($row)) {
                            continue;
                        }
                        $batch[] = array_intersect_key($row, $columns);
                        if (count($batch) >= 200) {
                            DB::table($table)->insert($batch);
                            $n += count($batch);
                            $batch = [];
                        }
                    }
                    fclose($stream);
                    if ($batch !== []) {
                        DB::table($table)->insert($batch);
                        $n += count($batch);
                    }
                    $counts[$table] = $n;
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
        if ($driver === 'pgsql') {
            foreach (array_keys($counts) as $table) {
                if (Schema::hasColumn($table, 'id')) {
                    DB::statement("SELECT setval(pg_get_serial_sequence('\"{$table}\"', 'id'), COALESCE((SELECT MAX(id) FROM \"{$table}\"), 1))");
                }
            }
        }

        return ['tabelas' => count($counts), 'registros' => array_sum($counts)];
    }

    // ------------------------------------------------------------------ matérias (formato portátil)

    /** @param list<string> $temp @return array<string, int> */
    private function exportPosts(ZipArchive $zip, array &$temp, bool $withImages): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'bkp');
        $temp[] = $tmp;
        $fh = fopen($tmp, 'w');
        $files = [];
        $n = 0;
        Post::withTrashed()->with(['category:id,name,slug,parent_id', 'tags:id,name,slug', 'author:id,name,email'])->orderBy('id')
            ->chunk(200, function ($posts) use ($fh, &$n, &$files) {
                foreach ($posts as $p) {
                    $row = $p->getAttributes();
                    unset($row['id'], $row['category_id'], $row['user_id'], $row['import_source_id'], $row['editor_id']);
                    $row['_category'] = $p->category ? ['name' => $p->category->name, 'slug' => $p->category->slug] : null;
                    $row['_tags'] = $p->tags->pluck('name')->all();
                    $row['_author'] = $p->author ? ['name' => $p->author->name, 'email' => $p->author->email] : null;
                    $row['_live'] = class_exists(LiveUpdate::class) && Schema::hasTable('live_updates')
                        ? DB::table('live_updates')->where('post_id', $p->id)->get()->map(fn ($l) => array_diff_key((array) $l, ['id' => 1, 'post_id' => 1, 'user_id' => 1]))->all()
                        : [];
                    fwrite($fh, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
                    $n++;
                    if ($p->cover_path && ! preg_match('#^https?://#', (string) $p->cover_path)) {
                        $files[] = (string) $p->cover_path;
                    }
                    if (preg_match_all('#/uploads/([A-Za-z0-9_\-./]+\.(?:jpe?g|png|webp|gif|avif))#i', (string) $p->body, $m)) {
                        array_push($files, ...$m[1]);
                    }
                }
            });
        fclose($fh);
        $zip->addFile($tmp, 'materias/posts.jsonl');

        $media = tempnam(sys_get_temp_dir(), 'bkp');
        $temp[] = $media;
        $mh = fopen($media, 'w');
        $mediaCount = 0;
        $wanted = array_flip($files);
        foreach (Media::query()->cursor() as $m) {
            if (! isset($wanted[$m->path])) {
                continue;
            }
            $row = $m->getAttributes();
            unset($row['id'], $row['user_id']);
            fwrite($mh, json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
            $mediaCount++;
            array_push($files, ...array_values((array) $m->sizes));
        }
        fclose($mh);
        $zip->addFile($media, 'materias/media.jsonl');

        $images = 0;
        if ($withImages) {
            $root = public_path('uploads');
            foreach (array_unique($files) as $rel) {
                $rel = ltrim($rel, '/');
                $abs = $root.'/'.$rel;
                if (! str_contains($rel, '..') && is_file($abs)) {
                    $zip->addFile($abs, 'uploads/'.$rel);
                    $zip->setCompressionName('uploads/'.$rel, ZipArchive::CM_STORE);
                    $images++;
                }
            }
        }

        return ['matérias' => $n, 'imagens cadastradas' => $mediaCount, 'arquivos de imagem' => $images];
    }

    /** Junta as matérias do backup com as do portal (por endereço). @return array<string, int> */
    private function importPosts(ZipArchive $zip): array
    {
        $created = 0;
        $updated = 0;
        $stream = $zip->getStream('materias/media.jsonl');
        if ($stream !== false) {
            $cols = array_flip(Schema::getColumnListing('media'));
            while (($line = fgets($stream)) !== false) {
                $row = json_decode($line, true);
                if (is_array($row) && ! empty($row['path']) && ! Media::where('path', $row['path'])->exists()) {
                    DB::table('media')->insert(array_intersect_key($row, $cols));
                }
            }
            fclose($stream);
        }
        $stream = $zip->getStream('materias/posts.jsonl');
        if ($stream === false) {
            throw new RuntimeException('O backup não tem matérias.');
        }
        $cols = array_flip(Schema::getColumnListing('posts'));
        $fallbackCategory = (int) Category::orderBy('position')->value('id');
        $fallbackUser = auth()->id() ?? User::orderBy('id')->value('id');
        while (($line = fgets($stream)) !== false) {
            $row = json_decode($line, true);
            if (! is_array($row) || empty($row['slug'])) {
                continue;
            }
            DB::transaction(function () use ($row, $cols, $fallbackCategory, $fallbackUser, &$created, &$updated) {
                $cat = $row['_category'] ?? null;
                $categoryId = $cat ? Category::firstOrCreate(['slug' => $cat['slug']], ['name' => $cat['name'], 'position' => (int) Category::max('position') + 1])->id : $fallbackCategory;
                $author = $row['_author'] ?? null;
                $userId = $author ? (User::where('email', $author['email'])->value('id') ?? User::where('name', $author['name'])->value('id') ?? $fallbackUser) : $fallbackUser;
                $data = array_intersect_key($row, $cols);
                unset($data['id'], $data['editor_id']);
                $data['category_id'] = $categoryId;
                $data['user_id'] = $userId;
                $existing = DB::table('posts')->where('slug', $row['slug'])->first();
                if ($existing) {
                    DB::table('posts')->where('id', $existing->id)->update($data);
                    $id = $existing->id;
                    $updated++;
                } else {
                    $data['status'] ??= PostStatus::Published->value;
                    $id = DB::table('posts')->insertGetId($data);
                    $created++;
                }
                $post = Post::withTrashed()->find($id);
                $post?->tags()->sync(Tag::idsFromString(implode(',', (array) ($row['_tags'] ?? []))));
                if (! empty($row['_live']) && Schema::hasTable('live_updates') && ! DB::table('live_updates')->where('post_id', $id)->exists()) {
                    $liveCols = array_flip(Schema::getColumnListing('live_updates'));
                    foreach ((array) $row['_live'] as $l) {
                        DB::table('live_updates')->insert(array_intersect_key($l, $liveCols) + ['post_id' => $id, 'user_id' => $userId]);
                    }
                }
            });
        }
        fclose($stream);

        return ['matérias novas' => $created, 'matérias atualizadas' => $updated];
    }

    // ------------------------------------------------------------------ imagens

    private function addUploads(ZipArchive $zip): int
    {
        $root = public_path('uploads');
        if (! is_dir($root)) {
            return 0;
        }
        $n = 0;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if (! $file->isFile()) {
                continue;
            }
            $rel = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
            $zip->addFile($file->getPathname(), 'uploads/'.$rel);
            // imagens já são comprimidas: guardar sem recomprimir economiza muito tempo
            $zip->setCompressionName('uploads/'.$rel, ZipArchive::CM_STORE);
            $n++;
        }

        return $n;
    }

    private function extractUploads(ZipArchive $zip): int
    {
        $root = public_path('uploads');
        @mkdir($root, 0755, true);
        $n = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (! str_starts_with($name, 'uploads/') || str_ends_with($name, '/')) {
                continue;
            }
            $rel = substr($name, 8);
            $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
            // bloqueia caminhos que saem da pasta e arquivos executáveis
            if ($rel === '' || str_contains($rel, '..') || str_starts_with($rel, '/') || preg_match('#(^|/)\.#', $rel) || ! in_array($ext, self::SAFE_EXT, true)) {
                continue;
            }
            $target = $root.'/'.$rel;
            @mkdir(dirname($target), 0755, true);
            $in = $zip->getStream($name);
            if ($in === false) {
                continue;
            }
            $out = fopen($target, 'w');
            stream_copy_to_stream($in, $out);
            fclose($in);
            fclose($out);
            $n++;
        }

        return $n;
    }

    private function writeAppKey(string $key): void
    {
        $env = base_path('.env');
        if (! is_writable($env) || ! preg_match('/^base64:[A-Za-z0-9+\/=]{40,}$/', $key)) {
            return;
        }
        $content = (string) file_get_contents($env);
        $content = preg_match('/^APP_KEY=.*$/m', $content)
            ? (string) preg_replace('/^APP_KEY=.*$/m', 'APP_KEY='.$key, $content)
            : $content."\nAPP_KEY={$key}\n";
        file_put_contents($env, $content);
    }
}
