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

/** Versão 1.1: histórico do monitoramento do servidor e fontes de importação automática. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('server_metrics', function (Blueprint $table) {
            $table->id();
            $table->float('disk_pct')->nullable();
            $table->unsignedBigInteger('disk_free')->nullable();
            $table->float('ram_pct')->nullable();
            $table->float('load1')->nullable();
            $table->unsignedBigInteger('db_bytes')->nullable();
            $table->unsignedBigInteger('uploads_bytes')->nullable();
            $table->timestamp('created_at')->nullable()->index();
        });

        Schema::create('import_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('type', 20)->default('rss'); // rss, wordpress, sitemap
            $table->string('url', 1000);
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20)->default('draft');
            $table->unsignedSmallInteger('frequency')->default(60); // minutos
            $table->unsignedSmallInteger('max_per_run')->default(10);
            $table->boolean('full_text')->default(true);
            $table->boolean('download_images')->default(true);
            $table->boolean('credit_source')->default(true);
            $table->boolean('keep_date')->default(false);
            $table->string('credit_name', 150)->nullable();
            $table->string('include_words', 500)->nullable();
            $table->string('exclude_words', 500)->nullable();
            $table->string('remove_selectors', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->string('last_status', 500)->nullable();
            $table->unsignedInteger('last_count')->default(0);
            $table->unsignedInteger('total_imported')->default(0);
            $table->timestamps();
        });

        Schema::table('posts', function (Blueprint $table) {
            $table->unsignedBigInteger('import_source_id')->nullable()->index();
        });
        // links de origem de portais grandes passam de 255 caracteres
        Schema::table('posts', function (Blueprint $table) {
            $table->string('source_url', 1000)->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropIndex(['import_source_id']);
            $table->dropColumn('import_source_id');
        });
        Schema::dropIfExists('import_sources');
        Schema::dropIfExists('server_metrics');
    }
};
