<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

return [
    // confere no YouTube se um link é um Short (vídeo em pé) para não cortar o vídeo
    'youtube_probe' => (bool) env('PORTAL_YT_PROBE', true),
    'version' => '1.9.27',

    'author' => [
        'name' => 'Edton Braz',
        'url' => 'https://www.linkedin.com/in/edton-braz-8b61732a0',
    ],

    // Tamanho máximo das imagens enviadas (KB).
    'upload_max_kb' => (int) env('UPLOAD_MAX_KB', 30720),

    // Fotos: o lado maior é reduzido para este tamanho (em pixels), sem cortar. Vídeos: limite em MB.
    // Atualizações pelo painel: repositório no GitHub (dono/nome) e token de leitura (repositório privado).
    // Cloudflare / proxy reverso: "*" ou lista de IPs separados por vírgula
    'trusted_proxies' => env('TRUSTED_PROXIES'),

    'update_repo' => env('UPDATE_REPO', 'Edton180/Portal-De-Not-cias-'),
    'update_token' => env('UPDATE_TOKEN'),

    'image_max' => (int) env('IMAGE_MAX', 2400),
    'video_max_mb' => (int) env('VIDEO_MAX_MB', 300),
    'ffmpeg' => env('FFMPEG_PATH', ''),

    // Tentativas de login antes do bloqueio temporário (por e-mail + IP).
    'login_attempts' => (int) env('LOGIN_ATTEMPTS', 5),

    // Larguras geradas para cada imagem enviada (em pixels). O original é reduzido para "large".
    'image_sizes' => [
        'thumb' => 400,
        'medium' => 800,
        'large' => 1600,
    ],

    // Quantas notícias por página nas listas do site.
    'per_page' => 18,

    // Robôs conhecidos não contam visualização de notícia nem impressão de anúncio.
    'bot_pattern' => '/bot|crawl|spider|slurp|facebookexternalhit|whatsapp|telegram|preview|lighthouse|headless|curl|wget|python|monitor/i',
];
