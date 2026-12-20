@php($guia = [
    'Cabeçalho e logo' => [
        ['Posição do logo (esquerda ou centralizado) e espaço entre logo e nome, separado para celular, tablet e computador', 'marca', 'aj-logo-posicao'],
        ['Mostrar logo, nome ou os dois; nome ao lado ou embaixo; logo corrido', 'marca', 'aj-cabecalho'],
        ['Etiqueta de crédito nas fotos: cores, visibilidade do fundo e da letra, posição', 'marca', 'aj-etiqueta'],
        ['Marca d\'água na foto da matéria', 'marca', 'aj-marcadagua'],
    ],
    'Texto das matérias' => [
        ['Fonte e tamanho padrão do texto das matérias', 'conteudo', 'aj-fonte-texto'],
        ['Fonte e tamanho padrão da linha fina (subtítulo)', 'conteudo', 'aj-fonte-sub'],
        ['Faixa colorida com o nome do portal antes do autor: texto, negrito, cor do fundo e da letra', 'conteudo', 'aj-fim-texto'],
        ['Bloco "Nossas redes sociais" no fim das matérias: título e liga/desliga', 'redes', 'aj-redes-materia'],
    ],
    'Visual da página inicial' => [
        ['Cantos quadrados ou arredondados', 'botoes', 'aj-cantos'],
        ['Cards com título sobre a foto ou foto separada do título', 'botoes', 'aj-card-estilo'],
    ],
    'Anúncios' => [
        ['Banners nos tamanhos padrão do Google AdSense', 'anuncios', 'aj-banner-padrao'],
    ],
    'Rádio' => [
        ['Programa ao vivo (YouTube, link de áudio ou gravação)', 'aovivo', 'aj-radio-live'],
        ['Visual (tema) do player da rádio', 'aovivo', 'aj-radio-visual'],
    ],
])
<details class="card" style="max-width:980px;margin-bottom:14px;padding:12px 14px">
    <summary style="cursor:pointer;font-weight:700">Onde fica cada ajuste? (toque para abrir)</summary>
    <p class="help" style="margin:8px 0">Toque no ajuste para ir direto até ele. Também dá para mudar a fonte, o tamanho, a cor e a posição de uma matéria só, dentro do editor da matéria.</p>
    @foreach ($guia as $grupo => $itens)
        <h4 style="margin:10px 0 4px">{{ $grupo }}</h4>
        <ul style="margin:0 0 0 18px;padding:0">
            @foreach ($itens as [$rotulo, $aba, $ancora])
                <li style="margin:3px 0"><a href="{{ route('admin.settings.edit', $aba) }}#{{ $ancora }}">{{ $rotulo }}</a> <small style="color:var(--mut)">(aba "{{ \App\Http\Controllers\Admin\SettingController::TABS[$aba] }}")</small></li>
            @endforeach
        </ul>
    @endforeach
</details>
