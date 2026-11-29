<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Policies;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;

/** Repórteres e colunistas só mexem nas próprias notícias e só enquanto não foram publicadas. */
class PostPolicy
{
    public function update(User $user, Post $post): bool
    {
        if ($user->hasPermission('posts.edit_all')) {
            return true;
        }

        return $user->hasPermission('posts.create')
            && $post->user_id === $user->id
            && in_array($post->status, [PostStatus::Draft, PostStatus::Review], true);
    }

    public function delete(User $user, Post $post): bool
    {
        if ($user->hasPermission('posts.delete')) {
            return true;
        }

        return $post->user_id === $user->id && $post->status === PostStatus::Draft;
    }

    public function publish(User $user): bool
    {
        return $user->hasPermission('posts.publish');
    }
}
