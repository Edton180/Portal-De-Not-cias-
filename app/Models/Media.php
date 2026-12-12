<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Media extends Model
{
    protected $table = 'media';

    protected $fillable = ['user_id', 'path', 'original_name', 'mime', 'size', 'width', 'height', 'sizes', 'alt', 'credit'];

    protected function casts(): array
    {
        return ['sizes' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function url(string $size = 'large'): string
    {
        if ($this->isVideo()) {
            return (string) media_url($this->path, 'original');
        }

        return (string) media_url($this->path, $size);
    }

    public function isVideo(): bool
    {
        return str_starts_with((string) $this->mime, 'video/');
    }

    /** Capa do vídeo (gerada pelo ffmpeg), quando existe. */
    public function posterUrl(string $size = 'large'): ?string
    {
        $variant = preg_replace('/\.[a-z0-9]+$/i', '', (string) $this->path).'-'.$size.'.webp';

        return is_file(public_path('uploads/'.$variant)) ? asset('uploads/'.$variant) : null;
    }
}
