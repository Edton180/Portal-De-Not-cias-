# Manual do painel

> **Novidade 1.4.0:** o manual completo, tela por tela, fica dentro do painel, no item **Manual do sistema** da barra lateral (Painel). Este arquivo é a versão resumida para leitura fora do sistema.


Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

> **Rádio, TV, clima, podcast e botões:** veja o guia [Rádio e TV ao vivo](../radio-tv-ao-vivo.md), incluindo a **rádio própria (AutoDJ)**, em que você envia as músicas e o portal as toca sozinho.

Este manual percorre a barra lateral do painel, item por item, na ordem em que aparece. Cada item tem uma
captura de tela, para que serve, como usar e quem vê. Cada pessoa só vê os itens que o perfil dela permite
(veja [Usuários e acessos](#usuários-e-acessos)).

O painel fica em `https://seu-portal/painel`; o login, em `https://seu-portal/entrar`.

## Sumário

- **Painel:** [Visão geral](#visão-geral)
- **Conteúdo:** [Notícias](#notícias) · [Escrever notícia](#escrever-notícia) ·
  [Cobertura ao vivo](#cobertura-ao-vivo) · [Editorias](#editorias) · [Tags](#tags) · [Imagens](#imagens) ·
  [Comentários](#comentários) · [Páginas](#páginas) · [Importar matérias](#importar-matérias) ·
  [Fontes automáticas](#fontes-automáticas) · [Adicionar em massa](#adicionar-em-massa)
- **Organização do site:** [Página inicial](#página-inicial) · [Menus e abas](#menus-e-abas) ·
  [Temas e cores](#temas-e-cores)
- **Publicidade:** [Anúncios](#anúncios) · [Posições e carrossel](#posições-e-carrossel) ·
  [Relatório](#relatório) · [Anunciantes](#anunciantes)
- **Leitores:** [Envie sua notícia](#envie-sua-notícia) · [Fale conosco](#fale-conosco) ·
  [Newsletter](#newsletter)
- **Administração:** [Usuários e acessos](#usuários-e-acessos) · [Configurações](#configurações) ·
  [Atividades](#atividades) · [Backups](#backups) · [Monitoramento](#monitoramento) · [Atualizações](#atualizações) · [Sistema](#sistema) ·
  [Meu perfil](#meu-perfil)
- [Login e senha](#login-e-senha) · [Capturas de tela](#capturas-de-tela)

---

## Painel

### Visão geral

![Visão geral](../screenshots/painel/01-visao-geral.png)

**Para que serve:** o resumo do dia ao entrar.

- **Leituras hoje** e nos últimos 30 dias (gráfico por dia; passe o mouse nas barras).
- **Publicadas hoje**, **aguardando revisão**, **comentários para moderar**, **sugestões de leitores** e
  **impressões/cliques de anúncios** do dia.
- **Mais lidas hoje**, **fila de revisão** (para editores), **minhas notícias recentes** e **agendadas**.

**Quem vê:** todos (os números de cada área aparecem conforme o perfil).

---

## Conteúdo

### Notícias

![Notícias](../screenshots/painel/02-noticias.png)

**Para que serve:** todas as matérias. Repórteres e colunistas veem só as próprias.

- **Abas:** Todas, Publicadas, Agendadas, Em revisão, Rascunhos, Arquivadas e Lixeira, com a quantidade.
- **Filtros:** título, chapéu ou número; editoria; tipo (notícia, opinião, ao vivo, vídeo); autor.
- **Marcas na lista:** Manchete, Urgente, Ao vivo/Vídeo/Opinião, Patrocinado e comentários para moderar.
- **Ações em lote** (marque as caixinhas): publicar, marcar/tirar das manchetes, tirar do "Urgente",
  arquivar, voltar para rascunho, lixeira, restaurar e excluir para sempre.
- **Ver / Prévia** e **Copiar link** (o link curto `/n/123`, ótimo para WhatsApp).
- **Prévia salva:** **Ver / Prévia** abre a matéria como ela está salva no banco. Rascunho, em revisão
  e agendada só abrem para quem pode editar aquela matéria; para qualquer outra pessoa, dá 404. O link
  curto `/n/123` continua sem funcionar para rascunho — use o endereço completo da matéria.

**Quem vê:** quem escreve (próprias) e editores (todas).

### Escrever notícia

![Escrever notícia](../screenshots/painel/03-escrever-noticia.png)

**Campos principais:**

| Campo | Para quê |
|---|---|
| Chapéu | Texto curto acima do título (ex.: "Eleições 2026"). Sem chapéu, aparece a editoria. |
| Tipo | Notícia, Opinião/coluna, Ao vivo ou Vídeo. |
| Título | Com contador (ideal até 110 caracteres). |
| Linha fina | O subtítulo. Tem fonte e tamanho próprios (padrão do site em Configurações › Conteúdo; vale para matérias novas e antigas). |
| Texto | Editor com intertítulos (T2/T3), negrito, itálico, links, listas, citação, linha, imagem, vídeo/rede social, "Leia também", desfazer e HTML. |

**Editor de texto:**
- **🖼 Imagem:** escolhe da biblioteca ou envia do computador; pede a legenda. Também dá para **arrastar** a
  imagem para dentro do texto. Quantas fotos quiser, em qualquer ponto, de **qualquer formato e tamanho** —
  deitada, em pé, quadrada ou panorâmica: a foto aparece **inteira, sem cortes** (a foto em pé fica
  centralizada numa altura confortável).
- **🎬 Vídeo:** vídeo enviado do computador (MP4, WebM ou MOV), tocando no próprio site, em pé ou deitado.
  Também dá para arrastar o arquivo de vídeo para o texto.
- **▶ Vídeo das redes:** cole o link do **Instagram, TikTok, YouTube** (inclusive Shorts e lives),
  **Facebook**, X, Vimeo, Spotify ou Google Maps e escolha:
  - **Abrir na rede social** — no site aparece só a imagem do vídeo com o botão de play e a marca da rede;
    o clique leva ao vídeo no Instagram, TikTok, YouTube ou Facebook (as visualizações vão para a sua página).
    Formato automático (Reels, TikTok e Shorts ficam em pé) ou escolhido. A imagem vem sozinha do YouTube e
    do TikTok; para Instagram e Facebook escolha uma imagem (um print do vídeo) ou será usada a capa da matéria.
  - **Tocar aqui no site** — o vídeo ou a publicação aparece dentro da matéria com o player oficial.
- **Leia também:** link destacado para outra matéria.

![Editor com fotos e vídeos](../screenshots/painel/45-editor-fotos-e-videos.png)

![Vídeo das redes](../screenshots/painel/46-video-das-redes.png)
- **Colar do Word ou do WhatsApp:** a formatação extra é limpa ao salvar.
- O rodapé do editor mostra palavras e tempo de leitura. Sair sem salvar pede confirmação.

**Coluna da direita:**
- **Publicação:** data e hora (em branco = agora; **data passada = matéria antiga**, para migração;
  **data futura = agendada**), autor e botões **Publicar/agendar**, **Salvar rascunho** e **Arquivar**.
  Repórteres veem **Enviar para revisão**.
- **"Atualizado em"** (matérias já publicadas): marque ou desmarque **Mostrar ao leitor que a matéria foi
  atualizada** e escolha **registrar a atualização agora**, **manter a data atual** ou **usar uma data
  específica**. Desmarcado, a correção não aparece para o leitor nem para o Google.
- **Editoria e assuntos:** editoria (com subeditorias), tags separadas por vírgula e local.
- **Imagem de capa:** enviar ou escolher da biblioteca (qualquer foto, que aparece inteira, sem cortes),
  legenda, crédito e **vídeo principal** (link do YouTube, Instagram, TikTok, Facebook... no lugar da foto;
  sem foto, a imagem do vídeo vira a capa). Em **Ao clicar no vídeo** escolha **Tocar aqui no site** ou
  **Abrir na rede social** — ideal para a matéria de vídeo publicada no Instagram, TikTok e YouTube: no site
  fica só a imagem com o play, e o clique leva à rede.

  ![Matéria de vídeo que abre na rede](../screenshots/site/17-materia-de-video-abre-na-rede.png)
- **Destaque e opções:** Manchete, Destaque, **Urgente** (por quantas horas), Conteúdo patrocinado (com o
  nome do patrocinador), **Sem anúncios nesta matéria** e Permitir comentários.

**Embaixo:** SEO (título e descrição para o Google, resumo, fonte, endereço) e **Versões anteriores** (as 30
últimas gravações, com **Restaurar**).

**Botões do topo:** Ver no site / Pré-visualizar, **Pré-visualizar ao vivo**, **Copiar link** e **Duplicar**.

**Pré-visualização da matéria**

- **Pré-visualizar ao vivo:** abre a matéria como ela ficará no site — mesmo tema, mesmo texto, capa,
  vídeo e editoria — e atualiza sozinha enquanto você digita (cerca de 1 segundo depois de parar).
  Nada é salvo: fechar a prévia e continuar escrevendo não cria versão nem muda a matéria. A capa
  escolhida no computador é enviada primeiro para a biblioteca, para aparecer na prévia.
- **Salvar rascunho e pré-visualizar:** salva o rascunho e abre a prévia da matéria salva em outra aba.
  É a prévia "oficial": a matéria já está no banco, com o endereço dela.
- **Ver no site / Pré-visualizar:** abre a matéria salva no site, em outra aba. Rascunho, em revisão e
  agendada só abrem para quem está logado e pode editar aquela matéria; para o resto do mundo, dá 404
  e a página não entra no Google.
- O link curto `/n/123` (botão **Copiar link**) só funciona depois de publicada; para rascunho, ele dá
  404. Na prévia ao vivo, anúncios e contagem de leituras ficam desligados, e comentários e botões de
  compartilhar ficam escondidos.

### Cobertura ao vivo

![Cobertura ao vivo](../screenshots/painel/04-cobertura-ao-vivo.png)

Crie a notícia com o tipo **Ao vivo** (ou o botão **● Ao vivo** na lista). Depois de salvar, aparece o
quadro **Publicar atualização ao vivo** no fim da página: título (opcional), foto (opcional), texto e
**Fixar no topo**. A tela do leitor busca as novidades a cada 30 segundos, sem recarregar. Cada atualização
pode ser fixada, desafixada ou removida.

### Editorias

![Editorias](../screenshots/painel/05-editorias.png)

- **Arraste** (ou ↑ ↓) para mudar a ordem: é a ordem das abas quando o menu não foi montado à mão.
- Cada editoria tem nome, endereço, **editoria mãe** (para subeditorias, como Região › cidades), cor,
  descrição, formato do bloco na página inicial, "aparece no menu", "pode aparecer na página inicial",
  ativa e SEO.
- Para excluir, escolha para qual editoria vão as notícias dela.
- Endereços usados pelo sistema (painel, busca, tag...) não podem virar editoria.

**Quem vê:** editores e administradores.

### Tags

![Tags](../screenshots/painel/06-tags.png)

Assuntos das notícias, com a quantidade de matérias. Renomear uma tag para o nome de outra **junta as
duas**.

### Imagens

![Imagens](../screenshots/painel/07-imagens.png)

![Imagens e vídeos](../screenshots/painel/47-imagens-e-videos.png)

Biblioteca de fotos e vídeos. Envie até 20 de uma vez, com descrição e crédito.

- **Fotos de qualquer formato e tamanho:** JPG, PNG, WebP, GIF, BMP, AVIF e — com a extensão Imagick no
  servidor — HEIC do iPhone e TIFF (pelo navegador do iPhone a foto já chega em JPG). Deitada, em pé,
  quadrada ou panorâmica: **nada é cortado**. Fotos enormes são só reduzidas (lado maior até 2400 px,
  ajustável com `IMAGE_MAX` no `.env`), mantendo a proporção, e ganham versões WebP leves para as listas e o celular.
- **Vídeos:** MP4, WebM ou MOV até 300 MB (`VIDEO_MAX_MB`; o limite de envio do PHP da hospedagem também
  vale). Com o ffmpeg no servidor, a primeira imagem do vídeo vira a capa.
- **Copiar link** e **Excluir** em cada item.

**Fotos sem corte em todo o site:** nas listas, manchetes e cartões o quadro tem tamanho fixo (para a página
não ficar desalinhada), mas a foto aparece inteira dentro dele, com o espaço que sobra preenchido pela
própria foto desfocada. Na matéria, a capa e as fotos do texto aparecem inteiras.

| | |
|---|---|
| ![Capa em pé na página inicial](../screenshots/site/18-capa-sem-corte-na-inicial.png) | ![Fotos e vídeos na matéria](../screenshots/site/16-fotos-e-videos-na-materia.png) |

### Comentários

![Comentários](../screenshots/painel/08-comentarios.png)

Abas Aguardando, Aprovados, Spam e Todos. Aprovar, marcar como spam ou excluir um a um ou em lote. Em
**Configurações › Conteúdo**, escolha aprovar todos à mão ou só o primeiro de cada leitor.

**Quem vê:** moderadores, editores e administradores.

### Páginas

![Páginas](../screenshots/painel/09-paginas.png)

Quem somos, Expediente, Anuncie, Política de privacidade, Termos de uso, Trabalhe conosco e outras, com o
mesmo editor das notícias. As marcadas "Mostrar no rodapé" entram na coluna Institucional.

### Importar matérias

![Importar matérias](../screenshots/painel/10-importar.png)

Traz o arquivo do site antigo (WordPress, planilha CSV ou feed RSS) mantendo as **datas originais**,
editorias, tags, autores e capas. Guia completo: [Migração](../migracao.md). Para substituir um site que já está no ar: [Trocar o site antigo](../trocar-site-antigo-hostinger.md).

### Fontes automáticas

![Fontes automáticas](../screenshots/painel/39-fontes-automaticas.png)

Sites de onde o portal traz matérias sozinho: **feed RSS/Atom**, **site em WordPress** ou **mapa do site**.
Em **+ Nova fonte** escolha o tipo, cole o endereço e defina editoria, autor, se entram como rascunho,
revisão ou publicadas, de quanto em quanto tempo buscar, o máximo por busca, palavras obrigatórias ou
proibidas, texto completo, foto baixada, crédito com link e data original. **Testar fonte** mostra o que
vai vir sem gravar; **Buscar agora** roda na hora; **Pausar/Ligar** controla a busca automática. A mesma
matéria nunca entra duas vezes.

![Nova fonte](../screenshots/painel/40-nova-fonte.png)

![Testar fonte](../screenshots/painel/41-testar-fonte.png)

### Adicionar em massa

![Adicionar em massa](../screenshots/painel/43-resultado-em-massa.png)

Cole até 50 links de matérias: o portal abre cada uma e monta a notícia com título, linha fina, texto
limpo (sem menus, propagandas e "leia também"), foto, data, editoria e tags, com crédito e link para o
original. O resultado mostra o que entrou e o que não entrou. Guia completo:
[Fontes automáticas e adicionar em massa](../importacao-automatica.md).

Na lista de **Notícias**, o filtro `?fonte=` (link da coluna **Trazidas**) mostra as matérias de cada fonte:

![Matérias de uma fonte](../screenshots/painel/44-materias-importadas.png)

---

## Organização do site

### Página inicial

![Página inicial](../screenshots/painel/11-pagina-inicial.png)

A capa do portal é uma lista de **seções**:

| Seção | O que mostra |
|---|---|
| Manchetes | A principal e as chamadas ao lado, no formato do tema ou escolhido (Clássico, Revista, Jornal, Compacto) |
| Destaques em grade | Notícias marcadas como destaque, em 2, 3 ou 4 colunas |
| Últimas notícias | Lista com horário, com coluna lateral (mais lidas, newsletter e anúncios) |
| Mais lidas | Ranking numerado |
| Bloco de editoria | Notícias de uma editoria: grade, uma grande + lista, lista, faixa colorida ou carrossel |
| Bloco de assunto (tag) | Cobertura especial ("Eleições", "COP30") com cor própria |
| Vídeos (carrossel) | Notícias do tipo vídeo ou com vídeo |
| Colunistas / opinião | Artigos com a foto do colunista |
| Ao vivo agora | Coberturas ao vivo dos últimos 3 dias |
| Anúncio | Uma posição de anúncio (banner, carrossel, AdSense...) |
| Newsletter | Caixa de inscrição |
| Envie sua notícia | Chamada com botão e WhatsApp da redação |
| Texto livre | Aviso ou texto com links e imagens |

- **Arraste** pela alça ⠿ (ou ↑ ↓) para ordenar; **Desligar** esconde sem apagar; **Editar** abre os
  campos da seção (título, quantidade, editoria, formato, posição de anúncio...).
- **Modelos prontos de organização:** Grande portal, Portal regional, Revista e Enxuto. Aplicar troca todas
  as seções de uma vez.
- Destaques e blocos de editoria não repetem as notícias que já estão nas manchetes.

![Editar seção](../screenshots/painel/11b-editar-secao.png)

### Menus e abas

![Menus e abas](../screenshots/painel/12-menus.png)

Três menus: **principal** (as abas de editorias), **barra do topo** e **rodapé**. Cada item leva a uma
editoria, uma página ou um link, com texto próprio, **submenu** (escolha "Dentro de") e abrir em outra aba.
Arraste para ordenar. Com o menu principal vazio, o site mostra as editorias marcadas "aparece no menu".

### Temas e cores

![Temas](../screenshots/painel/13-temas.png)

8 temas prontos; **Ativar** troca na hora. **Personalizar** muda as 16 cores, o formato das manchetes, o
cabeçalho, as fontes, os cantos e aceita CSS próprio. Guia: [Temas](../temas.md).

![Personalizar tema](../screenshots/painel/14-personalizar-tema.png)

---

## Publicidade

Guia completo: [Anúncios](../anuncios.md).

### Anúncios

![Anúncios](../screenshots/painel/15-anuncios.png)

Lista com miniatura, tipo, anunciante, posição, período, situação (No ar, Agendado, Encerrado, Pausado,
Limite atingido), impressões, cliques e CTR. **Pausar/Ligar**, **Duplicar** e **Editar**.

![Novo anúncio](../screenshots/painel/16-novo-anuncio.png)

No cadastro: nome, anunciante, posição (com o tamanho sugerido), tipo (banner, AdSense, Ad Manager ou
código), início e fim, aparelhos, editorias, **só nestas matérias**, só na página inicial, peso, tamanho,
limites e ativo.

### Posições e carrossel

![Posições](../screenshots/painel/17-posicoes-carrossel.png)

Para cada posição: **Rodízio**, **Carrossel** (todos passando sozinhos, sem limite, cada banner com o link do
anunciante) ou **Empilhados**, e o tempo de troca.

### Relatório

![Relatório](../screenshots/painel/18-relatorio-anuncios.png)

Impressões, cliques e CTR por período, anunciante e anúncio, com gráfico por dia, **CSV** e **PDF**.

### Anunciantes

![Anunciantes](../screenshots/painel/19-anunciantes.png)

Cadastro dos clientes (contato, CPF/CNPJ, observações de contrato) com atalhos para o relatório e o PDF de
cada um.

---

## Leitores

### Envie sua notícia

![Envie sua notícia](../screenshots/painel/20-envie-sua-noticia.png)

Pautas, fotos, vídeos e áudios enviados pelos leitores. Situações: Nova, Em apuração, Virou notícia e
Descartada. Abra para ler, baixar o anexo, chamar no WhatsApp e ver se o leitor autorizou o crédito. A
redação recebe aviso por e-mail (Configurações › Domínio e e-mail).

### Fale conosco

![Fale conosco](../screenshots/painel/21-fale-conosco.png)

Mensagens do formulário de contato (não lidas em negrito), com os campos extras e o botão **Responder por
e-mail**. O formulário é configurado em **Configurações › Formulário de contato**.

### Newsletter

![Newsletter](../screenshots/painel/22-newsletter.png)

Inscritos (confirmados, aguardando e cancelados), busca, **Baixar lista (CSV)** e **Enviar newsletter**:
assunto, introdução e as notícias marcadas. O envio vai para a fila (precisa do cron) e cada e-mail tem o
link de cancelar.

---

## Administração

### Usuários e acessos

![Usuários](../screenshots/painel/23-usuarios.png)

| Perfil | O que faz |
|---|---|
| **Super admin** | Dono do sistema: tudo, inclusive domínio, e-mail, códigos extras, sistema e outros administradores. Não pode ser excluído nem rebaixado. |
| **Dono / Administrador** | Dono do portal: usuários (menos administradores), configurações, temas, página inicial, anúncios e todo o conteúdo. |
| **Editor** | Edita e publica qualquer notícia; editorias, tags, imagens, comentários, páginas, menus, página inicial, newsletter, mensagens e importação. |
| **Repórter** | Escreve e envia para revisão; só edita as próprias enquanto não foram publicadas. |
| **Colunista** | Como o repórter, com o tipo Opinião. |
| **Moderador** | Comentários, Fale conosco e Envie sua notícia. |
| **Comercial** | Anúncios, anunciantes, relatórios e imagens. |

A tela traz a tabela completa de permissões. Ninguém muda o próprio perfil nem exclui a própria conta. Ao
excluir alguém, as notícias vão para outra pessoa (prefira **desativar**).

### Configurações

| Aba | O que tem |
|---|---|
| Geral | Nome, slogan, e-mail, telefone, WhatsApp da redação, endereço, editor-chefe e CNPJ (rodapé e expediente) |
| Logo e ícone | Logo do cabeçalho, logo do rodapé, favicon e imagem padrão para redes sociais |
| **Domínio e e-mail** (super admin) | Endereço oficial do site, forçar https, e-mail (SMTP com modelos para **Gmail/Google Workspace**, Outlook, Hostinger, Zoho, SendGrid, Brevo, cPanel), remetente, **aviso de login**, avisos à redação e **Enviar teste** |
| Redes sociais | 10 redes com **ícone próprio opcional** e até 8 links extras com ícone (Spotify, app, rádio...) |
| Formulário de contato | Texto de abertura, assuntos, destinatário, mensagem de sucesso e até 12 **campos extras** (texto, e-mail, telefone, número, data, lista, caixa) |
| SEO e Google | Descrição, palavras-chave, Search Console, Bing, nome no Google Notícias, **Analytics 4**, Tag Manager, Meta Pixel e **Google Ads** |
| Anúncios | Ligar/desligar, ID do AdSense, anúncios automáticos, consentimento, carregamento sob demanda, esconder para logados, parágrafo do anúncio no texto, frequência da janela e **ads.txt** |
| Conteúdo e comentários | Comentários e moderação, período das mais lidas, "Veja também", "Leia também", botões de compartilhar, Urgente, newsletter e "Envie sua notícia" |
| **Privacidade (LGPD)** | Barra de cookies (ligar, texto, botões, posição, prazo), página da política e e-mail do encarregado (DPO) |
| Códigos extras (super admin) | Códigos antes de `</head>` e antes de `</body>` |

![Domínio e e-mail](../screenshots/painel/26-config-dominio-email.png)

**E-mail com Gmail ou Google Workspace:** ative a verificação em duas etapas da conta Google, crie uma
**senha de app** (myaccount.google.com › Segurança › Senhas de app), escolha "Gmail / Google Workspace" em
"Preencher com", use o e-mail como usuário e a senha de app como senha. Salve e clique em **Enviar teste**.

### Atividades

![Atividades](../screenshots/painel/34-atividades.png)

Quem entrou, publicou, editou, apagou, importou ou mudou configurações, com data e IP. Filtro por pessoa.

### Backups

![Backups](../screenshots/painel/37-backups.png)

(Dono e Super admin.) **Fazer backup agora**: completo (banco + imagens), só o banco, só as matérias ou
só as imagens. **Backup automático**: todo dia ou toda semana, no horário escolhido, guardando os últimos
N. Na lista: **Baixar**, **Restaurar** (pede a senha e faz uma cópia do banco atual antes) e **Apagar**.
**Enviar um backup** traz um arquivo de outro servidor. Guia completo: [Backup e restauração](../backup.md).

### Monitoramento

![Monitoramento](../screenshots/painel/38-monitoramento.png)

(Super admin.) Disco, memória e processador ao vivo, tipo de servidor (VPS, cPanel, localhost), gráficos
dos últimos 7 dias, verificação do servidor com a solução de cada problema, espaço usado pelo portal,
últimos erros e **alertas por e-mail**. Guia completo: [Monitoramento do servidor](../monitoramento.md).

### Atualizações

![Atualizações](../screenshots/painel/50-atualizacoes.png)

(Super admin.) Mostra a versão instalada e a última publicada, com as novidades. **Baixar e conferir o que
muda** baixa o pacote e lista os arquivos alterados, novos e removidos e as mudanças do banco — sem alterar
nada. **Instalar** (com a senha) troca só o que mudou, com backup antes e retorno automático se algo falhar.
**Desfazer** volta uma das 3 últimas atualizações. **Atualizar com um pacote** serve para servidores sem
acesso ao GitHub. Guia completo: [Atualizações](../atualizacoes.md).

### Sistema

![Sistema](../screenshots/painel/35-sistema.png)

(Super admin.) Versões do portal, do Laravel e do PHP, banco, servidor, limites, disco, fila, e-mail e a
linha do cron. **Limpar caches** e **Otimizar**.

### Meu perfil

![Meu perfil](../screenshots/painel/36-meu-perfil.png)

Foto, nome, e-mail, cargo, minibiografia e redes (aparecem na assinatura e na página do autor) e troca de
senha.

---

## Login e senha

![Login](../screenshots/painel/00-login.png)

- **Esqueci a senha** envia um link (vale 60 minutos) para criar outra.
- Cada login gera um **e-mail de aviso** com data, IP e navegador (pode ser desligado em Domínio e e-mail).
- Depois de 5 tentativas erradas, o acesso daquele e-mail fica bloqueado por alguns minutos.

## Capturas de tela

As capturas desta documentação usam os dados fictícios do `DemoSeeder`. Para refazê-las:

```bash
pip install playwright && playwright install chromium
php artisan migrate:fresh --seed && php artisan db:seed --class=DemoSeeder
php artisan tinker --execute="App\Models\User::create(['name'=>'Edton Braz','slug'=>'edton-braz','email'=>'admin@admin.com','password'=>'admin12345','role'=>App\Enums\Role::SuperAdmin]);"
php -S 127.0.0.1:8000 -t public server.php &
python3 docs/ferramentas/capturar-telas.py
```

