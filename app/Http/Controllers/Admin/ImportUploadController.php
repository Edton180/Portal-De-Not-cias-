<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Envio de arquivos grandes (o .zip do site antigo e o backup do banco) pelo painel, em partes.
 *
 * Cada parte cabe no limite de envio da hospedagem (upload_max_filesize / post_max_size), então
 * funciona igual em Hostinger, HostGator, cPanel, VPS e no computador, sem mexer no PHP. O envio é
 * retomável: se a internet cair, ao escolher o mesmo arquivo ele continua de onde parou.
 * Os arquivos ficam em storage/app/importacoes/envios (fora da pasta pública).
 */
class ImportUploadController extends Controller
{
    public const EXTENSIONS = ['sql', 'zip', 'gz'];

    public static function dir(?string $id = null): string
    {
        return storage_path('app/importacoes/envios'.($id ? '/'.$id : ''));
    }

    /** Começa (ou retoma) um envio. Devolve o id, quanto já chegou e o tamanho de cada parte. */
    public function start(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'size' => ['required', 'integer', 'min:1', 'max:21474836480'],
        ]);

        $name = self::safeName($data['name']);
        if (! in_array(Str::lower(pathinfo($name, PATHINFO_EXTENSION)), self::EXTENSIONS, true)) {
            return response()->json(['message' => 'Envie um arquivo .sql, .zip ou .gz.'], 422);
        }

        $id = substr(hash('sha256', $request->user()->id.'|'.$name.'|'.$data['size']), 0, 16);
        $dir = self::dir($id);
        $file = $dir.'/'.$name;
        $done = is_file($file) ? (int) filesize($file) : 0;

        if ($done < $data['size']) {
            $free = function_exists('disk_free_space') ? @disk_free_space(storage_path()) : false;
            if ($free !== false && $free < ($data['size'] - $done) * 1.05 + 50 * 1024 * 1024) {
                return response()->json(['message' => 'Falta espaço na hospedagem: este arquivo tem '.self::human($data['size']).' e só há '.self::human((int) $free).' livres. Apague backups antigos e tente de novo.'], 422);
            }
        }
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            return response()->json(['message' => 'Não foi possível criar a pasta storage/app/importacoes. Confira as permissões.'], 500);
        }
        file_put_contents($dir.'/meta.json', json_encode(['name' => $name, 'size' => (int) $data['size']]));

        return response()->json(['id' => $id, 'offset' => $done, 'chunk' => self::chunkSize()]);
    }

    /** Recebe uma parte. O `offset` precisa ser exatamente onde o arquivo parou (evita parte repetida ou fora de ordem). */
    public function chunk(Request $request, string $id): JsonResponse
    {
        $meta = $this->meta($id);
        $request->validate(['offset' => ['required', 'integer', 'min:0'], 'chunk' => ['required', 'file']]);
        $file = self::dir($id).'/'.$meta['name'];
        $current = is_file($file) ? (int) filesize($file) : 0;
        $offset = (int) $request->input('offset');
        if ($offset !== $current) {
            return response()->json(['offset' => $current, 'message' => 'Parte fora de ordem, retomando.'], 409);
        }
        $part = $request->file('chunk');
        $bytes = (int) $part->getSize();
        if ($current + $bytes > $meta['size']) {
            return response()->json(['message' => 'A parte passa do tamanho combinado.'], 422);
        }
        $in = fopen($part->getRealPath(), 'rb');
        $out = fopen($file, 'ab');
        if (! $in || ! $out) {
            return response()->json(['message' => 'Não consegui gravar o arquivo no servidor.'], 500);
        }
        stream_copy_to_stream($in, $out);
        fclose($in);
        fclose($out);
        clearstatcache(true, $file);

        return response()->json(['offset' => (int) filesize($file)]);
    }

    /** Confere o tamanho e devolve o caminho no servidor, que o formulário usa. */
    public function finish(Request $request, string $id): JsonResponse
    {
        $meta = $this->meta($id);
        $file = self::dir($id).'/'.$meta['name'];
        clearstatcache(true, $file);
        $size = is_file($file) ? (int) filesize($file) : 0;
        if ($size !== $meta['size']) {
            return response()->json(['message' => 'O arquivo chegou incompleto ('.self::human($size).' de '.self::human($meta['size']).'). Escolha o mesmo arquivo de novo para continuar.', 'offset' => $size], 409);
        }
        if (Str::lower(pathinfo($meta['name'], PATHINFO_EXTENSION)) === 'zip') {
            $zip = new ZipArchive;
            if ($zip->open($file) !== true) {
                File::deleteDirectory(self::dir($id));

                return response()->json(['message' => 'O .zip chegou corrompido. Ele foi apagado; envie de novo.'], 422);
            }
            $zip->close();
        }
        ActivityLog::record('import', 'Enviou pelo painel o arquivo '.$meta['name'].' ('.self::human($size).')');

        return response()->json(['path' => $file, 'name' => $meta['name'], 'size' => $size]);
    }

    public function discard(string $id): JsonResponse
    {
        $this->meta($id);
        File::deleteDirectory(self::dir($id));

        return response()->json(['ok' => true]);
    }

    /** @return array{name: string, size: int} */
    private function meta(string $id): array
    {
        abort_unless(preg_match('/^[0-9a-f]{16}$/', $id) === 1, 404);
        $path = self::dir($id).'/meta.json';
        abort_unless(is_file($path), 404);
        $meta = json_decode((string) file_get_contents($path), true);
        abort_unless(is_array($meta) && isset($meta['name'], $meta['size']), 404);

        return ['name' => self::safeName((string) $meta['name']), 'size' => (int) $meta['size']];
    }

    public static function safeName(string $name): string
    {
        $name = preg_replace('/[^A-Za-z0-9._-]+/', '-', basename(str_replace('\\', '/', $name))) ?: 'arquivo';
        $name = ltrim($name, '.-');

        return Str::limit($name !== '' ? $name : 'arquivo', 120, '');
    }

    /** Tamanho de cada parte: bem abaixo do menor limite da hospedagem (e no máximo 4 MB; o painel ainda diminui sozinho se o servidor recusar). */
    public static function chunkSize(): int
    {
        $limits = array_filter([self::bytes((string) ini_get('upload_max_filesize')), self::bytes((string) ini_get('post_max_size'))], fn ($b) => $b > 0);
        $limit = $limits ? min($limits) : 2 * 1024 * 1024;

        return (int) max(256 * 1024, min(4 * 1024 * 1024, floor($limit * 0.8)));
    }

    private static function bytes(string $v): int
    {
        $v = trim($v);
        if ($v === '' || $v === '-1') {
            return 0;
        }
        $n = (float) $v;

        return (int) match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    private static function human(int $b): string
    {
        return $b >= 1024 ** 3 ? number_format($b / 1024 ** 3, 2, ',', '.').' GB' : number_format($b / 1024 ** 2, 1, ',', '.').' MB';
    }
}
