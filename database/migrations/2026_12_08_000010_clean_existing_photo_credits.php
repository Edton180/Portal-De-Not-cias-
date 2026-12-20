<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use App\Support\CreditCleaner;
use Illuminate\Database\Migrations\Migration;

/** Matérias já importadas: o crédito passa a mostrar só o nome ("Crédito: X" vira "X"). Só mexe no texto do crédito. */
return new class extends Migration
{
    public function up(): void
    {
        CreditCleaner::run();
    }

    public function down(): void {}
};
