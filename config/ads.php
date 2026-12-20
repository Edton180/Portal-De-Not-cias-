<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

/*
 * Posições de anúncio do site. Cada posição aparece em um ponto fixo das telas e aceita qualquer tipo
 * de anúncio: banner próprio (imagem + link), Google AdSense, Google Ad Manager ou código de outra rede
 * (Taboola, Outbrain, MGID, Prebid, afiliados...). Quando há mais de um anúncio ativo na mesma posição,
 * o sistema sorteia um pelo peso de cada anúncio.
 *
 * "sizes" é só a recomendação mostrada no painel (largura x altura em pixels, padrão IAB).
 */

return [

    'positions' => [
        'header_top' => [
            'label' => 'Topo do site (logo abaixo do nome do site e do menu)',
            'sizes' => '970x90, 728x90 ou 970x250 (super banner / billboard)',
        ],
        'header_side' => [
            'label' => 'Cabeçalho, ao lado do logo',
            'sizes' => '728x90 (leaderboard)',
        ],
        'home_after_headline' => [
            'label' => 'Página inicial: abaixo das manchetes',
            'sizes' => '970x250 ou 728x90',
        ],
        'home_between_sections' => [
            'label' => 'Página inicial: entre as editorias',
            'sizes' => '970x90 ou 728x90 (aparece a cada duas editorias)',
        ],
        'sidebar_top' => [
            'label' => 'Coluna lateral: topo',
            'sizes' => '300x250 (retângulo médio)',
        ],
        'sidebar_sticky' => [
            'label' => 'Coluna lateral: fixo ao rolar',
            'sizes' => '300x600 (meia página) ou 300x250',
        ],
        'article_before' => [
            'label' => 'Notícia: antes do texto',
            'sizes' => '728x90 ou 336x280',
        ],
        'article_carousel' => [
            'label' => 'Notícia: carrossel de banners abaixo da foto',
            'sizes' => '728x90 ou 970x250 (passa todos os banners da posição)',
        ],
        'article_inside' => [
            'label' => 'Notícia: dentro do texto (entre parágrafos)',
            'sizes' => '336x280 ou 300x250; o parágrafo é definido em Configurações › Anúncios',
        ],
        'article_after' => [
            'label' => 'Notícia: depois do texto',
            'sizes' => '728x90, 300x250 ou recomendação de conteúdo (Taboola, Outbrain...)',
        ],
        'article_top' => [
            'label' => 'Notícia: logo abaixo do título',
            'sizes' => '728x90, 336x280 ou 300x250',
        ],
        'article_related' => [
            'label' => 'Notícia: antes de "Veja também"',
            'sizes' => '728x90, 970x90 ou nativo',
        ],
        'sidebar_bottom' => [
            'label' => 'Coluna lateral: final',
            'sizes' => '300x250 (retângulo médio)',
        ],
        'list_bottom' => [
            'label' => 'Editoria, tag, busca e autor: final da lista',
            'sizes' => '728x90 ou 970x90',
        ],
        'footer_bottom' => [
            'label' => 'Rodapé: acima dos direitos reservados',
            'sizes' => '970x90 ou 728x90',
        ],
        'list_top' => [
            'label' => 'Editoria, tag, busca e autor: topo da lista',
            'sizes' => '728x90',
        ],
        'list_inside' => [
            'label' => 'Listas: no meio das notícias',
            'sizes' => '728x90 ou nativo (aparece depois da sexta notícia)',
        ],
        'footer_top' => [
            'label' => 'Rodapé: acima do rodapé',
            'sizes' => '970x90 ou 728x90',
        ],
        'rail_left' => [
            'label' => 'Lateral fixa esquerda (telas largas)',
            'sizes' => '160x600 ou 300x600 (fica parado ao rolar, só em monitores grandes)',
        ],
        'rail_right' => [
            'label' => 'Lateral fixa direita (telas largas)',
            'sizes' => '160x600 ou 300x600 (fica parado ao rolar, só em monitores grandes)',
        ],
        'home_carousel' => [
            'label' => 'Página inicial: carrossel de banners',
            'sizes' => '1200x300 ou 970x250 (use o modo carrossel para passar todos)',
        ],
        'mobile_sticky' => [
            'label' => 'Celular: faixa fixa embaixo da tela',
            'sizes' => '320x50 ou 320x100 (o leitor pode fechar)',
        ],
        'auto_google' => [
            'label' => 'Anúncios automáticos do Google (o Google escolhe os lugares)',
            'sizes' => 'Sem tamanho: o Google decide onde e quanto mostrar. Use junto com o tipo "Anúncios automáticos".',
        ],
        'popup' => [
            'label' => 'Janela sobre o site (interstitial)',
            'sizes' => '300x250, 336x280 ou 600x400 (aparece uma vez a cada X horas por leitor)',
        ],
    ],

    // Modos de exibição de cada posição (Anúncios › Posições).
    'modes' => [
        'rotate' => 'Rodízio: um anúncio por vez, sorteado pelo peso',
        'carousel' => 'Carrossel: todos os anúncios da posição, passando sozinhos',
        'stack' => 'Todos empilhados (um embaixo do outro)',
    ],

    'types' => [
        'image' => 'Banner próprio (imagem com link)',
        'video' => 'Vídeo próprio (MP4 com link, toca sem som)',
        'auto' => 'Google AdSense: anúncios automáticos (Auto ads)',
        'adsense' => 'Google AdSense (bloco de anúncio)',
        'admanager' => 'Google Ad Manager (GPT)',
        'html' => 'Código de outra rede ou HTML livre',
    ],

    'devices' => [
        'all' => 'Computador e celular',
        'desktop' => 'Só computador e tablet',
        'mobile' => 'Só celular',
    ],

    'adsense_formats' => [
        'auto' => 'Automático (responsivo)',
        'rectangle' => 'Retângulo',
        'horizontal' => 'Horizontal',
        'vertical' => 'Vertical',
        'fluid' => 'In-article (dentro do texto)',
        'infeed' => 'In-feed (nas listas; precisa da chave de layout)',
        'autorelaxed' => 'Conteúdo relacionado (multiplex)',
        'fixed' => 'Tamanho fixo (usa largura × altura abaixo)',
    ],
];
