<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Throwable;

/** Conta a leitura da notícia uma vez por sessão do leitor, sem contar robôs. */
final class ViewCounter
{
    public function hit(Post $post): void
    {
        if (is_bot_request() || auth()->check()) {
            return;
        }
        $seen = (array) session('seen_posts', []);
        if (in_array($post->id, $seen, true)) {
            return;
        }
        $seen[] = $post->id;
        session(['seen_posts' => array_slice($seen, -200)]);

        try {
            Post::withoutTimestamps(fn () => Post::whereKey($post->id)->increment('views'));
            DB::table('post_views_daily')->upsert(
                [['post_id' => $post->id, 'day' => now()->toDateString(), 'views' => 1]],
                ['post_id', 'day'],
                ['views' => DB::raw('views + 1')],
            );
        } catch (Throwable $e) {
            report($e);
        }
    }
}
