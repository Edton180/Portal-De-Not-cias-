<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Enums;

/**
 * Perfis da redação. Cada perfil tem um conjunto fixo de permissões, conferido no servidor
 * em todas as ações (middleware "can.do" e Policies).
 */
enum Role: string
{
    case SuperAdmin = 'superadmin';
    case Admin = 'admin';
    case Editor = 'editor';
    case Reporter = 'reporter';
    case Columnist = 'columnist';
    case Moderator = 'moderator';
    case Commercial = 'commercial';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super admin',
            self::Admin => 'Dono / Administrador',
            self::Editor => 'Editor',
            self::Reporter => 'Repórter',
            self::Columnist => 'Colunista',
            self::Moderator => 'Moderador',
            self::Commercial => 'Comercial (anúncios)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Dono do sistema: tudo, inclusive códigos extras, servidor e outros administradores. Não pode ser excluído.',
            self::Admin => 'Dono do portal: usuários, configurações, temas, página inicial, anúncios e todo o conteúdo.',
            self::Editor => 'Edita e publica qualquer notícia, cuida de editorias, páginas, menus, comentários e newsletter.',
            self::Reporter => 'Escreve, publica e edita as próprias notícias.',
            self::Columnist => 'Escreve artigos de opinião e envia para revisão. Só edita os próprios.',
            self::Moderator => 'Modera comentários e lê mensagens de contato e sugestões de pauta.',
            self::Commercial => 'Cuida dos anúncios, anunciantes e relatórios de publicidade.',
        };
    }

    /**
     * Acessos do perfil: os escolhidos pelo super admin em Usuários e acessos, ou os de fábrica.
     * O super admin sempre tem tudo, e "Sistema" é só dele.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        if ($this === self::SuperAdmin) {
            return array_keys(self::catalog());
        }
        $custom = (array) (setting('roles.permissions', []) ?: []);
        $list = isset($custom[$this->value]) && is_array($custom[$this->value]) ? $custom[$this->value] : $this->defaults();

        return self::clean($list);
    }

    /**
     * Tira o que não existe e o acesso exclusivo do super admin.
     *
     * @param  array<mixed>  $list
     * @return list<string>
     */
    public static function clean(array $list): array
    {
        return array_values(array_intersect(array_keys(self::catalog()), array_diff(array_map('strval', $list), ['system.manage'])));
    }

    /** @return list<string> */
    public function defaults(): array
    {
        return match ($this) {
            self::SuperAdmin => array_keys(self::catalog()),
            self::Admin => array_values(array_diff(array_keys(self::catalog()), ['system.manage'])),
            self::Editor => [
                'posts.create', 'posts.edit_all', 'posts.publish', 'posts.delete',
                'categories.manage', 'tags.manage', 'media.manage', 'comments.moderate',
                'pages.manage', 'menus.manage', 'home.manage', 'newsletter.manage', 'messages.manage', 'activity.view',
            ],
            self::Reporter => ['posts.create', 'posts.publish', 'media.manage'],
            self::Columnist => ['posts.create', 'media.manage'],
            self::Moderator => ['comments.moderate', 'messages.manage'],
            self::Commercial => ['ads.manage', 'media.manage'],
        };
    }

    public function can(string $permission): bool
    {
        return in_array($permission, $this->permissions(), true);
    }

    /** @return array<string, string> */
    public static function catalog(): array
    {
        return [
            'posts.create' => 'Escrever notícias',
            'posts.edit_all' => 'Editar notícias de qualquer autor',
            'posts.publish' => 'Publicar e agendar notícias',
            'posts.delete' => 'Excluir notícias',
            'categories.manage' => 'Editorias',
            'tags.manage' => 'Tags',
            'media.manage' => 'Biblioteca de imagens',
            'comments.moderate' => 'Moderar comentários',
            'pages.manage' => 'Páginas institucionais',
            'menus.manage' => 'Menus',
            'home.manage' => 'Organizar a página inicial',
            'newsletter.manage' => 'Newsletter',
            'messages.manage' => 'Contatos e sugestões de pauta',
            'ads.manage' => 'Anúncios e anunciantes',
            'radio.manage' => 'Rádio: músicas, listas e programação',
            'themes.manage' => 'Temas e aparência',
            'settings.manage' => 'Configurações',
            'users.manage' => 'Usuários',
            'activity.view' => 'Registro de atividades',
            'backups.manage' => 'Backups: criar, baixar e restaurar',
            'system.manage' => 'Sistema: códigos extras e servidor (só super admin)',
        ];
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $role) {
            $out[$role->value] = $role->label();
        }

        return $out;
    }
}
