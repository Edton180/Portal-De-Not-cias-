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
 * Recebe as imagens do portal. Cada imagem é aberta e gravada de novo pelo GD (o que descarta qualquer
 * conteúdo escondido no arquivo), reduzida para no máximo 1600 px e acompanhada de versões WebP
 * menores para as listas e o celular. GIFs animados (comuns em banners) são mantidos como vieram,
 * depois de conferidos.
 */
final class MediaService
{
    public const MIMES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];

    public function store(UploadedFile $file, ?User $user = null, ?string $alt = null, ?string $credit = null, string $folder = ''): Media
    {
        $info = @getimagesize($file->getRealPath());
        if ($info === false || ! isset(self::MIMES[$info['mime']])) {
            throw new RuntimeException('O arquivo enviado não é uma imagem JPG, PNG, WebP ou GIF.');
        }
        [$width, $height] = $info;
        if ($width > 12000 || $height > 12000) {
            throw new RuntimeException('A imagem é grande demais (máximo de 12.000 pixels de lado).');
        }

        $ext = self::MIMES[$info['mime']];
        $dir = trim(($folder !== '' ? $folder.'/' : '').now()->format('Y/m'), '/');
        $base = Str::slug(Str::limit(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME), 50, '')) ?: 'imagem';
        $name = $base.'-'.Str::lower(Str::random(6));
        $relative = $dir.'/'.$name.'.'.$ext;
        $absolute = public_path('uploads/'.$relative);
        @mkdir(dirname($absolute), 0755, true);

        $sizes = [];
        if ($ext === 'gif') {
            if (! copy($file->getRealPath(), $absolute)) {
                throw new RuntimeException('Não foi possível gravar a imagem.');
            }
        } else {
            $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
            if ($image === false) {
                throw new RuntimeException('Não foi possível abrir a imagem.');
            }
            $image = $this->orient($image, $file->getRealPath(), $info['mime']);
            [$width, $height] = [imagesx($image), imagesy($image)];
            $max = (int) config('portal.image_sizes.large', 1600);
            $main = $width > $max ? $this->resize($image, $max) : $image;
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
