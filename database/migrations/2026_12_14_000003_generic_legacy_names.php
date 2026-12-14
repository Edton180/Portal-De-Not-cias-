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
 * Nomes genéricos do importador do sistema antigo: a referência guardada em cada matéria importada passa a
 * começar com "antigo:" (os links antigos continuam levando à matéria certa) e os banners trazidos do site
 * antigo passam a se chamar "Site antigo – NOME". Só mexe em linhas criadas por esse importador e não apaga nada.
 */
return new class extends Migration
{
    public function up(): void
    {
        // o importador do sistema antigo era o único que gravava "prefixo:número" em legacy_ref
        DB::table('posts')->whereNotNull('legacy_ref')->where('legacy_ref', 'not like', 'antigo:%')->orderBy('id')
            ->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    if (preg_match('/^[a-z0-9_]+:(\d+)$/i', (string) $row->legacy_ref, $m)) {
                        DB::table('posts')->where('id', $row->id)->update(['legacy_ref' => 'antigo:'.$m[1]]);
                    }
                }
            });

        // banners criados pelo importador tinham o nome "<site> antigo – POSICAO_N"
        DB::table('ads')->where('name', 'like', '% antigo – %')->where('name', 'not like', 'Site antigo – %')->orderBy('id')
            ->chunkById(200, function ($rows): void {
                foreach ($rows as $row) {
                    if (preg_match('/^.{1,60}? antigo – (.+)$/u', (string) $row->name, $m)) {
                        DB::table('ads')->where('id', $row->id)->update(['name' => 'Site antigo – '.$m[1]]);
                    }
                }
            });
    }

    public function down(): void
    {
        // renomeação de rótulos: não há o que desfazer
    }
};
