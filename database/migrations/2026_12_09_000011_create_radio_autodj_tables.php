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

/** Rádio própria (AutoDJ): biblioteca de músicas, listas de reprodução e a ordem das faixas em cada lista. Só cria tabelas novas; não mexe em nada que já existe. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('radio_tracks', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->string('artist', 120)->nullable();
            $table->string('file', 120);
            $table->string('original_name', 200)->nullable();
            $table->unsignedInteger('duration')->default(0);
            $table->unsignedBigInteger('size')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        Schema::create('radio_playlists', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->boolean('shuffle')->default(false);
            $table->timestamps();
        });
        Schema::create('radio_playlist_track', function (Blueprint $table) {
            $table->id();
            $table->foreignId('radio_playlist_id')->constrained('radio_playlists')->cascadeOnDelete();
            $table->foreignId('radio_track_id')->constrained('radio_tracks')->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->unique(['radio_playlist_id', 'radio_track_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('radio_playlist_track');
        Schema::dropIfExists('radio_playlists');
        Schema::dropIfExists('radio_tracks');
    }
};
