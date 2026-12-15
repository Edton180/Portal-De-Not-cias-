<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use App\Support\PaginasObrigatorias;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Editoria sem anúncios (conteúdo restrito) e páginas institucionais completas exigidas pelo Google AdSense. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('categories', 'no_ads')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->boolean('no_ads')->default(false);
            });
        }
        if (Schema::hasTable('pages')) {
            PaginasObrigatorias::garantir();
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('categories', 'no_ads')) {
            Schema::table('categories', function (Blueprint $table): void {
                $table->dropColumn('no_ads');
            });
        }
    }
};
