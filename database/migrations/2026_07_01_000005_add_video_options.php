<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Versão 1.2: anúncio em vídeo e vídeo da matéria que abre na rede social. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->string('video_path')->nullable();
        });
        Schema::table('posts', function (Blueprint $table) {
            // false = o vídeo toca no site; true = mostra a imagem com "play" e abre na rede social
            $table->boolean('video_link_out')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('ads', function (Blueprint $table) {
            $table->dropColumn('video_path');
        });
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn('video_link_out');
        });
    }
};
