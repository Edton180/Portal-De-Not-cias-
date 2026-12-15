<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fonte e tamanho do texto por matéria, e transparência da etiqueta de crédito da capa. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->string('font_family', 20)->nullable();
            $table->unsignedTinyInteger('font_size')->nullable();
            $table->unsignedTinyInteger('cover_credit_opacity')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn(['font_family', 'font_size', 'cover_credit_opacity']);
        });
    }
};
