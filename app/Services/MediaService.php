<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Models\Media;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Recebe as imagens e os vídeos do portal.
 *
 * Imagens: aceita qualquer formato comum de foto — JPG, PNG, WebP, GIF, BMP, AVIF e, quando o servidor
 * tem o Imagick, também HEIC/HEIF (fotos do iPhone) e TIFF — de qualquer tamanho e proporção (deitada,
 * em pé, quadrada, panorâmica). A foto nunca é cortada: só é reduzida, mantendo a proporção, quando o
 * lado maior passa do limite. Cada imagem é aberta e gravada de novo (o que descarta qualquer conteúdo
 * escondido no arquivo) e ganha versões WebP menores para as listas e o celular. GIFs animados são
 * mantidos como vieram, depois de conferidos.
 *
 * Vídeos: MP4, WebM e MOV, gravados como vieram; quando o servidor tem o ffmpeg, a primeira imagem do
 * vídeo vira a capa (pôster) e as medidas são lidas.
 */
final class MediaService
{
    public const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    /** Formatos que o GD abre e que são gravados como JPG (ou PNG, se tiverem transparência). */
    public const CONVERT = ['image/bmp', 'image/x-ms-bmp', 'image/avif'];

    /** Formatos que dependem do Imagick no servidor. */
    public const IMAGICK = ['image/heic', 'image/heif', 'image/heic-sequence', 'image/heif-sequence', 'image/tiff', 'image/avif', 'image/x-tiff'];

    public const VIDEO_MIMES = ['video/mp4' => 'mp4', 'video/x-m4v' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov', 'video/ogg' => 'ogv'];

    /** Lista para o atributo accept dos campos de envio. */
    public const ACCEPT_IMAGES = 'image/*,.heic,.heif,.avif,.bmp,.tif,.tiff';

    /** Regra de validação para campos de foto (o conteúdo é conferido de novo ao gravar). */
    public const PHOTO_RULE = 'extensions:jpg,jpeg,jfif,png,webp,gif,bmp,avif,heic,heif,tif,tiff';

    public const VIDEO_RULE = 'extensions:mp4,m4v,webm,mov,ogv';

    public const ACCEPT_VIDEOS = 'video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov,.m4v';

    public static function isVideoFile(UploadedFile $file): bool
    {
        return isset(self::VIDEO_MIMES[self::sniff($file->getRealPath())]);
    }

    public static function sniff(string $path): string
    {
        $mime = function_exists('finfo_open') ? (string) (new \finfo(FILEINFO_MIME_TYPE))->file($path) : '';
        // alguns servidores identificam o HEIC do iPhone só pelo cabeçalho "ftyp"
        if ($mime === 'application/octet-stream' || $mime === '') {
            $head = (string) @file_get_contents($path, false, null, 0, 32);
            if (preg_match('/ftyp(heic|heix|hevc|mif1|msf1)/', $head)) {
                return 'image/heic';
            }
            if (str_contains($head, 'ftypavif')) {
                return 'image/avif';
            }
        }

        return $mime;
    }

    public function store(UploadedFile $file, ?User $user = null, ?string $alt = null, ?string $credit = null, string $folder = '', bool $allowVideo = false): Media
    {
        @ini_set('memory_limit', '1024M');
        $source = $file->getRealPath();
        $mime = self::sniff($source);
        if (isset(self::VIDEO_MIMES[$mime])) {
            if (! $allowVideo) {
                throw new RuntimeException('Aqui só entra foto. Para vídeo, use a biblioteca ou o botão de vídeo do editor.');
            }

            return $this->storeVideo($file, $user, $alt, $credit, $folder !== '' ? $folder : 'videos');
        }
        $temp = null;
        $info = @getimagesize($source);
        if ($info === false || ! isset(self::MIMES[$info['mime']])) {
            // BMP, AVIF, HEIC, TIFF...: converte para um formato que todo navegador mostra
            [$source, $info] = $this->convert($source, $info !== false ? $info['mime'] : $mime);
            $temp = $source;
        }
        [$width, $height] = $info;
        if ($width * $height > 120_000_000) {
            throw new RuntimeException('A imagem é grande demais (mais de 120 megapixels). Reduza e envie de novo.');
        }

        try {
            return $this->storeImage($file, $source, $info, $user, $alt, $credit, $folder);
        } finally {
            if ($temp) {
                @unlink($temp);
            }
        }
    }

    /** @param array<int|string, mixed> $info */
    private function storeImage(UploadedFile $file, string $source, array $info, ?User $user, ?string $alt, ?string $credit, string $folder): Media
    {
        [$width, $height] = $info;
        $ext = self::MIMES[$info['mime']];
        $dir = trim(($folder !== '' ? $folder.'/' : '').now()->format('Y/m'), '/');
        $base = Str::slug(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 50, '')) ?: 'imagem';
        $name = $base.'-'.Str::lower(Str::random(6));
        $relative = $dir.'/'.$name.'.'.$ext;
        $absolute = public_path('uploads/'.$relative);
        @mkdir(dirname($absolute), 0755, true);

        $sizes = [];
        if ($ext === 'gif') {
            if (! copy($source, $absolute)) {
                throw new RuntimeException('Não foi possível gravar a imagem.');
            }
        } else {
            $image = @imagecreatefromstring((string) file_get_contents($source));
            if ($image === false) {
                throw new RuntimeException('Não foi possível abrir a imagem.');
            }
            $image = $this->orient($image, $source, $info['mime']);
            [$width, $height] = [imagesx($image), imagesy($image)];
            // reduz pelo lado maior, sem cortar: vale para foto deitada, em pé ou panorâmica
            $max = (int) config('portal.image_max', 2400);
            $main = max($width, $height) > $max ? $this->resize($image, (int) round($width * $max / max($width, $height))) : $image;
            $this->save($main, $absolute, $ext);
            [$width, $height] = [imagesx($main), imagesy($main)];

            foreach (config('portal.image_sizes') as $size => $target) {
                if (! function_exists('imagewebp')) {
                    break;
                }
                $variant = imagesx($main) > $target ? $this->resize($main, (int) $target) : $main;
                $variantPath = public_path('uploads/'.$dir.'/'.$name.'-'.$size.'.webp');
                imagewebp($variant, $variantPath, 82);
                $sizes[$size] = $dir.'/'.$name.'-'.$size.'.webp';
            }
        }

        return Media::create([
            'user_id' => $user?->id,
            'path' => $relative,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime' => $info['mime'],
            'size' => (int) filesize($absolute),
            'width' => $width,
            'height' => $height,
            'sizes' => $sizes,
            'alt' => $alt,
            'credit' => $credit,
        ]);
    }

    public function delete(Media $media): void
    {
        $files = array_merge([$media->path], array_values((array) $media->sizes));
        foreach ($files as $f) {
            $path = public_path('uploads/'.ltrim((string) $f, '/'));
            if (is_file($path) && str_starts_with(realpath($path) ?: '', realpath(public_path('uploads')) ?: '/nada')) {
                @unlink($path);
            }
        }
        $media->delete();
    }

    /**
     * Converte formatos que o navegador não mostra (ou que o GD não grava) para JPG/PNG.
     *
     * @return array{0: string, 1: array<int|string, mixed>}
     */
    private function convert(string $path, string $mime): array
    {
        $out = tempnam(sys_get_temp_dir(), 'img');
        $image = false;
        if (in_array($mime, self::CONVERT, true)) {
            $image = @imagecreatefromstring((string) file_get_contents($path));
        }
        if ($image instanceof \GdImage) {
            $alpha = $mime !== 'image/bmp' && $mime !== 'image/x-ms-bmp';
            $alpha ? imagepng($image, $out.'.png') : imagejpeg($image, $out.'.jpg', 92);
            @unlink($out);
            $out .= $alpha ? '.png' : '.jpg';
        } elseif (in_array($mime, self::IMAGICK, true) || in_array($mime, self::CONVERT, true)) {
            if (! class_exists(\Imagick::class)) {
                @unlink($out);
                throw new RuntimeException(str_contains($mime, 'hei')
                    ? 'Este servidor ainda não lê fotos HEIC do iPhone (falta a extensão Imagick). Envie pelo navegador do celular — ele já converte para JPG — ou, no iPhone, use Ajustes › Câmera › Formatos › Mais compatível.'
                    : 'Este servidor não lê este formato de imagem (falta a extensão Imagick). Envie em JPG, PNG ou WebP.');
            }
            try {
                $im = new \Imagick($path);
                $im->setIteratorIndex(0);
                if (method_exists($im, 'autoOrient')) {
                    $im->autoOrient();
                }
                $im->setImageFormat('jpeg');
                $im->setImageCompressionQuality(92);
                $im->writeImage('jpeg:'.$out.'.jpg');
                $im->clear();
                @unlink($out);
                $out .= '.jpg';
            } catch (\Throwable $e) {
                @unlink($out);
                throw new RuntimeException('Não foi possível abrir a imagem: '.$e->getMessage());
            }
        } else {
            @unlink($out);
            throw new RuntimeException('O arquivo enviado não é uma imagem (aceitos: JPG, PNG, WebP, GIF, BMP, AVIF, HEIC e TIFF) nem um vídeo (MP4, WebM ou MOV).');
        }
        $info = @getimagesize($out);
        if ($info === false || ! isset(self::MIMES[$info['mime']])) {
            @unlink($out);
            throw new RuntimeException('Não foi possível converter a imagem.');
        }

        return [$out, $info];
    }

    /** Grava um vídeo (MP4, WebM, MOV) na biblioteca. */
    public function storeVideo(UploadedFile $file, ?User $user = null, ?string $alt = null, ?string $credit = null, string $folder = 'videos'): Media
    {
        $mime = self::sniff($file->getRealPath());
        if (! isset(self::VIDEO_MIMES[$mime])) {
            throw new RuntimeException('O arquivo não é um vídeo MP4, WebM ou MOV.');
        }
        $maxMb = (int) config('portal.video_max_mb', 300);
        if ($file->getSize() > $maxMb * 1024 * 1024) {
            throw new RuntimeException("O vídeo passa de {$maxMb} MB. Comprima o vídeo ou publique no YouTube e use o link.");
        }
        $ext = self::VIDEO_MIMES[$mime];
        $dir = trim($folder.'/'.now()->format('Y/m'), '/');
        $base = Str::slug(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 50, '')) ?: 'video';
        $name = $base.'-'.Str::lower(Str::random(6));
        $relative = $dir.'/'.$name.'.'.$ext;
        $absolute = public_path('uploads/'.$relative);
        @mkdir(dirname($absolute), 0755, true);
        if (! @copy($file->getRealPath(), $absolute)) {
            throw new RuntimeException('Não foi possível gravar o vídeo (espaço em disco?).');
        }
        [$width, $height, $sizes] = $this->poster($absolute, $dir, $name);

        return Media::create([
            'user_id' => $user?->id,
            'path' => $relative,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime' => $mime === 'video/x-m4v' ? 'video/mp4' : $mime,
            'size' => (int) filesize($absolute),
            'width' => $width,
            'height' => $height,
            'sizes' => $sizes,
            'alt' => $alt,
            'credit' => $credit,
        ]);
    }

    /**
     * Tira a capa (pôster) do vídeo com o ffmpeg, quando o servidor tem.
     *
     * @return array{0: ?int, 1: ?int, 2: array<string, string>}
     */
    private function poster(string $video, string $dir, string $name): array
    {
        if (! function_exists('proc_open') || ! ($ffmpeg = self::ffmpeg())) {
            return [null, null, []];
        }
        $jpg = tempnam(sys_get_temp_dir(), 'pst').'.jpg';
        $cmd = [$ffmpeg, '-y', '-loglevel', 'error', '-ss', '1', '-i', $video, '-frames:v', '1', '-q:v', '3', $jpg];
        $p = @proc_open($cmd, [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($p)) {
            return [null, null, []];
        }
        stream_get_contents($pipes[1]);
        stream_get_contents($pipes[2]);
        proc_close($p);
        $image = is_file($jpg) && filesize($jpg) > 0 ? @imagecreatefromjpeg($jpg) : false;
        @unlink($jpg);
        if (! $image) {
            return [null, null, []];
        }
        $w = imagesx($image);
        $h = imagesy($image);
        $sizes = [];
        foreach (config('portal.image_sizes') as $size => $target) {
            $variant = $w > $target ? $this->resize($image, (int) $target) : $image;
            imagewebp($variant, public_path('uploads/'.$dir.'/'.$name.'-'.$size.'.webp'), 80);
            $sizes[$size] = $dir.'/'.$name.'-'.$size.'.webp';
        }

        return [$w, $h, $sizes];
    }

    public static function ffmpeg(): ?string
    {
        foreach ([(string) config('portal.ffmpeg'), '/usr/bin/ffmpeg', '/usr/local/bin/ffmpeg', '/opt/homebrew/bin/ffmpeg'] as $bin) {
            if ($bin !== '' && @is_executable($bin)) {
                return $bin;
            }
        }

        return null;
    }

    private function resize(\GdImage $image, int $width): \GdImage
    {
        $ratio = imagesy($image) / max(1, imagesx($image));
        $height = max(1, (int) round($width * $ratio));
        $out = imagecreatetruecolor($width, $height);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopyresampled($out, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $out;
    }

    private function save(\GdImage $image, string $path, string $ext): void
    {
        $ok = match ($ext) {
            'jpg' => imagejpeg($image, $path, 85),
            'png' => imagepng($image, $path, 7),
            'webp' => imagewebp($image, $path, 85),
        };
        if (! $ok) {
            throw new RuntimeException('Não foi possível gravar a imagem.');
        }
    }

    /** Fotos de celular vêm deitadas: gira conforme o EXIF. */
    private function orient(\GdImage $image, string $path, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $image;
        }
        $exif = @exif_read_data($path);
        $angle = match ((int) ($exif['Orientation'] ?? 1)) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        return $angle !== 0 ? (imagerotate($image, $angle, 0) ?: $image) : $image;
    }
}
