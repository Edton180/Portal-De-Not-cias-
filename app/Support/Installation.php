<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

/** O portal está instalado quando o instalador grava storage/app/installed.json. */
final class Installation
{
    public static function marker(): string
    {
        return storage_path('app/installed.json');
    }

    public static function isComplete(): bool
    {
        if (app()->runningUnitTests()) {
            return ! (bool) config('portal.testing_not_installed', false);
        }

        return is_file(self::marker());
    }

    public static function markComplete(): void
    {
        file_put_contents(self::marker(), json_encode(['installed_at' => now()->toIso8601String(), 'version' => config('portal.version')]));
    }
}
