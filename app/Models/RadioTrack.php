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

class RadioTrack extends Model
{
    public const DIR = 'uploads/radio';

    protected $fillable = ['title', 'artist', 'file', 'original_name', 'duration', 'size', 'active'];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'duration' => 'integer', 'size' => 'integer'];
    }

    public function url(): string
    {
        return asset(self::DIR.'/'.$this->file);
    }

    public function path(): string
    {
        return public_path(self::DIR.'/'.$this->file);
    }

    public function label(): string
    {
        return ($this->artist ? $this->artist.' — ' : '').$this->title;
    }

    public function durationLabel(): string
    {
        return sprintf('%d:%02d', intdiv($this->duration, 60), $this->duration % 60);
    }
}
