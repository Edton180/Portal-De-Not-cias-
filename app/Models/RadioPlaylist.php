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
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class RadioPlaylist extends Model
{
    protected $fillable = ['name', 'shuffle'];

    protected function casts(): array
    {
        return ['shuffle' => 'boolean'];
    }

    public function tracks(): BelongsToMany
    {
        return $this->belongsToMany(RadioTrack::class, 'radio_playlist_track', 'radio_playlist_id', 'radio_track_id')->withPivot('position')->orderBy('radio_playlist_track.position')->orderBy('radio_tracks.id');
    }
}
