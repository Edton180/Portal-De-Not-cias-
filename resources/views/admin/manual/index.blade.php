@extends('admin.layouts.app')
@section('title', 'Manual do sistema')
@section('subtitle', 'Explica, tela por tela, o que cada botão faz e como configurar o portal. Pode ser lido por qualquer pessoa da equipe.')
@section('content')
<style>
    .manual-toc{columns:2;column-gap:28px;margin:0;padding-left:18px}
    .manual-toc li{break-inside:avoid;margin:3px 0}
    .manual h2{margin-top:6px}
    .manual h3{margin:18px 0 6px;font-size:16px}
    .manual .tela{font-size:12.5px;color:var(--muted,#666);margin:-4px 0 10px}
    .manual table.t td:first-child{white-space:nowrap;font-weight:600}
    .manual-busca{width:100%;max-width:520px}
    @media print{.adm-side,.adm-top,.manual-controles,.manual-toc{display:none!important}.adm-main{margin:0!important}.card{box-shadow:none;border:0}}
</style>

<div class="card manual-controles" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <input type="search" class="manual-busca" id="manual-busca" placeholder="Procurar no manual (ex.: fonte, anúncio, backup, senha)">
    <button class="btn btn-ghost" type="button" data-print>Imprimir ou salvar em PDF</button>
</div>

<div class="card manual" id="manual-corpo">

<h2>Como usar este manual</h2>
<p>Este manual explica o portal como um todo. Cada seção corresponde a um item do menu lateral, na mesma ordem em que aparecem ali. Em cada tela você encontra:</p>
<ul class="help">
    <li><b>O que é:</b> para que serve a tela.</li>
    <li><b>Botões:</b> o que cada botão faz.</li>
    <li><b>Como configurar:</b> passo a passo para preencher ou ajustar.</li>
    <li><b>Quem pode usar:</b> algumas telas só aparecem para certos perfis de acesso.</li>
</ul>
<p>Se você não vê uma tela no menu, é porque o seu perfil de acesso não tem permissão para ela. Peça a um administrador para ajustar o seu perfil em <b>Usuários e acessos</b>.</p>

<h2>Sumário</h2>
<ol class="manual-toc">
    <li><a href="#comecar">Começar: entrar, menu e avisos</a></li>
    <li><a href="#perfis">Perfis de acesso e permissões</a></li>
    <li><a href="#painel">Visão geral</a></li>
    <li><a href="#noticias">Notícias</a></li>
    <li><a href="#escrever">Escrever notícia</a></li>
    <li><a href="#editorias">Editorias</a></li>
    <li><a href="#tags">Tags</a></li>
    <li><a href="#midia">Imagens e vídeos</a></li>
    <li><a href="#comentarios">Comentários</a></li>
    <li><a href="#paginas">Páginas</a></li>
    <li><a href="#importar">Importar matérias</a></li>
    <li><a href="#fontes">Fontes automáticas</a></li>
    <li><a href="#massa">Adicionar em massa</a></li>
    <li><a href="#home">Página inicial</a></li>
    <li><a href="#menus">Menus e abas</a></li>
    <li><a href="#temas">Temas e cores</a></li>
    <li><a href="#aovivo">Rádio, TV ao vivo, clima, podcast e botões</a></li>
    <li><a href="#radio-musicas">Rádio própria: músicas e listas (AutoDJ)</a></li>
    <li><a href="#anuncios">Anúncios</a></li>
    <li><a href="#google-adsense">Licença e verificação do Google AdSense</a></li>
    <li><a href="#adsense-conformidade">Conformidade com as políticas do Google AdSense</a></li>
    <li><a href="#posicoes">Posições e carrossel</a></li>
    <li><a href="#relatorio">Relatório de anúncios</a></li>
    <li><a href="#anunciantes">Anunciantes</a></li>
    <li><a href="#sugestoes">Envie sua notícia</a></li>
    <li><a href="#mensagens">Fale conosco</a></li>
    <li><a href="#newsletter">Newsletter</a></li>
    <li><a href="#usuarios">Usuários e acessos</a></li>
    <li><a href="#perfil">Meu perfil</a></li>
    <li><a href="#configuracoes">Configurações (todas as abas)</a></li>
    <li><a href="#atividades">Atividades</a></li>
    <li><a href="#backups">Backups</a></li>
    <li><a href="#trocar-site">Trocar o site antigo por este portal (Hostinger)</a></li>
    <li><a href="#monitoramento">Monitoramento</a></li>
    <li><a href="#atualizacoes">Atualizações</a></li>
    <li><a href="#sistema">Sistema</a></li>
    <li><a href="#automatico">O que roda sozinho</a></li>
    <li><a href="#problemas">Problemas comuns</a></li>
    <li><a href="#glossario">Glossário</a></li>
</ol>

<h2 id="comecar">Começar: entrar, menu e avisos</h2>
<p class="tela">Tela: qualquer endereço do painel, depois do login.</p>
<h3>Entrar</h3>
<ol class="help">
    <li>Abra o endereço do site e acrescente <code>/entrar</code> (ex.: <code>https://seusite.com.br/entrar</code>).</li>
    <li>Digite o e-mail e a senha da sua conta.</li>
    <li>Se esquecer a senha, use <b>Esqueci a senha</b> na própria tela de entrada. O sistema manda um link por e-mail.</li>
</ol>
<h3>Barra do topo</h3>
<ul class="help">
    <li><b>Busca</b>: procura notícias pelo título ou pelo número. Aparece para quem pode escrever ou editar notícias.</li>
    <li><b>Ver o site ↗</b>: abre o site público em outra aba.</li>
    <li><b>+ Notícia</b>: atalho para escrever uma notícia nova.</li>
    <li><b>Seu nome</b> (canto direito): abre o menu com <b>Meu perfil</b> e <b>Sair</b>.</li>
</ul>
<h3>Menu lateral</h3>
<p>O menu é dividido em grupos: Painel, Conteúdo, Organização do site, Publicidade, Leitores e Administração. No celular, o botão <b>☰</b> abre e fecha o menu.</p>
<p>O botão <b>☰</b> mostra e esconde o menu também no computador (a escolha fica guardada). No celular, o menu fecha no <b>✕</b>, tocando fora dele ou ao escolher uma tela.</p>
<p>Os números vermelhos ao lado de um item (badge) são avisos: notícias aguardando revisão, comentários para moderar, sugestões e mensagens novas, atualizações disponíveis e alertas do servidor.</p>

<h2 id="perfis">Perfis de acesso e permissões</h2>
<p class="tela">Tela: Administração › Usuários e acessos (só para quem gerencia contas).</p>
<p>Cada pessoa que usa o painel tem um <b>perfil</b>. O perfil decide o que ela vê e o que pode fazer.</p>
<table class="t"><tr><th>Perfil</th><th>O que pode fazer, em geral</th></tr>
<tr><td>Super administrador</td><td>Tudo, inclusive monitoramento, atualizações e sistema. Só ele altera outros administradores.</td></tr>
<tr><td>Dono / Administrador</td><td>Tudo, exceto monitoramento, atualizações e sistema.</td></tr>
<tr><td>Editor</td><td>Edita e publica notícias de qualquer repórter, organiza a página inicial e moderar comentários.</td></tr>
<tr><td>Repórter</td><td>Escreve, publica e edita as próprias notícias.</td></tr>
<tr><td>Colunista</td><td>Escreve colunas e opiniões. Acesso parecido com o do repórter.</td></tr>
<tr><td>Moderador</td><td>Modera comentários e mensagens dos leitores.</td></tr>
<tr><td>Comercial (anúncios)</td><td>Cadastra anúncios e anunciantes e vê relatórios de anúncios.</td></tr>
</table>
<p><b>Escolher os acessos:</b> o super administrador pode mudar o que cada perfil faz (tabela "O que cada perfil pode fazer", no fim da tela Usuários e acessos: marque as caixas e clique em <b>Salvar acessos</b>; <b>Restaurar padrão</b> volta ao original). Para uma pessoa específica, abra o cadastro dela e use <b>Acessos desta pessoa › Escolher os acessos desta pessoa</b>. O acesso "Sistema" é sempre só do super administrador.</p>
<p><b>Regras importantes:</b></p>
<ul class="help">
    <li>Uma conta <b>inativa</b> não tem acesso a nada, mesmo com perfil de administrador.</li>
    <li>Ninguém exclui a própria conta.</li>
    <li>O último super administrador não pode ser excluído nem rebaixado.</li>
</ul>

<h2 id="painel">Visão geral</h2>
<p class="tela">Tela: Painel › Visão geral (é a primeira tela depois do login).</p>
<p>Mostra um resumo do dia: leituras dos últimos 30 dias, a fila de revisão, as suas notícias recentes, as mais lidas hoje, as notícias agendadas e atalhos.</p>
<table class="t">
<tr><td>Escrever notícia</td><td>Abre uma notícia nova (quem pode criar notícias).</td></tr>
<tr><td>ver fila / Revisar</td><td>Abre as notícias aguardando revisão, para publicar ou pedir ajustes.</td></tr>
<tr><td>moderar / ver novas</td><td>Abre os comentários para aprovar ou as sugestões de leitores.</td></tr>
<tr><td>Organizar a página inicial</td><td>Abre a tela da página inicial.</td></tr>
<tr><td>Cadastrar anúncio / Trocar o tema / Abrir o site</td><td>Atalhos para essas telas ou para o site público.</td></tr>
</table>

<h2 id="noticias">Notícias</h2>
<p class="tela">Tela: Conteúdo › Notícias. Quem vê: quem pode criar ou editar notícias.</p>
<p>Lista todas as notícias, com filtros. Cada notícia tem uma situação: <b>rascunho</b> (só você vê), <b>revisão</b> (aguardando um editor), <b>publicada</b> (no ar), <b>agendada</b> (vai ao ar numa data futura) ou <b>arquivada</b> (saiu do site, mas continua guardada).</p>
<h3>Filtros</h3>
<p>Título, chapéu ou número; editoria; tipo; autor; e situação. Depois de filtrar, clique em <b>Filtrar</b>. <b>limpar</b> volta a lista completa.</p>
<h3>Botões da lista</h3>
<table class="t">
<tr><td>+ Escrever notícia</td><td>Abre uma notícia nova.</td></tr>
<tr><td>● Ao vivo</td><td>Abre a cobertura ao vivo, para acompanhar as atualizações de um assunto.</td></tr>
<tr><td>Ver / Prévia</td><td>Mostra a notícia como o leitor vai ver.</td></tr>
<tr><td>Copiar link</td><td>Copia o endereço da notícia para colar onde quiser.</td></tr>
<tr><td>Aplicar às marcadas</td><td>Faz uma ação em várias notícias ao mesmo tempo: marque as caixas, escolha a ação e confirme.</td></tr>
</table>
<h3>Ações em lote</h3>
<ul class="help">
    <li><b>Publicar</b>, <b>Voltar para rascunho</b>, <b>Arquivar</b> (tira do site).</li>
    <li><b>Marcar como manchete</b> e <b>Tirar das manchetes</b>; <b>Tirar do Urgente</b>.</li>
    <li><b>Enviar para a lixeira</b>; <b>Restaurar da lixeira</b>.</li>
    <li><b>Excluir para sempre</b>: só para quem pode excluir. Não tem volta.</li>
</ul>
<p class="help"><b>Cuidado:</b> publicar, arquivar e marcar como manchete exigem permissão de publicação. A exclusão definitiva é irreversível: prefira a lixeira.</p>

<h2 id="escrever">Escrever notícia</h2>
<p class="tela">Tela: Conteúdo › Escrever notícia (ou Notícias › + Escrever notícia).</p>
<h3>Campos principais</h3>
<table class="t">
<tr><td>Chapéu</td><td>Pequena palavra acima do título (ex.: "Eleições 2026").</td></tr>
<tr><td>Tipo</td><td>Notícia, Opinião, Ao vivo ou Vídeo. Muda a forma como a matéria aparece.</td></tr>
<tr><td>Título e Linha fina</td><td>O título principal e o subtítulo logo abaixo. Em "Fonte e tamanho da linha fina" você escolhe a fonte e o tamanho só desta matéria; em branco, vale o padrão do site.</td></tr>
<tr><td>Card desta matéria na home</td><td>Escolha se o título aparece sobre a foto ou se a foto fica em cima e o título embaixo, separados. "Padrão do site" segue Configurações › Botões.</td></tr>
<tr><td>Texto</td><td>O corpo da notícia. Use os botões do editor para negrito, listas, links e intertítulos. Dica: use T2 para intertítulos.</td></tr>
<tr><td>Título e descrição para o Google e redes</td><td>Como a notícia aparece no Google e ao ser compartilhada. Se ficar em branco, o sistema usa o título e o início do texto.</td></tr>
<tr><td>Resumo</td><td>Texto curto usado em listas e na newsletter.</td></tr>
<tr><td>Fonte (nome e link)</td><td>De onde veio a informação, com crédito e link para o original.</td></tr>
<tr><td>Endereço da notícia</td><td>O endereço (link) desta matéria no site. Se preferir, deixe o sistema gerar.</td></tr>
<tr><td>Data e hora de publicação</td><td>Quando a notícia foi (ou será) publicada.</td></tr>
<tr><td>Atualizado em</td><td>Escolha: registrar a atualização agora, manter a data de atualização atual ou usar uma data específica. Assim o leitor vê "atualizado em" quando a matéria muda.</td></tr>
<tr><td>Autor, Editoria, Tags, Local</td><td>Quem assina, em qual editoria aparece, palavras-chave e a cidade do fato.</td></tr>
<tr><td>Imagem de capa</td><td>Foto principal. Use <b>Enviar imagem</b> para subir do computador ou <b>Escolher da biblioteca</b> para usar uma foto já enviada. Aceita qualquer formato de foto e qualquer tamanho.</td></tr>
<tr><td>Onde aparece o crédito</td><td>A etiqueta (tarja) fica <b>em cima da foto</b>. Escolha a posição: embaixo, em cima ou no meio, à esquerda, no centro ou à direita, ou a faixa na largura toda (como o "reprodução" do Portal HS). "Padrão do site" usa a posição de Configurações › Logo e ícone.</td></tr>
<tr><td>Fonte e tamanho do texto desta matéria</td><td>Logo acima do texto: escolha a fonte e o tamanho só desta matéria. "Padrão do site" usa o definido em Configurações › Conteúdo. O editor já mostra o resultado enquanto você escreve. Ao colar texto de outro lugar, a fonte, o tamanho e as cores do original são removidos e ficam só parágrafos, títulos, negrito, itálico, links e listas.</td></tr>
<tr><td>Retirar ou excluir uma foto do texto</td><td>Clique na foto dentro do texto: a janela <b>Crédito da foto</b> tem os botões <b>Retirar da matéria</b> (tira a foto só deste texto; ela continua na biblioteca) e <b>Excluir do sistema</b> (apaga o arquivo da biblioteca, some de todas as matérias que usam e pede confirmação).</td></tr>
<tr><td>Crédito na foto do texto</td><td>Ao inserir uma foto no texto, abre a janela <b>Crédito da foto</b>: escreva o texto (ex.: "Reprodução" ou "Foto: Globo") ou escolha um crédito pronto, e a posição. Para <b>editar ou tirar depois</b>, clique na foto dentro do texto. No editor, cada foto mostra o crédito atual num selo.</td></tr>
<tr><td>Legenda e Crédito da foto</td><td>Legenda é o texto abaixo da foto. Crédito é quem fez ou de onde veio a imagem, em texto livre. Em <b>Onde aparece o crédito</b>, escolha: embaixo da foto, ou sobre a foto no canto superior esquerdo ou direito. Esse texto aparece numa etiqueta, com a cor configurada em Configurações › Logo e ícone.</td></tr>
<tr><td>Vídeo principal</td><td>Pode substituir a capa por um vídeo (arquivo, YouTube, Instagram, TikTok, etc.). Em <b>Ao clicar no vídeo</b>, escolha se o leitor assiste no site ou é levado à rede social.</td></tr>
<tr><td>Destaque</td><td>Deixa a notícia em destaque por um número de horas.</td></tr>
<tr><td>Patrocinador</td><td>Marca a matéria como conteúdo patrocinado.</td></tr>
</table>
<h3>Botões de ação (embaixo do formulário)</h3>
<table class="t">
<tr><td>Publicar / agendar</td><td>Coloca no ar agora, ou na data futura escolhida. Se a notícia já está no ar, o botão mostra <b>Atualizar publicação</b>.</td></tr>
<tr><td>Enviar para revisão</td><td>Pede que um editor confira antes de publicar. Usado por repórteres.</td></tr>
<tr><td>Salvar rascunho</td><td>Guarda sem publicar. Só você (e a equipe) vê.</td></tr>
<tr><td>Tirar do ar (rascunho)</td><td>Retira uma notícia publicada e a volta para rascunho.</td></tr>
<tr><td>Salvar rascunho e pré-visualizar</td><td>Guarda e abre a prévia, para conferir como vai ficar.</td></tr>
<tr><td>Arquivar</td><td>Tira a notícia do site, mas mantém o registro.</td></tr>
<tr><td>Ver no site ↗ / Pré-visualizar ↗</td><td>Abre a notícia como o leitor vê.</td></tr>
<tr><td>Duplicar</td><td>Cria uma cópia como rascunho. Útil para matérias parecidas.</td></tr>
<tr><td>Restaurar</td><td>Volta a uma versão anterior da notícia (o sistema guarda o histórico de alterações).</td></tr>
<tr><td>Enviar para a lixeira</td><td>Tira a notícia da lista. Pode ser restaurada na lixeira.</td></tr>
</table>
<h3>Atualizações ao vivo (tipo Ao vivo)</h3>
<p>Em uma notícia do tipo <b>Ao vivo</b>, aparece o bloco de atualizações: <b>Publicar atualização</b> adiciona um novo registro com horário; <b>Fixar</b> deixa uma atualização no topo; <b>Desafixar</b> solta; <b>Remover</b> apaga (pede confirmação).</p>
<p class="help"><b>Como configurar uma matéria completa:</b> título, linha fina, texto, capa com crédito, editoria, tags, depois <b>Enviar para revisão</b> (repórter) ou <b>Publicar / agendar</b> (editor).</p>

<h2 id="editorias">Editorias</h2>
<p class="tela">Tela: Conteúdo › Editorias. Quem vê: quem pode gerenciar editorias.</p>
<p>Editorias são as seções do portal (Política, Economia, Esportes...). Cada uma pode ter subeditorias.</p>
<table class="t">
<tr><td>+ Nova editoria</td><td>Cria uma editoria.</td></tr>
<tr><td>Editar / Ver</td><td>Altera a editoria ou abre a página pública dela.</td></tr>
<tr><td>Reordenar</td><td>Muda a ordem em que as editorias aparecem no menu.</td></tr>
<tr><td>Salvar</td><td>Guarda as alterações.</td></tr>
<tr><td>Excluir editoria</td><td>Remove a editoria. Antes, escolha em <b>Mover as notícias para</b> outra editoria: as notícias não podem ficar sem editoria.</td></tr>
</table>
<h3>Campos</h3>
<ul class="help">
    <li><b>Nome</b> e <b>Endereço (slug)</b>: o endereço da editoria no site (ex.: <code>/politica</code>).</li>
    <li><b>Editoria mãe</b>: deixe em "Nenhuma" para editoria principal, ou escolha uma para criar uma subeditoria.</li>
    <li><b>Cor</b>: cor da editoria nos destaques (ex.: #c4170c).</li>
    <li><b>Formato padrão do bloco na página inicial</b> e <b>Descrição</b>.</li>
    <li><b>SEO</b>: título e descrição para o Google, quando a página da editoria aparecer nos resultados.</li>
</ul>

<h2 id="tags">Tags</h2>
<p class="tela">Tela: Conteúdo › Tags.</p>
<p>Tags são palavras-chave que ajudam o leitor a encontrar assuntos parecidos (ex.: "enchentes", "eleições 2026").</p>
<table class="t">
<tr><td>Nova tag + Criar</td><td>Cria uma tag nova.</td></tr>
<tr><td>Buscar tag + Buscar</td><td>Procura uma tag pelo nome.</td></tr>
<tr><td>Salvar</td><td>Renomeia a tag.</td></tr>
<tr><td>Excluir</td><td>Apaga a tag (as notícias continuam no portal, só perdem essa palavra).</td></tr>
</table>

<h2 id="midia">Imagens e vídeos</h2>
<p class="tela">Tela: Conteúdo › Imagens e vídeos. Quem vê: quem pode gerenciar mídia ou criar notícias.</p>
<p>Biblioteca com todas as fotos e vídeos enviados. Qualquer formato de foto é aceito; o sistema reduz as fotos grandes e converte para formatos leves, sem cortar a imagem.</p>
<table class="t">
<tr><td>Enviar</td><td>Sobe uma ou mais fotos ou vídeos do seu computador. Preencha a descrição (texto alternativo para quem não vê a imagem) e o crédito.</td></tr>
<tr><td>Buscar</td><td>Procura pelo nome ou pela descrição.</td></tr>
<tr><td>Salvar</td><td>Guarda a descrição e o crédito de um arquivo.</td></tr>
<tr><td>Copiar link</td><td>Copia o endereço do arquivo.</td></tr>
<tr><td>Excluir</td><td>Apaga o arquivo. As notícias que o usam ficam sem a imagem.</td></tr>
</table>
<p class="help">Ao escolher uma imagem numa notícia, a janela de biblioteca tem <b>Buscar imagem</b> e <b>Enviar do computador</b>.</p>

<h2 id="comentarios">Comentários</h2>
<p class="tela">Tela: Conteúdo › Comentários. Quem vê: quem pode moderar comentários.</p>
<p>Os leitores comentam nas notícias. Dependendo da configuração (Configurações › Conteúdo e comentários), o comentário passa por aprovação antes de aparecer.</p>
<ul class="help">
    <li>As abas no topo filtram por situação: aguardando, aprovados, spam, etc.</li>
    <li><b>Aprovar</b>: o comentário aparece no site.</li>
    <li><b>Spam</b>: marca como spam e some do site.</li>
    <li><b>Excluir</b>: apaga (pede confirmação).</li>
    <li>Em lote: marque várias caixas, escolha <b>Aprovar</b>, <b>Marcar como spam</b>, <b>Voltar para aguardando</b> ou <b>Excluir</b>, depois <b>Aplicar às marcadas</b>.</li>
    <li>O link leva à notícia onde o comentário foi feito.</li>
</ul>

<h2 id="paginas">Páginas</h2>
<p class="tela">Tela: Conteúdo › Páginas. Quem vê: quem gerencia páginas.</p>
<p>Páginas institucionais, como <i>Sobre</i>, <i>Expediente</i> e <i>Política de privacidade</i>. Elas aparecem no rodapé.</p>
<table class="t">
<tr><td>+ Nova página</td><td>Cria uma página.</td></tr>
<tr><td>Editar / Ver</td><td>Altera a página ou abre como o leitor vê.</td></tr>
<tr><td>Salvar</td><td>Guarda o conteúdo.</td></tr>
<tr><td>Excluir página</td><td>Apaga a página (pede confirmação).</td></tr>
</table>
<p class="help">Campos: <b>Título</b>, <b>Conteúdo</b>, <b>Endereço</b>, <b>Ordem no rodapé</b> e <b>Descrição para o Google</b>.</p>

<h2 id="importar">Importar matérias</h2>
<p class="tela">Tela: Conteúdo › Importar matérias. Quem vê: quem pode editar todas as notícias.</p>
<p>Use esta tela para <b>trazer um acervo de outro site de uma vez</b>, por exemplo ao migrar de um sistema antigo. As datas originais são mantidas (se você marcar a opção).</p>
<h3>De onde vêm as matérias</h3>
<table class="t">
<tr><td>WordPress (padrão)</td><td>Arquivo de exportação do WordPress (um .xml). No WordPress, vá em Ferramentas › Exportar e baixe o arquivo completo.</td></tr>
<tr><td>CSV</td><td>Planilha com uma matéria por linha. A primeira linha tem o nome das colunas. Só a coluna <b>titulo</b> é obrigatória. Também aceita <i>chapeu, subtitulo, texto, resumo, editoria, tags, data_publicacao, imagem, credito_imagem, autor, endereco</i> e <i>video</i>.</td></tr>
<tr><td>RSS</td><td>Endereço de um feed (ex.: https://sitesantigo.com.br/feed). Traz as matérias mais recentes do feed.</td></tr>
</table>
<h3>Campos</h3>
<ul class="help">
    <li><b>Arquivo</b> (WordPress ou CSV): escolha o arquivo do computador. O servidor tem um limite de tamanho, mostrado abaixo do campo.</li>
    <li><b>Endereço do feed</b> (RSS).</li>
    <li><b>Editoria quando a matéria não tiver uma</b>: editorias do arquivo que não existirem são criadas.</li>
    <li><b>Autor</b>: quem assina, se o arquivo não informar.</li>
    <li><b>Importar como</b>: <i>Publicadas</i> (já no ar, com a data original) ou <i>Rascunhos</i> (para revisar antes).</li>
    <li><b>Baixar as imagens para o portal</b>: recomendado, porque o site antigo pode sair do ar.</li>
    <li><b>Atualizar matérias já importadas (mesmo endereço)</b>: se marcado, matérias que já existem são sobrescritas. Se desmarcado, elas são puladas.</li>
    <li><b>Mostrar a data de atualização</b>: exibe "atualizado em" quando a matéria tem data de atualização.</li>
</ul>
<p class="help"><b>O que significa "puladas"?</b> Matérias que já estavam no portal (mesmo endereço ou mesmo nome de arquivo) ou que não têm título. Nada é apagado.</p>
<h3>Backup do banco de dados (.sql)</h3>
<p>Para trazer <b>todas</b> as matérias de um site antigo a partir do backup do banco (o arquivo que o phpMyAdmin exporta). Reconhece <b>WordPress</b> e o <b>sistema antigo do Portal HS</b>.</p>
<ol class="help">
    <li>Envie o <code>.sql</code> (de preferência compactado em .zip ou .gz). Arquivo grande: envie pelo Gerenciador de Arquivos da hospedagem e cole o <b>caminho do arquivo no servidor</b> (só super administrador).</li>
    <li>Informe a <b>pasta do site antigo</b> no servidor ou o <b>endereço do site antigo</b>, para trazer as fotos.</li>
    <li>Clique em <b>Enviar e conferir</b>: a tela mostra o formato e quantas matérias há no backup.</li>
    <li>Clique em <b>Começar importação</b>. A barra mostra o andamento. Se a página fechar, abra de novo e clique em <b>Continuar importação</b>: nada é duplicado.</li>
    <li>No fim, clique em <b>Apagar o arquivo do backup</b>.</li>
</ol>
<p class="help">Cada assinatura do site antigo vira um usuário (Repórter, se não existir). Links antigos <code>.php</code> passam a levar para as páginas novas.</p>
<p class="help"><b>Arquivo grande?</b> Se a importação demorar ou o servidor recusar o arquivo, use o terminal: <code>php artisan portal:import arquivo.xml</code>. A linha de comando não tem o limite de tempo do navegador.</p>
<p class="help"><b>Vindo do sistema antigo do Portal HS?</b> Use o comando <code>php artisan portal:importar-portalhs</code> no servidor. O passo a passo está em <code>docs/migracao.md</code>.</p>
<p class="help"><b>Depois de importar:</b> confira algumas matérias, monte o menu e a página inicial, e envie o novo mapa do site ao Google Search Console.</p>

<h2 id="fontes">Fontes automáticas</h2>
<p class="tela">Tela: Conteúdo › Fontes automáticas. Quem vê: quem pode editar todas as notícias.</p>
<p>Uma <b>fonte</b> é um site de onde o portal traz matérias sozinho, de tempos em tempos. Por exemplo: o feed de uma agência, o WordPress de um parceiro ou o mapa do site de um órgão público.</p>
<h3>Tipos de fonte</h3>
<table class="t">
<tr><td>Feed RSS</td><td>O mais comum. Quase todo portal tem. Experimente o endereço do site seguido de <code>/feed</code>, <code>/rss</code> ou <code>/rss.xml</code>.</td></tr>
<tr><td>WordPress</td><td>Cole só o endereço do site (ex.: https://agencia.exemplo.gov.br). Traz texto completo e foto destacada.</td></tr>
<tr><td>Mapa do site</td><td><code>/sitemap.xml</code> ou <code>/sitemap-news.xml</code>. Para sites sem feed: cada página é aberta e o texto é extraído.</td></tr>
</table>
<h3>Botões da lista</h3>
<table class="t">
<tr><td>+ Nova fonte</td><td>Cadastra uma fonte.</td></tr>
<tr><td>Buscar agora</td><td>Traz as matérias novas agora. O botão trabalha em etapas de 5 matérias e mostra o andamento até acabar. Não precisa esperar o agendamento.</td></tr>
<tr><td>Pausar / Ligar</td><td>Para ou retoma a fonte. Fonte pausada não traz nada, nem sozinha nem com <b>Buscar agora</b>.</td></tr>
<tr><td>Número de matérias</td><td>Clique para ver as matérias que essa fonte trouxe.</td></tr>
</table>
<h3>Campos da fonte</h3>
<table class="t">
<tr><td>Nome da fonte</td><td>Nome interno, para você identificar.</td></tr>
<tr><td>Tipo e Endereço</td><td>Tipo de fonte e o endereço (veja a tabela acima).</td></tr>
<tr><td>Editoria</td><td>Em qual editoria as matérias entram. Se deixar em "a mesma da fonte", o sistema cria a editoria a partir da categoria da própria matéria.</td></tr>
<tr><td>Autor no portal</td><td>Quem assina as matérias trazidas.</td></tr>
<tr><td>Entram como</td><td>Rascunho, Aguardando revisão ou Publicada. Para começar, use rascunho ou revisão, e confira antes de publicar.</td></tr>
<tr><td>Buscar (frequência)</td><td>De quanto em quanto tempo o sistema busca sozinho (de 15 minutos a 1 vez por dia).</td></tr>
<tr><td>Máximo por busca</td><td>Quantas matérias, no máximo, entram a cada busca automática (1 a 50).</td></tr>
<tr><td>Nome no crédito</td><td>Como aparece o crédito da fonte. Se ficar vazio, usa o nome da fonte.</td></tr>
<tr><td>Só trazer se tiver as palavras / Nunca trazer se tiver</td><td>Filtros por palavras no título ou no texto. Ex.: só trazer matérias com "eleição", nunca trazer com "publicidade".</td></tr>
<tr><td>Remover da página (avançado)</td><td>Partes da página de origem que devem sair do texto (ex.: propaganda ou caixas de "leia também"), escritas como seletores CSS. Use só se souber o que é.</td></tr>
</table>
<h3>Botões do formulário</h3>
<ul class="help">
    <li><b>Testar fonte</b>: mostra as próximas matérias que a fonte traria e diz o motivo de cada uma (já foi trazida, não passou no filtro, etc.). Use antes de ligar a fonte.</li>
    <li><b>Buscar agora</b>: traz as matérias agora.</li>
    <li><b>Salvar</b>: guarda as alterações.</li>
    <li><b>Excluir fonte</b>: remove a fonte. As matérias que ela trouxe continuam no portal.</li>
</ul>
<h3>Como configurar uma fonte, passo a passo</h3>
<ol class="help">
    <li>Clique em <b>+ Nova fonte</b>, escolha o tipo e cole o endereço.</li>
    <li>Dê um nome, escolha a editoria e marque <b>Entram como: rascunho</b> no começo.</li>
    <li>Clique em <b>Testar fonte</b> e confira as matérias de exemplo.</li>
    <li>Se estiver certo, clique em <b>Salvar</b>, depois em <b>Buscar agora</b> para ver o resultado.</li>
    <li>Quando estiver satisfeito, escolha a frequência e ligue a fonte.</li>
</ol>
<p class="help"><b>Atenção:</b> a busca automática depende do agendamento do servidor (o cron). Sem ele, a fonte só traz matérias quando alguém clica em <b>Buscar agora</b>. O aviso aparece no topo da tela quando o agendamento não está rodando.</p>

<h2 id="massa">Adicionar em massa</h2>
<p class="tela">Tela: Conteúdo › Adicionar em massa. Quem vê: quem pode editar todas as notícias.</p>
<p>Use para criar notícias a partir de <b>links de matérias</b> de outros sites. Cole um link por linha. O sistema abre cada página e monta a notícia com título, linha fina, texto, foto de capa e editoria.</p>
<h3>Como funciona</h3>
<ol class="help">
    <li>Cole os links, um por linha. Pode colar quantos quiser.</li>
    <li>Escolha editoria, autor e como as matérias entram (rascunho é o mais seguro).</li>
    <li>Marque as opções desejadas (ver abaixo) e clique em <b>Adicionar</b>.</li>
    <li>O portal processa um link por vez, mostrando a barra de progresso e o resultado de cada um. Não feche a página até terminar.</li>
    <li>Cada matéria criada vira um link: clique no título para editar.</li>
</ol>
<h3>Resultados</h3>
<ul class="help">
    <li><b>ok</b>: a matéria foi criada. O título leva à edição.</li>
    <li><b>já estava no portal</b>: a matéria já tinha sido trazida antes. O link leva à matéria existente. Use <b>Atualizar as que já foram trazidas antes</b> para sobrescrevê-la.</li>
    <li><b>não</b>: o motivo aparece ao lado (ex.: a página não tem texto de notícia, o endereço não respondeu).</li>
</ul>
<h3>Opções</h3>
<ul class="help">
    <li><b>Baixar as fotos de capa para o portal</b>: recomendado.</li>
    <li><b>Mostrar "Fonte: ..." com link para o original</b>: crédito ao site de origem.</li>
    <li><b>Manter a data original da matéria</b>.</li>
    <li><b>Atualizar as que já foram trazidas antes</b>.</li>
</ul>
<p class="help"><b>Use só conteúdo que você tem autorização para reproduzir,</b> com o crédito ligado.</p>

<h2 id="home">Página inicial</h2>
<p class="tela">Tela: Organização do site › Página inicial. Quem vê: quem gerencia a página inicial.</p>
<p>A página inicial é formada por <b>seções</b> empilhadas: manchete, lista, destaques, blocos por editoria, etc. Você decide quais seções existem, a ordem e o formato de cada uma.</p>
<table class="t">
<tr><td>Ver a página inicial ↗</td><td>Abre o site para conferir.</td></tr>
<tr><td>Aplicar modelo</td><td>Substitui todas as seções atuais por um modelo pronto. Pede confirmação.</td></tr>
<tr><td>Adicionar seção no fim</td><td>Cria uma seção nova.</td></tr>
<tr><td>Ligar / Desligar</td><td>Mostra ou esconde a seção, sem apagá-la.</td></tr>
<tr><td>Editar / Salvar seção</td><td>Abre os campos da seção e guarda.</td></tr>
<tr><td>Remover</td><td>Apaga a seção (pede confirmação).</td></tr>
</table>
<h3>Campos de cada seção</h3>
<ul class="help">
    <li><b>Tipo de seção</b>: o que ela mostra (manchete, lista, destaques, editoria, tag, texto, etc.).</li>
    <li><b>Título</b> (opcional) e <b>Texto da chamada</b>.</li>
    <li><b>Quantidade de notícias</b>, <b>Editoria</b> e <b>Assunto (tag)</b> de onde vêm as notícias.</li>
    <li><b>Formato</b> e <b>Formato das manchetes</b> ("Igual ao tema" é o padrão).</li>
    <li><b>Colunas</b>, <b>Cor do bloco</b> e <b>Posição de anúncio</b>.</li>
    <li><b>Conteúdo</b>: texto livre, quando a seção for de texto.</li>
</ul>

<h2 id="menus">Menus e abas</h2>
<p class="tela">Tela: Organização do site › Menus e abas. Quem vê: quem gerencia menus.</p>
<p>Controla os menus do site: a barra de abas do topo, o menu do rodapé e outros locais. Escolha o local no topo da tela.</p>
<table class="t">
<tr><td>Adicionar</td><td>Acrescenta um item no menu.</td></tr>
<tr><td>Editar</td><td>Abre o item para alterar.</td></tr>
<tr><td>Salvar</td><td>Guarda o item.</td></tr>
<tr><td>Remover</td><td>Tira o item do menu (pede confirmação).</td></tr>
</table>
<h3>Campos de cada item</h3>
<ul class="help">
    <li><b>Leva para</b>: uma editoria, uma página ou um link livre.</li>
    <li><b>Editoria</b>, <b>Página</b> ou <b>Link</b> (ex.: <code>https://...</code> ou <code>/videos</code>), conforme a escolha acima.</li>
    <li><b>Texto da aba</b>: o nome que aparece. Se ficar vazio, usa o nome da editoria ou da página.</li>
    <li><b>Dentro de</b>: para criar um submenu, escolha o item que vai ser o pai. "Nenhum" deixa o item na aba principal.</li>
</ul>

<h2 id="temas">Temas e cores</h2>
<p class="tela">Tela: Organização do site › Temas e cores. Quem vê: quem gerencia temas.</p>
<p>Escolhe o visual do site. O tema <b>HS</b> é o Horizonte com a faixa do nome do portal em azul e o anúncio do topo logo abaixo do menu. Há temas prontos (ex.: Aurora, Gazeta, Horizonte, HS, Noturno, Amazônia, Arena, Essencial, Tribuna, Carajás). Só um tema fica ativo por vez.</p>
<table class="t">
<tr><td>Ver o site ↗</td><td>Abre o site para conferir.</td></tr>
<tr><td>Ativar</td><td>Usa este tema no site.</td></tr>
<tr><td>Personalizar</td><td>Abre a tela para mudar cores e a estrutura do tema.</td></tr>
</table>
<h3>Tela de personalização</h3>
<ul class="help">
    <li><b>Cores</b>: uma para cada parte (cor principal, fundo, texto, cabeçalho, menu, rodapé, faixa "Urgente", etc.). Cada cor tem um rótulo que explica onde aparece.</li>
    <li><b>Formato da página inicial</b>: clássico, revista, jornal ou compacto.</li>
    <li><b>Cabeçalho</b>: logo à esquerda ou centralizado.</li>
    <li><b>Fonte dos títulos</b> e <b>Fonte do texto</b>.</li>
    <li><b>Arredondamento dos cantos</b> (em pixels).</li>
    <li><b>CSS próprio</b> (avançado): só para quem programa.</li>
    <li><b>Restaurar original</b>: volta o tema às cores e opções de fábrica.</li>
    <li><b>Salvar personalização</b>: guarda as mudanças.</li>
</ul>

<h2 id="aovivo">Rádio, TV ao vivo, clima, podcast e botões</h2>
<p class="tela">Tela: Configurações › Rádio, TV e extras, e Configurações › Botões e menus. Quem vê: quem gerencia configurações.</p>
<p><b>Regra de ouro:</b> tudo aqui é opcional e <b>só aparece no site se você preencher</b>. Rádio sem link do stream, TV sem link, clima sem endereço, rede social sem link: nada disso aparece em menu, topo, rodapé ou página inicial. Para esconder de novo, desligue a chave ou apague o link.</p>
<h3>Rádio online</h3>
<ul class="help">
    <li><b>Modo</b>: <b>Stream</b> (link de outra rádio) ou <b>Rádio própria</b> (músicas enviadas em Rádio, veja a seção seguinte).</li>
    <li><b>Link do stream</b> (modo Stream): digite à mão o endereço do áudio da sua rádio. Use <b>https</b>: navegadores bloqueiam áudio http em site seguro.</li>
    <li><b>Estilo do player</b>: Moderno, Vinil (disco girando), Neon, Claro, Faixa, Retrô, Vidro ou Gradiente. Mais a <b>cor de destaque</b> e uma <b>frase da rádio</b>. Vale para todos os players do site.</li>
    <li><b>Tocando agora</b> (opcional): cole o link de status do seu servidor (Icecast <code>status-json.xsl</code>, Shoutcast 2 <code>stats?json=1</code> ou AzuraCast <code>/api/nowplaying/nome</code>). O player passa a mostrar artista, música e capa, e atualiza sozinho. Sem esse link, mostra o programa no ar.</li>
    <li><b>Programa ao vivo</b>: ligue "No ar agora" para colocar um programa por cima da grade. Fontes: <b>transmissão ao vivo do YouTube</b> (toca só o áudio; o volume é o do aparelho), <b>link de áudio ao vivo</b> (Icecast, Shoutcast etc.) ou <b>gravação do próprio sistema</b> (uma lista de áudios enviados em Rádio e músicas). Informe o nome do programa, o apresentador e a logo, que aparecem no player. Para entrar e sair do ar com um clique, use o botão <b>Entrar no ar ao vivo</b> na tela Rádio e músicas.</li>
    <li><b>Grade de programação</b>: monte aqui mesmo, programa por programa (nome, locutor, começa, termina, dias e descrição) com "+ Adicionar programa". O site mostra "no ar agora", "a seguir" e a grade da semana em abas. A caixa de texto avançada (<code>Seg-Sex 06:00-09:00 Nome</code>) continua funcionando junto.</li>
    <li><b>Onde mostrar</b>: barra do topo, botão flutuante, cabeçalho, rodapé, barra lateral, seção "Rádio" da página inicial, <code>[radio]</code> sozinho em uma linha de uma matéria ou página, página <code>/radio</code> e janela própria.</li>
    <li><b>Peça sua música</b>: botão que abre o WhatsApp do portal (cadastrado em Dados do site) com o texto que você definir. Sem WhatsApp, não aparece.</li>
    <li><b>No celular</b>: o player mostra os controles do aparelho (tela bloqueada) com nome e capa. Também há timer para desligar sozinho e botão de compartilhar.</li>
    <li><b>Janela do player</b>: o botão de abrir em janela mantém a rádio tocando enquanto a pessoa navega. Entre páginas, o retorno automático do áudio pode exigir um toque (regra do navegador).</li>
</ul>
<h3>TV ao vivo</h3>
<p>Cole o link do YouTube (vídeo ou live), um link .m3u8 ou o código de incorporação (iframe) de outro serviço. Só endereços https são aceitos. Aparece em /tv-ao-vivo, nos lugares marcados e com <code>[tv]</code>.</p>
<h3>Clima, podcast e botões</h3>
<ul class="help">
    <li><b>Clima</b>: digite o link do site de previsão que você prefere (ex.: forecast7.com). O site mostra um atalho para ele.</li>
    <li><b>Podcast</b>: links do Spotify, Apple, YouTube ou outro; só os preenchidos aparecem.</li>
    <li><b>Botão flutuante</b> de WhatsApp, rádio e TV, com lado esquerdo ou direito.</li>
    <li><b>Seguidores</b>: em Redes sociais, o número digitado aparece junto ao ícone (opcional).</li>
    <li><b>Botões e menus</b>: liga e desliga data, busca, entrar e extras do rodapé.</li>
    <li><b>Blocos da página inicial</b>: em Página inicial há os blocos Rádio, TV, Clima, Redes, "Você que manda" (WhatsApp), Podcast e Avisos.</li>
</ul>
<p>O tema <b>Copa Verde</b> (verde e lima, formato revista) foi criado para combinar com esses recursos.</p>
<p><b>Atualizações:</b> se "Baixar e conferir" demorar, o sistema agora desiste sozinho se a conexão com o GitHub parar e mostra o motivo. Nesse caso confira internet, antivírus ou firewall, ou use "Enviar pacote do computador".</p>

<h2 id="radio-musicas">Rádio própria: músicas e listas (AutoDJ)</h2>
<p class="tela">Tela: Rádio (barra lateral). Quem vê: quem gerencia a rádio.</p>
<p>Com a rádio própria, você <b>não precisa de servidor de streaming nem de site de terceiro</b>: envia as músicas aqui e o portal as toca em sequência, 24 horas por dia. Para usar, vá em Configurações › Rádio, TV e extras e escolha o modo <b>Rádio própria (AutoDJ)</b>.</p>
<ul class="help">
    <li><b>Enviar músicas</b>: escolha vários arquivos de uma vez (MP3, M4A, AAC, OGG ou WAV, até 60 MB cada). O sistema confere o tipo do arquivo e calcula a duração sozinho.</li>
    <li><b>Listas de reprodução</b>: crie listas (ex.: Manhã, Sertanejo, Madrugada), marque as músicas de cada uma e escolha a <b>lista padrão</b>.</li>
    <li><b>Lista por programa</b>: na grade de programação, ligue um programa a uma lista. Quando ele entra no ar, a lista dele passa a tocar.</li>
    <li><b>Ativar ou desativar</b> uma música sem apagar, editar título e artista, ou remover.</li>
    <li><b>Como toca</b>: o relógio do servidor decide qual faixa e qual segundo estão no ar. Todo ouvinte escuta a mesma música no mesmo ponto, como numa rádio de verdade.</li>
</ul>
<p><b>Atenção:</b> (1) não é transmissão ao vivo de verdade; para locução ao vivo use o modo Stream. (2) O navegador exige um toque no play para começar o som. (3) Músicas de terceiros exigem licença (ECAD e associações): use músicas próprias, livres ou licenciadas. (4) O limite de envio depende do PHP da hospedagem (<code>upload_max_filesize</code>); na Hostinger, aumente para 64 MB em Avançado › Configuração do PHP. (5) Os arquivos ficam em <code>public/uploads/radio</code> e são preservados nas atualizações.</p>

<h2 id="anuncios">Anúncios</h2>
<p class="tela">Tela: Publicidade › Anúncios. Quem vê: quem gerencia anúncios (Comercial ou Administrador).</p>
<p>Lista e cadastra os anúncios do site. Cada anúncio tem um tipo, uma posição e um período.</p>
<table class="t">
<tr><td>+ Novo anúncio</td><td>Cadastra um anúncio.</td></tr>
<tr><td>Filtrar</td><td>Filtra por posição e por anunciante.</td></tr>
<tr><td>Pausar / Ligar</td><td>Para ou retoma o anúncio sem apagar.</td></tr>
<tr><td>Duplicar</td><td>Cria uma cópia (útil para renovar campanhas).</td></tr>
<tr><td>Editar</td><td>Altera o anúncio.</td></tr>
<tr><td>Excluir</td><td>Apaga o anúncio e as estatísticas dele (pede confirmação).</td></tr>
</table>
<h3>Tipos de anúncio</h3>
<ul class="help">
    <li><b>Banner próprio</b>: imagem enviada, com link de destino e texto alternativo. Pode ter uma imagem para celular.</li>
    <li><b>Vídeo do anunciante</b>: arquivo de vídeo que toca sem som, em loop, com link de destino.</li>
    <li><b>Google AdSense</b>: informe o ID do bloco (data-ad-slot) e o formato. O ID do editor fica em Configurações › Anúncios.</li>
    <li><b>Google Ad Manager (GPT)</b>: caminho do bloco e tamanhos.</li>
    <li><b>Código de rede de anúncios</b>: cole o código fornecido pela rede.</li>
</ul>
<h3>Quando e para quem</h3>
<ul class="help">
    <li><b>Início</b> e <b>Fim</b>: período de exibição.</li>
    <li><b>Aparelhos</b>: computador, celular ou ambos.</li>
    <li><b>Só nas editorias</b> e <b>Só nestas matérias</b> (opcionais): limita onde o anúncio aparece.</li>
    <li><b>Peso no rodízio</b>: anúncios com peso maior aparecem mais vezes.</li>
    <li><b>Largura × altura</b>: tamanho do anúncio.</li>
    <li><b>Limite de impressões</b> e <b>Limite de cliques</b>: quando atingir, o anúncio para. "Sem limite" é o padrão.</li>
</ul>

<h2 id="google-adsense">Licença e verificação do Google AdSense</h2>
<p class="tela">Tela: Configurações › Anúncios (os dois quadros do topo).</p>
<p>Antes de mostrar anúncios, o Google precisa ter certeza de que o site é seu. Isso é a "verificação" (o que você chamou de licença). O Google mostra um código e você só precisa <b>colar esse código no painel</b>. Não precisa mexer em arquivo nenhum.</p>
<h3>Passo a passo (o jeito mais fácil)</h3>
<ol>
    <li>Entre no <b>AdSense</b> (adsense.google.com) › <b>Sites</b> › clique no seu site › <b>Verificar propriedade</b> (ou "Precisa de revisão").</li>
    <li>O Google oferece 3 métodos. Escolha <b>"Snippet de código do AdSense"</b> e copie o código que ele mostra (começa com <code>&lt;script async src="https://pagead2.googlesyndication.com...</code>).</li>
    <li>Aqui no painel: <b>Configurações › Anúncios</b>. No quadro <b>"1. Licença e verificação do Google AdSense"</b>, cole o código na caixa <b>"Colar o código do Google"</b>.</li>
    <li>Clique em <b>Salvar</b> (no fim da página). O sistema lê o seu ID (<code>ca-pub-...</code>), salva e já coloca o código no topo de todas as páginas do site.</li>
    <li>Volte ao AdSense e clique em <b>Verificar</b>. Pode levar alguns minutos, às vezes até algumas horas ou um dia.</li>
</ol>
<h3>Os 3 métodos do Google e o que fazer em cada um</h3>
<table class="t">
<tr><td><b>Snippet de código do AdSense</b></td><td>Cole o código na caixa "Colar o código do Google" (passo a passo acima). É o mais fácil e também libera os anúncios automáticos.</td></tr>
<tr><td><b>Metatag</b></td><td>Cole a linha <code>&lt;meta name="google-adsense-account" content="ca-pub-..."&gt;</code> na mesma caixa. O sistema já deixa essa metatag em todas as páginas assim que o ID está salvo.</td></tr>
<tr><td><b>ads.txt</b></td><td>Não precisa criar arquivo. O endereço <code>seusite.com.br/ads.txt</code> já existe e se preenche sozinho com o seu ID. Basta ter salvo o ID. Se o Google disser "não encontrado", abra esse endereço no navegador: deve aparecer uma linha começando com <code>google.com, pub-...</code>.</td></tr>
</table>
<h3>Como conferir se deu certo</h3>
<ul>
    <li>Em Configurações › Anúncios, o quadro <b>"Conferência do AdSense"</b> mostra se o ID está salvo, se o código está no topo e o endereço do ads.txt.</li>
    <li>Abra o site, clique com o botão direito › <b>Exibir código-fonte da página</b> e procure por <code>adsbygoogle</code> e <code>google-adsense-account</code>: os dois devem aparecer no começo da página.</li>
    <li>Se o site pede aceite de cookies (aba Privacidade, "Só carregar redes de anúncio depois que o leitor aceitar"), o código só roda depois que o visitante aceitar. Mesmo assim a metatag aparece sempre.</li>
</ul>
<h3>E se aparecer "Precisa de revisão"?</h3>
<ul>
    <li>Quer dizer que o Google ainda não confirmou o site ou ainda está avaliando. Confira que o ID está salvo, que o código está no topo e clique em <b>Verificar</b> de novo mais tarde.</li>
    <li>Se existir um arquivo <code>ads.txt</code> solto na pasta pública da hospedagem, ele passa na frente do do sistema. O painel avisa quando isso acontece; renomeie esse arquivo (só ele) pelo gerenciador de arquivos.</li>
    <li>"Precisa de revisão" também aparece enquanto o site não tem conteúdo suficiente, política de privacidade e páginas de contato. O portal já tem essas páginas em Páginas.</li>
</ul>
<h3>Anúncios em todas as matérias</h3>
<p>No quadro <b>"2. Anúncios nas matérias"</b> da mesma tela você vê o que aparece em cada notícia e pode clicar em <b>"Ligar anúncios do Google em todas as matérias"</b>. Esse botão:</p>
<ul>
    <li>liga os <b>anúncios automáticos do Google</b> em todas as páginas, inclusive nas notícias: quem escolhe os lugares (no meio do texto, nas laterais, em faixas) é o Google;</li>
    <li>coloca o código do AdSense no topo;</li>
    <li>repete o bloco que você cadastrou na posição "Notícia: dentro do texto" a cada 4 parágrafos, se ela estava em "só uma vez" (você pode mudar em "Anúncio dentro do texto" na mesma tela).</li>
</ul>
<p class="help">Os pontos exatos dos anúncios automáticos são decididos pelo Google e ajustados dentro do AdSense (Anúncios › Por site › Editar). Uma matéria específica pode ficar sem anúncio marcando "Sem anúncios" no editor; o quadro mostra quantas estão assim. A coluna lateral também recebe anúncios se houver algum cadastrado em "Coluna lateral".</p>
<p class="help">Regra do Google: os anúncios não podem ocupar mais espaço que o conteúdo, e deve haver texto suficiente entre um anúncio e outro. Por isso o padrão é um bloco a cada 4 parágrafos; não diminua demais esse número.</p>

<h2 id="adsense-conformidade">Conformidade com as políticas do Google AdSense</h2>
<p class="tela">Tela: Configurações › Anúncios (quadro "Conferência das políticas do Google AdSense").</p>
<p>O quadro mostra, em verde, vermelho ou amarelo, o que o sistema consegue conferir: política de privacidade com os textos do Google, páginas Quem somos, Termos e Expediente com conteúdo, barra de cookies, consentimento antes dos anúncios e bloqueio de AdSense em popup e faixa fixa. Itens em <b>"Depende de você"</b> não dá para resolver no código (por exemplo, a mensagem de consentimento do Google para a Europa, feita no próprio AdSense, e a originalidade das matérias).</p>
<ul>
    <li>Edite os textos em <b>Painel › Páginas</b> e preencha editor-chefe, CNPJ e endereço para o Expediente.</li>
    <li>Em temas restritos (armas, drogas, bebidas, apostas, violência), marque <b>"Sem anúncios nesta editoria"</b> na editoria, ou <b>"Sem anúncios"</b> na matéria.</li>
    <li>Login, erros, avisos, contato e páginas institucionais nunca recebem anúncios.</li>
</ul>
<p>Nada disso garante aprovação: quem decide é o Google. Lista completa em <code>docs/adsense-conformidade.md</code>.</p>

<h2 id="posicoes">Posições e carrossel</h2>
<p class="tela">Tela: Publicidade › Posições e carrossel.</p>
<p>Define como cada posição do site exibe os anúncios: um só, alternado (rodízio), carrossel que passa sozinho, etc. Escolha o modo de cada posição e clique em <b>Salvar modos</b>. Os links <b>Anúncios</b> e <b>+</b> levam à lista ou a um novo anúncio daquela posição.</p>
<p class="help">Carrossel: marque a opção no modo da posição. Os anúncios passam sozinhos e são clicáveis.</p>

<h2 id="relatorio">Relatório de anúncios</h2>
<p class="tela">Tela: Publicidade › Relatório.</p>
<p>Mostra quantas vezes cada anúncio apareceu (impressões) e quantas vezes foi clicado, por período.</p>
<ul class="help">
    <li><b>De</b> e <b>Até</b>: período.</li>
    <li><b>Todos os anunciantes</b> e <b>Todos os anúncios</b>: filtros.</li>
    <li><b>Filtrar</b>: aplica.</li>
    <li><b>Baixar CSV</b>: planilha para abrir no Excel ou Planilhas Google.</li>
    <li><b>PDF</b>: relatório para enviar ao anunciante.</li>
</ul>

<h2 id="anunciantes">Anunciantes</h2>
<p class="tela">Tela: Publicidade › Anunciantes.</p>
<p>Cadastro das empresas que anunciam. Um anunciante pode ter vários anúncios.</p>
<table class="t">
<tr><td>+ Novo anunciante</td><td>Cadastra uma empresa.</td></tr>
<tr><td>Relatório / PDF</td><td>Mostra ou baixa o relatório do anunciante.</td></tr>
<tr><td>Editar / Salvar</td><td>Altera e guarda os dados.</td></tr>
<tr><td>Excluir</td><td>Apaga o cadastro (pede confirmação).</td></tr>
</table>
<p class="help">Campos: <b>Nome / empresa</b>, <b>CPF/CNPJ</b>, <b>Contato</b>, <b>E-mail</b>, <b>Telefone</b> e <b>Observações</b> (contrato, valores, vencimento).</p>

<h2 id="sugestoes">Envie sua notícia</h2>
<p class="tela">Tela: Leitores › Envie sua notícia. Quem vê: quem gerencia mensagens.</p>
<p>Sugestões de pauta que os leitores enviam pelo site, às vezes com foto ou vídeo.</p>
<ul class="help">
    <li><b>Abrir</b>: mostra a sugestão completa.</li>
    <li><b>Escrever notícia</b>: cria uma matéria a partir da sugestão.</li>
    <li><b>Baixar anexo</b>: baixa a foto ou o vídeo enviado.</li>
    <li><b>WhatsApp</b> e <b>e-mail</b>: falam com o leitor.</li>
    <li><b>Situação</b> (novo, em andamento, etc.) e <b>Salvar</b>: organizam a fila.</li>
    <li><b>Excluir</b>: apaga a sugestão e o anexo (pede confirmação).</li>
</ul>

<h2 id="mensagens">Fale conosco</h2>
<p class="tela">Tela: Leitores › Fale conosco.</p>
<p>Mensagens enviadas pelo formulário de contato do site. Mensagens sem leitura aparecem com um número no menu.</p>
<ul class="help">
    <li><b>Abrir</b>: lê a mensagem (ela passa a constar como lida).</li>
    <li><b>Responder por e-mail</b>: abre o programa de e-mail com o endereço do leitor.</li>
    <li><b>Excluir</b>: apaga a mensagem (pede confirmação).</li>
</ul>
<p class="help">O formulário de contato pode ser personalizado em Configurações › Formulário de contato (assuntos, campos extras e mensagem de agradecimento).</p>

<h2 id="newsletter">Newsletter</h2>
<p class="tela">Tela: Leitores › Newsletter. Quem vê: quem gerencia a newsletter.</p>
<p>Lista de quem se inscreveu para receber as notícias por e-mail, e o envio das edições.</p>
<ul class="help">
    <li><b>Baixar lista (CSV)</b>: planilha com os inscritos.</li>
    <li><b>Buscar</b>: procura um e-mail.</li>
    <li><b>Remover</b>: tira um e-mail da lista (pede confirmação).</li>
    <li><b>Enviar para N inscrito(s)</b>: envia a edição a todos os inscritos confirmados (pede confirmação).</li>
</ul>
<h3>Como montar uma edição</h3>
<ol class="help">
    <li>Escreva o <b>Assunto</b>.</li>
    <li>Escreva uma <b>Introdução</b> (opcional).</li>
    <li>Marque até 15 notícias na lista.</li>
    <li>Clique em enviar e confirme.</li>
</ol>
<p class="help">Para o envio chegar, o sistema precisa de um e-mail configurado (Configurações › Domínio e e-mail).</p>

<h2 id="usuarios">Usuários e acessos</h2>
<p class="tela">Tela: Administração › Usuários e acessos. Quem vê: quem gerencia usuários.</p>
<table class="t">
<tr><td>+ Novo usuário</td><td>Cria uma conta.</td></tr>
<tr><td>Editar</td><td>Altera os dados, o perfil ou a senha.</td></tr>
<tr><td>Excluir</td><td>Apaga a conta. Antes, escolha <b>Transferir notícias para</b> outro usuário.</td></tr>
</table>
<h3>Campos</h3>
<ul class="help">
    <li><b>Nome</b> e <b>E-mail</b> (é o login).</li>
    <li><b>Perfil de acesso</b>: veja a tabela de perfis, no começo deste manual.</li>
    <li><b>Cargo</b> (aparece na assinatura) e <b>Minibiografia</b>.</li>
    <li><b>Senha</b> e <b>Repita a senha</b>. Ao editar, deixe em branco para não mudar. O administrador troca a senha de qualquer pessoa sem precisar da senha antiga.</li>
    <li><b>Foto</b>: aparece pequena ao lado do nome nas matérias que a pessoa assina.</li>
    <li><b>Acessos desta pessoa</b> (só super administrador): seguir o perfil ou escolher os acessos um a um.</li>
    <li>Contas criadas pela migração de outro site vêm com e-mail provisório (<code>@reporter.sem-email.invalid</code>): cadastre o e-mail verdadeiro e uma senha para a pessoa entrar.</li>
</ul>

<h2 id="perfil">Meu perfil</h2>
<p class="tela">Tela: menu do seu nome (canto superior direito) › Meu perfil. Qualquer pessoa logada tem.</p>
<ul class="help">
    <li><b>Foto</b>, <b>Nome</b>, <b>E-mail</b>, <b>Cargo</b> e <b>Minibiografia</b>.</li>
    <li><b>Instagram</b>, <b>X</b> e <b>LinkedIn</b>: links que aparecem na assinatura.</li>
    <li><b>Trocar senha</b>: informe a senha atual, a nova e repita a nova.</li>
    <li><b>Salvar</b>: guarda as alterações.</li>
</ul>

<h2 id="configuracoes">Configurações (todas as abas)</h2>
<p class="tela">Tela: Administração › Configurações. Quem vê: quem gerencia configurações. As abas <b>Domínio e e-mail</b> e <b>Códigos extras</b> são só para o super administrador.</p>
<p>Cada aba tem seu próprio botão <b>Salvar</b>. Mudanças só valem depois de salvar.</p>

<h3>Geral</h3>
<ul class="help">
    <li><b>Nome do portal</b> (obrigatório) e <b>Slogan</b>.</li>
    <li><b>E-mail da redação</b>, <b>Telefone</b>, <b>WhatsApp da redação</b>, <b>Endereço</b>.</li>
    <li><b>Editor-chefe / responsável</b> e <b>CNPJ</b>: aparecem no expediente.</li>
</ul>
<h3>Logo e ícone (aba Marca)</h3>
<ul class="help">
    <li><b>O que mostrar no cabeçalho</b>: automático (logo, ou nome se não houver logo), logo e nome, ou só o nome do site (usa a fonte do tema).</li>
    <li><b>Cor do nome do site</b>: escolhe a cor do nome que aparece ao lado do logo (ou sozinho). Marque "usar a cor do tema" para voltar ao padrão.</li>
    <li><b>Espaço entre o logo e o nome do portal</b>: escolha padrão, médio, grande ou extra grande, e também se o logo fica <b>à esquerda ou centralizado</b>, separadamente para celular, tablet e computador. Vale para todos os temas.</li>
    <li><b>Logo ao lado</b>: um segundo logo (logo corrido) colocado depois do principal.</li>
    <li><b>Etiqueta de crédito nas fotos</b>: cor do fundo, cor do texto e <b>visibilidade da cor do fundo</b> e <b>visibilidade da cor da letra</b> (de 0 a 100%: quanto menor, mais a foto aparece por baixo) da etiqueta que aparece em cima das fotos da capa e do texto. Cada foto pode ter a sua própria visibilidade na janela <b>Crédito da foto</b>.</li>
    <li><b>Marca d'água na foto</b>: logo sobre a foto da capa, em um dos cantos, com tamanho ajustável.</li>
    <li><b>Posição padrão da etiqueta</b>: onde a tarja de crédito fica nas fotos (capa e texto).</li>
    <li><b>Créditos prontos</b>: lista de créditos usados sempre (um por linha). Aparecem como sugestão ao digitar o crédito; crie, edite ou apague quando quiser.</li>
    <li><b>Logo</b> e <b>Logo do rodapé</b>.</li>
    <li><b>Favicon</b>: o ícone da aba do navegador (png, jpg ou webp, até 1 MB).</li>
    <li><b>Imagem de compartilhamento</b>: a imagem que aparece quando alguém compartilha o site no WhatsApp ou nas redes.</li>
    <li>Marque <b>remover</b> para tirar uma imagem.</li>
</ul>
<h3>Domínio e e-mail (só super administrador)</h3>
<ul class="help">
    <li><b>Endereço principal do site</b>: o endereço oficial, com https (ex.: https://seusite.com.br).</li>
    <li><b>Forçar https</b>: o site só abre com cadeado de segurança.</li>
    <li><b>Levar todo acesso para o endereço principal</b>: se alguém abrir por outro endereço, é redirecionado.</li>
    <li><b>Forma de envio</b>: <i>Não enviar (só gravar no log)</i> é o padrão e não manda e-mails de verdade. Para enviar, escolha SMTP (ou sendmail).</li>
    <li><b>Preencher com</b>: um provedor conhecido (Gmail, Outlook, etc.) preenche o servidor e a porta.</li>
    <li><b>Servidor SMTP</b>, <b>Porta</b> (padrão 587), <b>Segurança</b> (TLS padrão), <b>Usuário</b> e <b>Senha</b> (guardada criptografada).</li>
    <li><b>E-mail remetente</b> e <b>Nome do remetente</b>: quem aparece como remetente.</li>
    <li><b>Avisos</b>: aviso de login, aviso de novas sugestões e de mensagens de contato, e os <b>E-mails da redação que recebem os avisos</b>.</li>
    <li><b>Enviar teste</b>: manda um e-mail de teste para confirmar a configuração. Faça isso sempre depois de configurar.</li>
</ul>
<h3>Redes sociais</h3>
<ul class="help">
    <li>Links de Facebook, Instagram, X, YouTube, TikTok, Telegram, Canal do WhatsApp, LinkedIn, Threads e Kwai. Deixe em branco o que não usa.</li>
    <li>Ícone próprio opcional por rede.</li>
    <li><b>Nossas redes sociais no fim da matéria</b>: bloco com os ícones acima, logo depois dos botões de compartilhar. Edite o título e ligue ou desligue o bloco aqui mesmo.</li>
    <li><b>Links extras</b> (até 8): nome da rede, link completo e ícone opcional.</li>
</ul>
<h3>Formulário de contato</h3>
<ul class="help">
    <li><b>Texto de abertura</b>.</li>
    <li><b>Assuntos</b>: um por linha (ex.: Denúncia, Publicidade, Sugestão).</li>
    <li><b>Quem recebe o aviso</b> e <b>Mensagem depois do envio</b>.</li>
    <li><b>Mostrar o campo Telefone/WhatsApp</b>.</li>
    <li><b>Campos extras</b> (até 12): texto, e-mail, telefone, número, data, texto longo, lista de opções ou caixa de marcar. Pode tornar obrigatório.</li>
</ul>
<h3>SEO e Google</h3>
<ul class="help">
    <li><b>Descrição do portal</b> e <b>Palavras-chave</b>.</li>
    <li><b>Google Search Console</b> e <b>Bing Webmaster</b>: códigos de verificação dos sites de busca.</li>
    <li><b>Nome da publicação no Google Notícias</b>.</li>
    <li><b>Google Analytics 4</b> (G-...), <b>Google Tag Manager</b> (GTM-...), <b>Meta Pixel</b> (só números) e <b>Google Ads</b> (AW-...). Campos conferidos antes de salvar.</li>
</ul>
<h3>Anúncios</h3>
<ul class="help">
    <li><b>Mostrar anúncios no site</b>: liga ou desliga todos.</li>
    <li><b>ID de editor do Google AdSense</b> (ca-pub-...).</li>
    <li><b>Rótulo acima dos anúncios</b> (padrão "Publicidade"; é uma exigência de transparência).</li>
    <li><b>Usar Auto ads</b> e <b>Só carregar redes depois do aceite (LGPD)</b>.</li>
    <li><b>Carregar banners só quando visíveis</b> (deixa o site mais rápido).</li>
    <li><b>Esconder para logados no painel</b>.</li>
    <li><b>Anúncio dentro do texto</b>: depois de qual parágrafo, e a cada quantos parágrafos repetir (0 = só uma vez).</li>
    <li><b>Janela (popup)</b>: some depois de quantas horas.</li>
    <li><b>Conteúdo do ads.txt</b>: exigido por algumas redes de anúncio.</li>
</ul>
<h3>Conteúdo e comentários</h3>
<ul class="help">
    <li><b>Comentários</b>: ligados (nativos) ou desligados.</li>
    <li><b>Moderação</b>: <i>todos passam por aprovação</i> ou <i>só o primeiro</i>.</li>
    <li><b>Mais lidas</b>: quantos dias considerar (padrão 7).</li>
    <li><b>Matérias relacionadas</b>: quantas mostrar (padrão 4).</li>
    <li><b>Fonte e tamanho padrão do texto</b>: a fonte e o tamanho do texto das matérias que não tiverem os seus, e a fonte usada no editor ao escrever. Em branco = o do tema.</li>
    <li><b>Fonte e tamanho padrão da linha fina</b>: vale sozinho para todas as matérias, novas e antigas, que não tiverem a sua.</li>
    <li><b>Mais segurança:</b> em Meu perfil, ligue a "Verificação em duas etapas". Depois disso o login pede também o código do aplicativo autenticador. Guarde os códigos de recuperação.</li>
    <li><b>Cor no texto:</b> no editor, selecione a palavra e use o "A" sublinhado (cor da letra) ou o "A" amarelo (cor de fundo). Escolha uma cor pronta ou "Outra cor". Para link, selecione a palavra e use 🔗.</li>
    <li><b>Banners no padrão do Google AdSense:</b> Configurações › Anúncios › "Mostrar todos os banners nos tamanhos padrão do Google AdSense". Ligado por padrão: cada banner aparece no tamanho padrão mais parecido com a imagem.</li>
    <li><b>Prévia do banner:</b> ao cadastrar um anúncio de imagem, a caixa "Pré-visualização" mostra como ele fica no computador e no celular.</li>
    <li><b>Organizar matérias antigas:</b> em Conteúdo › Organizar matérias, o sistema olha o título e o texto das matérias importadas, escolhe a editoria e liga as tags de cidade/região. Veja a prévia, desmarque o que não quiser e aplique, ou use "Organizar tudo sozinho".</li>
    <li><b>Último acesso de cada pessoa:</b> em Usuários e acessos você vê "Online agora", "há 3 horas" ou "há 12 dias" e, na ficha da pessoa, as últimas entradas com aparelho e IP. O quadro "Equipe: último acesso" da Visão geral mostra o mesmo.</li>
    <li><b>Licença do Google (AdSense):</b> Configurações › Anúncios › cole o código que o Google mostra na caixa "Colar o código do Google" e salve. O botão "Ligar anúncios do Google em todas as matérias" liga os automáticos e repete o bloco dentro do texto. Passo a passo no capítulo "Licença e verificação do Google AdSense".</li>
    <li><b>Google AdSense completo:</b> em Configurações › Anúncios informe o ID (ca-pub-...) e ligue "Colocar o código do AdSense no topo". No AdSense, o site pode ser verificado por "Snippet de código", "Metatag" ou "ads.txt". Anúncios automáticos: cadastre um anúncio do tipo "Google AdSense: anúncios automáticos". Blocos manuais: cole o código do bloco no cadastro do anúncio.</li>
    <li><b>Verificação do site:</b> em Configurações › SEO e Google há campos para os códigos do Google Search Console, Bing, Facebook/Meta, Pinterest, Yandex e TikTok, outras etiquetas meta e arquivos de verificação (como google1a2b3c.html). Cole só o que o serviço pedir e clique em verificar no serviço.</li>
    <li><b>Não achou um ajuste?</b> Em Configurações, abra "Onde fica cada ajuste?" no alto da página: cada item leva direto ao campo.</li>
    <li><b>Texto fixo no fim das matérias</b>: aparece antes do nome de quem escreveu. Defina o texto, negrito ou não, cor do fundo (azul) e da letra (branca). Matérias que já trazem esse texto no fim não ganham uma segunda cópia: o parágrafo existente só recebe o mesmo visual na tela, sem alterar o que está salvo.</li>
    <li>Caixas para ligar ou desligar: faixa <b>Urgente</b>, <b>Leia também</b>, botões de compartilhar, newsletter e <b>Envie sua notícia</b>.</li>
</ul>
<h3>Privacidade (LGPD)</h3>
<ul class="help">
    <li><b>Mostrar barra de cookies</b> e o <b>Texto da barra</b>.</li>
    <li><b>Página da política de privacidade</b>: escolha uma das páginas do portal.</li>
    <li><b>Posição da barra</b>: embaixo, embaixo à esquerda ou no centro.</li>
    <li><b>Botão aceitar</b> e <b>Botão só necessários</b>: os textos dos botões.</li>
    <li><b>Dias até pedir de novo</b> (padrão 180).</li>
    <li><b>E-mail do encarregado de dados (DPO)</b>.</li>
</ul>
<h3>Códigos extras (só super administrador)</h3>
<ul class="help">
    <li><b>Códigos no head</b>: colocados dentro do cabeçalho de todas as páginas.</li>
    <li><b>Códigos antes de body</b>: colocados no fim da página.</li>
    <li>Só cole códigos de fontes em que você confia: eles rodam no site inteiro.</li>
</ul>

<h2 id="atividades">Atividades</h2>
<p class="tela">Tela: Administração › Atividades. Quem vê: quem tem permissão de ver atividades.</p>
<p>Registro de quem fez o quê: publicou, editou, excluiu, importou, alterou configurações. Use o filtro <b>Todas as pessoas</b> e clique em <b>Filtrar</b>. O link <b>abrir</b> leva à notícia.</p>

<h2 id="backups">Backups</h2>
<p class="tela">Tela: Administração › Backups. Quem vê: quem pode fazer backups.</p>
<p>Backup é uma cópia de segurança. Pode ser do sistema inteiro, só do banco de dados, só das notícias ou só das imagens.</p>
<h3>Fazer backup agora</h3>
<ul class="help">
    <li><b>O que copiar</b>: escolha o tipo.</li>
    <li><b>Anotação</b> (opcional): um lembrete, como "antes da eleição".</li>
    <li><b>Criar backup</b>: cria a cópia. Pode levar alguns minutos em sites grandes.</li>
</ul>
<h3>Backups guardados</h3>
<ul class="help">
    <li><b>Baixar</b>: salva o arquivo no seu computador. Guarde em outro lugar, fora do servidor.</li>
    <li><b>Restaurar</b>: volta o portal àquele momento. Pede a senha. Atenção: as alterações feitas depois se perdem, e você pode ser deslogado.</li>
    <li><b>Apagar</b>: remove o backup para sempre.</li>
</ul>
<h3>Backup automático</h3>
<ul class="help">
    <li><b>Frequência</b>: desligado, diário ou semanal.</li>
    <li><b>Tipo</b> e <b>Horário</b>.</li>
    <li><b>Guardar os últimos</b>: quantos backups automáticos manter; os mais antigos são apagados.</li>
    <li><b>Avisar</b>: manda e-mail quando o backup for feito.</li>
</ul>
<h3>Enviar um backup</h3>
<p>Use <b>Enviar</b> para trazer de volta um arquivo .zip de backup feito antes, por exemplo em outro servidor.</p>
<p class="help"><b>Regra de ouro:</b> mantenha pelo menos uma cópia fora do servidor (baixe e guarde no computador ou na nuvem).</p>

<h2 id="trocar-site">Trocar o site antigo por este portal (Hostinger)</h2>
<p class="tela">Quem faz: o super administrador, junto com quem cuida da hospedagem. O passo a passo completo, com todos os detalhes, está no arquivo <code>docs/trocar-site-antigo-hostinger.md</code> do repositório no GitHub. Aqui está o roteiro.</p>
<p><b>A ideia:</b> o site antigo não é apagado nem alterado até o último minuto. O portal novo é montado e testado num endereço provisório (por exemplo <code>novo.seusite.com.br</code>), com um <b>banco de dados novo</b>. Só quando tudo estiver conferido as pastas são trocadas (15 a 30 minutos). O banco antigo nunca é tocado, então sempre dá para voltar.</p>
<h3>Só o backup da hospedagem resolve?</h3>
<p>Não. O backup da hospedagem é uma <b>rede de segurança</b>: ele devolve o site antigo do jeito que estava, mas não o transforma em portal novo. Quem traz as matérias, fotos, banners, créditos e a equipe para o padrão novo é a <b>importação do painel</b> (fase 4). A Hostinger também avisa que os backups dela não incluem arquivos .sql soltos na pasta do site, por isso você exporta o banco por conta própria (fase 1).</p>
<h3>Como as fotos e matérias vão para o portal novo</h3>
<ul class="help">
    <li><b>Caminho A, pelo servidor (o mais simples):</b> se o site antigo e o portal novo estão na mesma hospedagem, em Importar matérias você só cola o caminho do .sql e o da pasta do site antigo. Nada de enviar 4 GB.</li>
    <li><b>Caminho B, enviar pelo painel (um clique):</b> em <b>Conteúdo › Importar matérias</b>, no quadro <b>Importar o site antigo de uma vez</b> (só super administrador), escolha o .sql e o .zip do site e clique em <b>Executar importação</b>. O painel envia em partes (vários GB, retomável se a internet cair), reconhece o formato e começa a importar sozinho. Se o .zip do site já tiver o .sql dentro, pode escolher só o .zip.</li>
    <li>O Google Drive serve de cópia de segurança. O painel não lê o Drive direto: para usar o caminho B, baixe os arquivos do Drive para o aparelho e escolha-os no painel.</li>
</ul>
<table class="t">
<tr><td>0. Antes de começar</td><td>Hospedagem em dia (veja o vencimento no hPanel). Anote a versão do PHP que o site antigo usa. Este portal exige PHP 8.3 ou mais novo. Confira o espaço em disco.</td></tr>
<tr><td>1. Backups (3 camadas)</td><td><b>A:</b> hPanel › Arquivos › Backups › Criar backup. <b>B:</b> phpMyAdmin › Exportar o banco antigo em .sql (a Hostinger <u>não</u> inclui arquivos .sql nos backups dela). <b>C:</b> Gerenciador de arquivos › compactar a <code>public_html</code> em zip. Guarde em dois lugares. Nunca deixe o .sql dentro da <code>public_html</code>.</td></tr>
<tr><td>2. Preparar</td><td>Crie o subdomínio de teste, escolha PHP 8.3, crie um <b>banco novo</b> (nunca use o antigo) e envie o <code>portal-de-noticias.zip</code> para a pasta do subdomínio.</td></tr>
<tr><td>3. Instalar no endereço de teste</td><td>Abra o subdomínio e preencha o instalador (sem dados de demonstração, com o endereço provisório). Não publique matérias novas aí.</td></tr>
<tr><td>4. Importar</td><td>Conteúdo › Importar matérias › Backup do banco de dados. Caminho A: cole o caminho do .sql (numa pasta fora da <code>public_html</code>) e o da pasta do site antigo. Caminho B: quadro <b>Importar o site antigo de uma vez</b> › <b>Executar importação</b>. Anote quantas matérias a tela diz que há no backup.</td></tr>
<tr><td>5. Conferir</td><td>Número de matérias, 10 matérias de épocas diferentes, vídeos, tarjas de crédito, menu, banners e posições, logo, usuários da equipe, links antigos, celular, Monitoramento, backup Completo do portal novo.</td></tr>
<tr><td>6. A troca</td><td>Redação para de publicar no site antigo; <b>recarga final</b> (exporte e importe o banco antigo de novo: só as matérias novas entram); backup; no Gerenciador de arquivos (com arquivos ocultos visíveis) mova tudo da <code>public_html</code>, menos a pasta do portal, para <code>site-antigo</code>, e depois mova o conteúdo da pasta do portal para a <code>public_html</code>; troque <code>APP_URL</code> no <code>.env</code>; em Configurações › Domínio e e-mail ponha o endereço verdadeiro; Sistema › Limpar caches; hPanel › Limpar cache; crie o cron.</td></tr>
<tr><td>7. Depois</td><td>Backup automático diário (Backups), mapa do site no Google Search Console, apagar o subdomínio de teste, guardar <code>site-antigo</code> e os .sql por pelo menos 30 dias.</td></tr>
<tr><td>8. Voltar atrás</td><td>Antes de voltar, faça um backup <b>Só as matérias</b> do portal novo. Depois mova a <code>public_html</code> para <code>portal-novo</code>, mova <code>site-antigo</code> de volta para <code>public_html</code> e volte o PHP para a versão anotada. O portal novo fica guardado para uma nova tentativa.</td></tr>
</table>
<p class="help"><b>Cuidado com o PHP:</b> se a hospedagem aplicar a versão ao domínio inteiro, trocar para 8.3 muda também o site antigo que está no ar. Depois de trocar, abra o site antigo e navegue. Se quebrar, volte a versão e importe no seu computador (Plano B do guia): faça um backup Completo lá e restaure aqui em Backups.</p>

<h2 id="monitoramento">Monitoramento</h2>
<p class="tela">Tela: Administração › Monitoramento. Quem vê: só o super administrador.</p>
<p>Mostra a saúde do servidor: espaço em disco, erros recentes, versão do PHP, certificado de segurança e os últimos dias.</p>
<ul class="help">
    <li><b>Verificação do servidor</b>: lista o que está bem e o que precisa de atenção.</li>
    <li><b>Últimos erros registrados</b>: <b>Limpar registro de erros</b> apaga o registro de erros (pede confirmação). Faça isso só depois de anotar o que precisava.</li>
    <li><b>Certificado de segurança (https)</b>: mostra o vencimento e se o navegador confia no certificado. <b>Conferir de novo</b> atualiza a leitura. <b>Renovar agora</b> pede a renovação (só na VPS, uma vez por dia; leva até 5 minutos).</li>
    <li><b>Espaço usado pelo portal</b>: link para gerenciar os backups.</li>
</ul>
<h3>Alertas por e-mail</h3>
<ul class="help">
    <li><b>Avisar</b>: liga os alertas.</li>
    <li><b>Avisar quando o disco passar de</b> (padrão 90%).</li>
    <li><b>E-mails que recebem os alertas</b>: se ficar vazio, usa os e-mails de aviso da redação.</li>
    <li><b>Salvar</b>: guarda.</li>
</ul>

<h2 id="atualizacoes">Atualizações</h2>
<p class="tela">Tela: Administração › Atualizações. Quem vê: só o super administrador.</p>
<p>Atualiza o sistema para uma versão nova. Só as partes que mudaram são trocadas. Antes de cada atualização, o sistema faz backup do banco e guarda cópia dos arquivos que vão mudar. Não mexe nas matérias, fotos, usuários nem configurações.</p>
<h3>Botões</h3>
<table class="t">
<tr><td>Verificar agora</td><td>Consulta o GitHub agora (sem esperar o intervalo automático).</td></tr>
<tr><td>Baixar e conferir o que muda</td><td>Aparece quando há versão nova: baixa e mostra a lista do que vai mudar, sem instalar ainda.</td></tr>
<tr><td>Instalar a versão X</td><td>Instala. Pede a senha e confirmação.</td></tr>
<tr><td>Enviar e conferir</td><td>Para atualizar com um pacote .zip que você recebeu (útil se o servidor não acessa o GitHub).</td></tr>
<tr><td>Desfazer</td><td>Volta a versão anterior (arquivos e banco). Pede a senha. Tudo que foi feito depois se perde.</td></tr>
<tr><td>Salvar</td><td>Guarda as configurações de origem.</td></tr>
</table>
<h3>Configurações de origem</h3>
<ul class="help">
    <li><b>Repositório no GitHub</b>: deixe vazio para o oficial.</li>
    <li><b>Origem das versões</b>: <i>Automática</i> (padrão), <i>Só releases</i> ou <i>Código da branch</i>.</li>
    <li><b>Branch</b>: vazio = principal.</li>
    <li><b>Token de acesso</b>: só para repositório privado. Fica guardado criptografado.</li>
    <li><b>Verificar sozinho e avisar por e-mail</b>: padrão ligado.</li>
</ul>
<p class="help">Repositório público: não precisa de token. Repositório privado: cadastre um token somente leitura. Se o token vencer, o painel avisa.</p>
<p class="help"><b>Quando aparece uma atualização?</b> Só quando o <b>número da versão</b> do sistema no GitHub fica maior que o instalado (aparece em "Versão instalada"). Código novo sem número novo não aparece aqui.</p>
<p class="help"><b>"Limite de consultas do GitHub atingido":</b> sem token, o GitHub permite 60 consultas por hora por internet, e cada clique em <b>Verificar agora</b> gasta algumas. O painel continua conferindo a versão por outro caminho, que não gasta essa cota. Se ainda assim o aviso aparecer, espere uma hora ou cadastre um token somente leitura (GitHub › Configurações › Developer settings › Fine-grained tokens › permissão <i>Contents: Read-only</i>).</p>

<h2 id="sistema">Sistema</h2>
<p class="tela">Tela: Administração › Sistema. Quem vê: só o super administrador.</p>
<ul class="help">
    <li><b>Limpar caches</b>: limpa a memória do sistema. Use quando uma alteração não aparecer no site.</li>
    <li><b>Otimizar</b>: deixa o sistema mais rápido. Rode depois de atualizar.</li>
    <li><b>Cron</b>: mostra a linha que o servidor precisa para rodar as tarefas automáticas (veja a próxima seção).</li>
</ul>

<h2 id="automatico">O que roda sozinho</h2>
<p>O servidor precisa de uma tarefa agendada (cron) que roda o comando <code>php artisan schedule:run</code> a cada minuto. Sem ela, nada automático acontece. A tela <b>Sistema</b> mostra a linha exata para o seu servidor (na Hostinger, sem os símbolos <code>&gt;&gt;</code> e <code>2&gt;&amp;1</code>, que o hPanel não aceita).</p>
<table class="t">
<tr><td>Fontes automáticas</td><td>A cada 5 minutos, busca as fontes cujo intervalo já passou.</td></tr>
<tr><td>Backup automático</td><td>De hora em hora, cria o backup conforme a configuração.</td></tr>
<tr><td>Monitoramento</td><td>De hora em hora, grava medidas do servidor e atualiza os alertas.</td></tr>
<tr><td>Verificação de atualização</td><td>A cada 6 horas, confere se há versão nova e avisa por e-mail.</td></tr>
<tr><td>Manchetes "Urgente"</td><td>A cada 5 minutos, tira do "Urgente" as notícias cujo prazo acabou.</td></tr>
<tr><td>Limpeza e fila</td><td>Processa a fila de e-mails e apaga estatísticas muito antigas, uma vez por semana.</td></tr>
</table>

<h2 id="problemas">Problemas comuns</h2>
<table class="t">
<tr><td>Não vejo uma tela do menu</td><td>Seu perfil não tem permissão. Peça a um administrador.</td></tr>
<tr><td>Alterei algo e o site não mudou</td><td>Confira se salvou. Depois, em Sistema, use <b>Limpar caches</b>.</td></tr>
<tr><td>A fonte não traz nada</td><td>Use <b>Testar fonte</b> para ver o motivo. Confira o endereço e os filtros de palavras.</td></tr>
<tr><td>Adição em massa parou no meio</td><td>Veja a lista de resultados: as que deram "ok" já estão no portal. Cole de novo só os links com "não".</td></tr>
<tr><td>Importação deu erro de tamanho</td><td>Arquivo grande demais para o navegador: use <code>php artisan portal:import</code> no servidor.</td></tr>
<tr><td>Foto não aparece</td><td>Confira se a imagem foi enviada na biblioteca e se o arquivo não foi excluído.</td></tr>
<tr><td>Não chega e-mail</td><td>Em Configurações › Domínio e e-mail, confira a forma de envio e clique em <b>Enviar teste</b>.</td></tr>
<tr><td>Atualizações diz "Sistema atualizado" mas o código mudou no GitHub</td><td>O sistema só avisa quando o número da versão sobe. Quem publica a atualização precisa subir a versão.</td></tr>
<tr><td>Atualizações mostra "Limite de consultas do GitHub"</td><td>Espere uma hora ou cadastre um token somente leitura na mesma tela.</td></tr>
<tr><td>Aparece "atualização disponível" e não instala</td><td>Veja o aviso no painel. Atualização só funciona com o acesso correto ao GitHub (token, se privado).</td></tr>
</table>

<h2 id="glossario">Glossário</h2>
<table class="t">
<tr><td>Rascunho</td><td>Notícia salva que ainda não está no site.</td></tr>
<tr><td>Revisão</td><td>Notícia aguardando um editor.</td></tr>
<tr><td>Agendada</td><td>Notícia que vai ao ar numa data futura.</td></tr>
<tr><td>Arquivada</td><td>Notícia tirada do site, mas guardada.</td></tr>
<tr><td>Lixeira</td><td>Notícia excluída que pode ser restaurada.</td></tr>
<tr><td>Chapéu</td><td>Palavra pequena acima do título.</td></tr>
<tr><td>Linha fina</td><td>Subtítulo, logo abaixo do título.</td></tr>
<tr><td>Editoria</td><td>Seção do portal (Política, Esportes...).</td></tr>
<tr><td>Tag</td><td>Palavra-chave de um assunto.</td></tr>
<tr><td>Fonte automática</td><td>Site de onde o portal traz matérias sozinho.</td></tr>
<tr><td>Cron</td><td>Tarefa agendada do servidor que roda o portal de tempos em tempos.</td></tr>
<tr><td>Backup</td><td>Cópia de segurança do portal.</td></tr>
<tr><td>SMTP</td><td>Forma de enviar e-mails pelo servidor de um provedor.</td></tr>
<tr><td>https</td><td>Conexão segura (com cadeado) entre o leitor e o site.</td></tr>
<tr><td>LGPD</td><td>Lei brasileira de proteção de dados pessoais.</td></tr>
<tr><td>Token</td><td>Senha de acesso específica para uma ferramenta (ex.: GitHub).</td></tr>
</table>

</div>

@endsection
