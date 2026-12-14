<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

/*
 * Temas do site público.
 *
 * Cada tema define as cores (variáveis CSS), as fontes, o estilo do cabeçalho e o formato da página
 * inicial. Tudo pode ser ajustado em Painel › Aparência › Temas sem mexer no código.
 *
 * Para quem programa: crie a pasta resources/themes/<chave>/views e copie para ela qualquer tela de
 * resources/views/site que quiser mudar. Com o tema ativo, a cópia da pasta do tema é usada no lugar
 * da original (veja docs/temas.md).
 *
 * Formatos da página inicial (home):
 *   classico  manchete grande, lista ao lado, destaques em grade e editorias em blocos
 *   revista   mosaico de 1 + 4 destaques com imagem grande, estilo revista
 *   jornal    três colunas com manchete central, estilo primeira página de jornal impresso
 *   compacto  listas densas com miniaturas, para portais com muito volume de notícias
 *
 * Estilos de cabeçalho:
 *   esquerda  logo à esquerda e anúncio ao lado
 *   central   logo centralizado com data, estilo jornal
 */

$sans = "Inter, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif";
$serif = "Georgia, 'Times New Roman', 'Noto Serif', serif";
$condensed = "'Roboto Condensed', 'Arial Narrow', 'Helvetica Neue', Arial, sans-serif";

return [

    'fonts' => [
        'sans' => ['label' => 'Sem serifa (moderna)', 'stack' => $sans],
        'serif' => ['label' => 'Serifada (jornal)', 'stack' => $serif],
        'georgia' => ['label' => 'Georgia (clássica de leitura)', 'stack' => "Georgia, 'Times New Roman', serif"],
        'humanista' => ['label' => 'Humanista (Verdana, fácil de ler)', 'stack' => "Verdana, Tahoma, 'Trebuchet MS', sans-serif"],
        'mono' => ['label' => 'Monoespaçada (máquina de escrever)', 'stack' => "'Courier New', Courier, monospace"],
        'condensed' => ['label' => 'Condensada (esportes)', 'stack' => $condensed],
        'system' => ['label' => 'Do sistema do leitor', 'stack' => 'system-ui, -apple-system, sans-serif'],
    ],

    'layouts' => [
        'classico' => 'Clássico: manchete grande com lista ao lado',
        'revista' => 'Revista: mosaico de destaques',
        'jornal' => 'Jornal: três colunas, estilo primeira página',
        'compacto' => 'Compacto: listas densas com miniaturas',
    ],

    'headers' => [
        'esquerda' => 'Logo à esquerda',
        'central' => 'Logo centralizado',
    ],

    'themes' => [

        'aurora' => [
            'name' => 'Aurora',
            'description' => 'Vermelho e branco, títulos fortes. O visual mais comum dos grandes portais.',
            'layout' => 'classico',
            'header' => 'esquerda',
            'font_heading' => 'sans',
            'font_body' => 'sans',
            'radius' => '6px',
            'colors' => [
                'primary' => '#c4170c',
                'primary_dark' => '#8f1008',
                'accent' => '#f2b705',
                'bg' => '#ffffff',
                'surface' => '#f5f5f5',
                'text' => '#1b1b1b',
                'muted' => '#666666',
                'border' => '#e3e3e3',
                'header_bg' => '#c4170c',
                'header_text' => '#ffffff',
                'nav_bg' => '#a31309',
                'nav_text' => '#ffffff',
                'footer_bg' => '#1b1b1b',
                'footer_text' => '#d6d6d6',
                'breaking_bg' => '#f2b705',
                'breaking_text' => '#1b1b1b',
            ],
        ],

        'gazeta' => [
            'name' => 'Gazeta',
            'description' => 'Preto e branco com fontes serifadas e logo centralizado, como um jornal impresso.',
            'layout' => 'jornal',
            'header' => 'central',
            'font_heading' => 'serif',
            'font_body' => 'serif',
            'radius' => '0px',
            'colors' => [
                'primary' => '#111111',
                'primary_dark' => '#000000',
                'accent' => '#b5121b',
                'bg' => '#fbfaf7',
                'surface' => '#f1efe9',
                'text' => '#111111',
                'muted' => '#5c5c5c',
                'border' => '#d9d5cc',
                'header_bg' => '#fbfaf7',
                'header_text' => '#111111',
                'nav_bg' => '#fbfaf7',
                'nav_text' => '#111111',
                'footer_bg' => '#111111',
                'footer_text' => '#cfcfcf',
                'breaking_bg' => '#b5121b',
                'breaking_text' => '#ffffff',
            ],
        ],

        'horizonte' => [
            'name' => 'Horizonte',
            'description' => 'Azul profundo, cartões arredondados e mosaico de destaques, estilo revista digital.',
            'layout' => 'revista',
            'header' => 'esquerda',
            'font_heading' => 'sans',
            'font_body' => 'sans',
            'radius' => '12px',
            'colors' => [
                'primary' => '#0b57d0',
                'primary_dark' => '#083b8f',
                'accent' => '#00a3a3',
                'bg' => '#f6f8fc',
                'surface' => '#ffffff',
                'text' => '#14213d',
                'muted' => '#5b6b84',
                'border' => '#dfe5f0',
                'header_bg' => '#ffffff',
                'header_text' => '#0b57d0',
                'nav_bg' => '#0b57d0',
                'nav_text' => '#ffffff',
                'footer_bg' => '#0d1b33',
                'footer_text' => '#c7d2e6',
                'breaking_bg' => '#e8f0fe',
                'breaking_text' => '#083b8f',
            ],
        ],

        'hs' => [
            'name' => 'Horizonte Azul',
            'description' => 'O Horizonte com a faixa azul: mesma paleta, com a faixa do nome do portal em azul e o anúncio do topo logo abaixo do menu.',
            'layout' => 'revista',
            'header' => 'esquerda',
            'font_heading' => 'sans',
            'font_body' => 'sans',
            'radius' => '12px',
            'colors' => [
                'primary' => '#0b57d0',
                'primary_dark' => '#083b8f',
                'accent' => '#00a3a3',
                'bg' => '#f6f8fc',
                'surface' => '#ffffff',
                'text' => '#14213d',
                'muted' => '#5b6b84',
                'border' => '#dfe5f0',
                'header_bg' => '#0b57d0',
                'header_text' => '#ffffff',
                'nav_bg' => '#0b57d0',
                'nav_text' => '#ffffff',
                'footer_bg' => '#0d1b33',
                'footer_text' => '#c7d2e6',
                'breaking_bg' => '#e8f0fe',
                'breaking_text' => '#083b8f',
            ],
        ],

        'noturno' => [
            'name' => 'Noturno',
            'description' => 'Fundo escuro, confortável para leitura à noite e para portais de tecnologia.',
            'layout' => 'revista',
            'header' => 'esquerda',
            'font_heading' => 'sans',
            'font_body' => 'sans',
            'radius' => '10px',
            'colors' => [
                'primary' => '#ff5a5f',
                'primary_dark' => '#d9363b',
                'accent' => '#7cdbd5',
                'bg' => '#0f1115',
                'surface' => '#181b22',
                'text' => '#e9ecf1',
                'muted' => '#9aa3b2',
                'border' => '#2a2f3a',
                'header_bg' => '#0f1115',
                'header_text' => '#ffffff',
                'nav_bg' => '#181b22',
                'nav_text' => '#e9ecf1',
                'footer_bg' => '#0a0c0f',
                'footer_text' => '#9aa3b2',
                'breaking_bg' => '#ff5a5f',
                'breaking_text' => '#ffffff',
            ],
        ],

        'amazonia' => [
            'name' => 'Amazônia',
            'description' => 'Verde floresta e amarelo, pensado para portais regionais do Norte do Brasil.',
            'layout' => 'classico',
            'header' => 'esquerda',
            'font_heading' => 'sans',
            'font_body' => 'sans',
            'radius' => '8px',
            'colors' => [
                'primary' => '#0f7a3e',
                'primary_dark' => '#0a5a2d',
                'accent' => '#f5b800',
                'bg' => '#ffffff',
                'surface' => '#f2f7f3',
                'text' => '#172119',
                'muted' => '#5d6b61',
                'border' => '#dce8df',
                'header_bg' => '#0f7a3e',
                'header_text' => '#ffffff',
                'nav_bg' => '#0a5a2d',
                'nav_text' => '#ffffff',
                'footer_bg' => '#0b2615',
                'footer_text' => '#cfe3d5',
                'breaking_bg' => '#f5b800',
                'breaking_text' => '#172119',
            ],
        ],

        'arena' => [
            'name' => 'Arena',
            'description' => 'Preto, laranja e fonte condensada. Bom para esportes, polícia e notícias rápidas.',
            'layout' => 'compacto',
            'header' => 'esquerda',
            'font_heading' => 'condensed',
            'font_body' => 'sans',
            'radius' => '4px',
            'colors' => [
                'primary' => '#ff6a00',
                'primary_dark' => '#cc5500',
                'accent' => '#00c2ff',
                'bg' => '#ffffff',
                'surface' => '#f4f4f4',
                'text' => '#141414',
                'muted' => '#616161',
                'border' => '#e2e2e2',
                'header_bg' => '#141414',
                'header_text' => '#ffffff',
                'nav_bg' => '#ff6a00',
                'nav_text' => '#ffffff',
                'footer_bg' => '#141414',
                'footer_text' => '#cccccc',
                'breaking_bg' => '#141414',
                'breaking_text' => '#ff6a00',
            ],
        ],

        'essencial' => [
            'name' => 'Essencial',
            'description' => 'Minimalista em tons de cinza, muito espaço em branco e foco total no texto.',
            'layout' => 'compacto',
            'header' => 'central',
            'font_heading' => 'serif',
            'font_body' => 'sans',
            'radius' => '0px',
            'colors' => [
                'primary' => '#333333',
                'primary_dark' => '#111111',
                'accent' => '#2a7de1',
                'bg' => '#ffffff',
                'surface' => '#fafafa',
                'text' => '#222222',
                'muted' => '#777777',
                'border' => '#ececec',
                'header_bg' => '#ffffff',
                'header_text' => '#222222',
                'nav_bg' => '#ffffff',
                'nav_text' => '#333333',
                'footer_bg' => '#fafafa',
                'footer_text' => '#555555',
                'breaking_bg' => '#222222',
                'breaking_text' => '#ffffff',
            ],
        ],

        'tribuna' => [
            'name' => 'Tribuna',
            'description' => 'Azul-marinho e dourado, sóbrio e institucional, para política e economia.',
            'layout' => 'jornal',
            'header' => 'central',
            'font_heading' => 'serif',
            'font_body' => 'sans',
            'radius' => '2px',
            'colors' => [
                'primary' => '#13294b',
                'primary_dark' => '#0a1830',
                'accent' => '#c9a227',
                'bg' => '#ffffff',
                'surface' => '#f4f6f9',
                'text' => '#1a2233',
                'muted' => '#5f6b7d',
                'border' => '#dde2ea',
                'header_bg' => '#13294b',
                'header_text' => '#ffffff',
                'nav_bg' => '#0a1830',
                'nav_text' => '#e9d79b',
                'footer_bg' => '#0a1830',
                'footer_text' => '#c3cbd8',
                'breaking_bg' => '#c9a227',
                'breaking_text' => '#13294b',
            ],
        ],

        'canopy' => [
            'name' => 'Copa Verde',
            'description' => 'Verde-floresta com detalhes em lima, cartões arredondados e títulos sobre a foto. Feito para portais regionais com rádio e TV ao vivo.',
            'layout' => 'revista',
            'header' => 'esquerda',
            'font_heading' => 'sans',
            'font_body' => 'sans',
            'radius' => '14px',
            'colors' => [
                'primary' => '#1f7a45',
                'primary_dark' => '#145a31',
                'accent' => '#b6e04a',
                'bg' => '#f4f7f4',
                'surface' => '#ffffff',
                'text' => '#14231b',
                'muted' => '#5d6f64',
                'border' => '#dbe5de',
                'header_bg' => '#ffffff',
                'header_text' => '#145a31',
                'nav_bg' => '#0d3b24',
                'nav_text' => '#ffffff',
                'footer_bg' => '#06251a',
                'footer_text' => '#c4dccd',
                'breaking_bg' => '#e6f4d0',
                'breaking_text' => '#145a31',
            ],
        ],

        'carajas' => [
            'name' => 'Carajás',
            'description' => 'Portal regional denso: data e logo no topo, barra de editorias escura, faixa "Em alta" e destaque principal. Inspirado na estrutura de portais regionais de notícias.',
            'layout' => 'classico',
            'header' => 'central',
            'font_heading' => 'condensed',
            'font_body' => 'sans',
            'radius' => '3px',
            'colors' => [
                'primary' => '#b3121b',
                'primary_dark' => '#7d0c12',
                'accent' => '#ffb700',
                'bg' => '#ffffff',
                'surface' => '#f3f3f3',
                'text' => '#161616',
                'muted' => '#5e5e5e',
                'border' => '#dedede',
                'header_bg' => '#ffffff',
                'header_text' => '#161616',
                'nav_bg' => '#1c1c1c',
                'nav_text' => '#ffffff',
                'footer_bg' => '#161616',
                'footer_text' => '#c9c9c9',
                'breaking_bg' => '#ffb700',
                'breaking_text' => '#161616',
            ],
        ],

    ],

    // Rótulos das cores na tela de personalização.
    'color_labels' => [
        'primary' => 'Cor principal (links, chapéus, botões)',
        'primary_dark' => 'Cor principal escura (passar o mouse)',
        'accent' => 'Cor de destaque',
        'bg' => 'Fundo da página',
        'surface' => 'Fundo dos cartões e caixas',
        'text' => 'Texto',
        'muted' => 'Texto secundário (datas, legendas)',
        'border' => 'Bordas e divisórias',
        'header_bg' => 'Fundo do cabeçalho',
        'header_text' => 'Texto do cabeçalho',
        'nav_bg' => 'Fundo do menu de editorias',
        'nav_text' => 'Texto do menu de editorias',
        'footer_bg' => 'Fundo do rodapé',
        'footer_text' => 'Texto do rodapé',
        'breaking_bg' => 'Fundo da faixa "Urgente"',
        'breaking_text' => 'Texto da faixa "Urgente"',
    ],
];
