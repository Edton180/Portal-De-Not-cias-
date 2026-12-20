<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Conteúdo inicial de toda instalação (editorias, páginas, menus e a página inicial). */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DefaultContentSeeder::class);
    }
}
