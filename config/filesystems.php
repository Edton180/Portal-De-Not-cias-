<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

return [

    'default' => env('FILESYSTEM_DISK', 'local'),

    'disks' => [

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        // Imagens do portal (capas, banners, logos): ficam em public/uploads e são entregues direto
        // pelo servidor web, sem passar pelo PHP. Toda imagem é reprocessada pelo GD antes de ser gravada,
        // e o .htaccess da pasta impede a execução de scripts.
        'uploads' => [
            'driver' => 'local',
            'root' => public_path('uploads'),
            'url' => '/uploads',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // Anexos das sugestões de pauta enviadas pelos leitores: fora da pasta pública.
        'tips' => [
            'driver' => 'local',
            'root' => storage_path('app/private/sugestoes'),
            'throw' => false,
            'report' => false,
        ],

    ],

    'links' => [],

];
