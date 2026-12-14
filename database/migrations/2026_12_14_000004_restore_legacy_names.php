<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Devolve os nomes originais do importador do sistema antigo, caso a versão 1.9.24 já tenha sido instalada
 * (ela trocava "portalhs:N" por "antigo:N" nas matérias importadas e o nome dos banners). Não apaga nada e,
 * se nada foi trocado, não faz nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('posts')->where('legacy_ref', 'like', 'antigo:%')->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('posts')->where('id', $row->id)->update(['legacy_ref' => 'portalhs:'.substr((string) $row->legacy_ref, 7)]);
                }
            });

        DB::table('ads')->where('name', 'like', 'Site antigo – %')->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('ads')->where('id', $row->id)->update(['name' => 'Portal HS antigo – '.substr((string) $row->name, strlen('Site antigo – '))]);
                }
            });
    }

    public function down(): void
    {
        // renomeação de rótulos: não há o que desfazer
    }
};
