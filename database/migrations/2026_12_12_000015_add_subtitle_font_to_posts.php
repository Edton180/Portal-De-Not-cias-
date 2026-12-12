<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Fonte e tamanho da linha fina (subtítulo) por matéria; vazio = padrão do site. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->string('sub_font_family', 30)->nullable();
            $table->unsignedTinyInteger('sub_font_size')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table): void {
            $table->dropColumn(['sub_font_family', 'sub_font_size']);
        });
    }
};
