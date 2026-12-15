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

class NewsTip extends Model
{
    public const STATUSES = [
        'new' => 'Nova',
        'reviewing' => 'Em apuração',
        'used' => 'Virou notícia',
        'discarded' => 'Descartada',
    ];

    protected $fillable = ['name', 'email', 'phone', 'title', 'message', 'location', 'attachment_path', 'attachment_name', 'status', 'allow_name'];

    protected function casts(): array
    {
        return ['allow_name' => 'boolean'];
    }
}
