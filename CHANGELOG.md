# Novidades

> Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição — todos os direitos reservados.

## 1.9.28 — dezembro de 2026

- **Destaques da home no celular e tablet**: nos quatro cartões pequenos ao lado da matéria principal, o título continua sobre a foto, porém menor (e com a etiqueta menor), para não cobrir a imagem. No computador continua como antes.

## 1.9.27 — dezembro de 2026

- Tentativa anterior (título embaixo da foto, em faixa escura) substituída pela 1.9.28, que mantém o título sobre a foto.

## 1.9.26 — dezembro de 2026

- **Conformidade com o Google AdSense**: política de privacidade completa (cookies de terceiros, anúncios por visitas anteriores, Configurações de anúncios, aboutads.info, partner-sites, LGPD), termos de uso, quem somos e expediente com texto real; seus textos nunca são apagados, só recebem o bloco do Google que faltar.
- **Rodapé em todas as páginas** com Política de privacidade, Termos de uso, Quem somos, Contato e Preferências de cookies.
- **Sem anúncios** em login, erros, avisos, páginas institucionais, contato, busca vazia e editoria vazia; nova opção **"Sem anúncios nesta editoria"** para temas restritos (armas, drogas, apostas etc.).
- **AdSense não entra em janela sobre o site nem em faixa fixa**.
- Novo quadro **Conferência das políticas do Google AdSense** em Configurações › Anúncios e documento `docs/adsense-conformidade.md`.

## 1.9.25 — dezembro de 2026

- **ads.txt sempre responde direto**: o endereço `/ads.txt` não é mais redirecionado para a versão com ou sem `www` nem para https; o robô do Google lê o arquivo na primeira resposta. Ajuda quando o AdSense mostra "ads.txt não encontrado".
- **1.9.24 desfeita nas partes que não deviam mudar**: o importador do sistema antigo, o tema HS e os textos do manual voltam exatamente como estavam. Se a 1.9.24 chegou a ser instalada, uma migração devolve o prefixo das matérias importadas e o nome dos banners trazidos do site antigo, sem apagar nada; os links antigos continuam levando à matéria certa.
- Documentação e testes sem IDs do AdSense nem usuário de hospedagem reais.

## 1.9.23 — dezembro de 2026

- **Onde colar o código do Google**: em Configurações › Anúncios há agora a caixa **"Colar o código do Google"**. Cole o que o AdSense mostra na verificação do site (o `<script ...>`, a `<meta ...>` ou só o ID); o sistema lê o `ca-pub-...`, salva e já liga o código no topo de todas as páginas. Quadro explicativo com o endereço do ads.txt e, no manual, o novo capítulo **"Licença e verificação do Google AdSense"** (os 3 métodos, como conferir e o que fazer em "Precisa de revisão").
- **Anúncios em todas as matérias**: botão **"Ligar anúncios do Google em todas as matérias"** (liga os automáticos em todas as páginas, o código no topo e repete o bloco dentro do texto a cada 4 parágrafos). Novo quadro **"Anúncios nas matérias"** mostra o que aparece em cada notícia (topo, antes, dentro do texto, depois, relacionadas, coluna lateral), se os automáticos valem nas notícias, quantas matérias estão com anúncios desligados e avisa quando as matérias estão sem nenhum anúncio.
- **Correção**: o mesmo bloco de anúncio (por exemplo um único bloco do AdSense) agora pode aparecer em vários pontos da mesma matéria. Antes ele aparecia só uma vez e as repetições "a cada X parágrafos" ficavam vazias quando só havia um anúncio cadastrado.

## 1.9.22 — dezembro de 2026

- **Compatível com o Google AdSense por inteiro**:
  - O código do AdSense e a etiqueta `google-adsense-account` agora vão no `<head>` de todas as páginas (Configurações › Anúncios › "Colocar o código do AdSense no topo"). É o que o Google exige para verificar o site pelos métodos "Snippet de código do AdSense" e "Metatag", e para os anúncios automáticos.
  - **Anúncios automáticos do Google** (Auto ads): nova posição "Anúncios automáticos do Google" e novo tipo "Google AdSense: anúncios automáticos". Podem valer só no celular ou só no computador, e dá para desligar na página inicial, nas notícias ou nas listas.
  - **Formatos do AdSense**: automático (responsivo), retângulo, horizontal, vertical, in-article, in-feed (com chave de layout), conteúdo relacionado (multiplex) e tamanho fixo.
  - **Colar o código do bloco**: ao cadastrar um anúncio, cole o código `<ins class="adsbygoogle"...>` do Google e o sistema separa ID do bloco, formato, chave e tamanho sozinho.
  - **Conferência do AdSense** na aba Anúncios: mostra se o ID está salvo, se a etiqueta e o código estão no topo, o endereço do ads.txt e avisa quando um arquivo ads.txt solto na pasta do site (sem a linha do seu AdSense) está tomando o lugar do ads.txt do sistema.
- **Verificação de propriedade do site** (Configurações › SEO e Google): além do Google Search Console e do Bing, agora há campos para Facebook/Meta, Pinterest, Yandex e TikTok, uma caixa para outras etiquetas meta e uma para **arquivos de verificação na raiz** (ex.: `google1a2b3c.html`, servido em `seusite/google1a2b3c.html`). Só entram etiquetas meta simples e nomes de arquivo seguros; `robots.txt`, `ads.txt` e `sitemap.xml` ficam protegidos.
- Banner próprio, AdSense (todos os formatos), Ad Manager e código de outras redes seguem convivendo na mesma posição.

## 1.9.21 — dezembro de 2026

- **Atualização automática que não trava mais**: quando o arquivo anexado da release não consegue ser baixado pela hospedagem (chegava só 1661 de 13 MB), o painel agora usa sozinho o código da mesma versão (tag) do GitHub, que a hospedagem consegue baixar. Se mesmo assim falhar, a mensagem mostra o começo da resposta recebida para apontar a causa.

## 1.9.20 — dezembro de 2026

- **Acessos por usuário com precisão**: o sistema passa a guardar o último movimento de cada pessoa no painel (atualizado a cada minuto de uso), além da última entrada com senha. Em Usuários e acessos aparece "Online agora", "há 3 horas", "há 12 dias" ou "Nunca acessou", com a data exata, e o aviso "Sem acessar há 30 dias ou mais". Antes só valia a última senha digitada, então quem ficava conectado parecia sumido.
- **Histórico de entradas** na ficha de cada pessoa: as últimas 10 entradas com data, aparelho (ex.: Chrome no Android) e IP, e quantas entradas nos últimos 30 dias.
- **Visão geral**: novo quadro "Equipe: último acesso" (para quem gerencia usuários), "Anúncios veiculados hoje" com a taxa de cliques, e a explicação de como as leituras são contadas (uma por visitante em cada notícia; equipe logada e robôs não entram).
- **Anúncios**: impressões e cliques da equipe logada não contam mais (antes inflavam os números ao conferir o site); o ID do AdSense aceita `pub-123...`, `ca-pub-123...` ou só os números e corrige sozinho; o `ads.txt` sempre inclui a linha do Google quando há ID de AdSense, mesmo com outras redes escritas à mão.
- Banner próprio, AdSense, Ad Manager e código de outras redes convivem na mesma posição (sorteio pelo peso), conferido em teste.

## 1.9.19 — dezembro de 2026

- **Organizar matérias antigas** (Conteúdo › Organizar matérias): coloca matérias importadas sem editoria na editoria certa (pelo título e pelo texto) e liga as tags de cidade/região que aparecem no texto. Mostra uma prévia para marcar/desmarcar, ou organiza tudo sozinho em lotes. Só preenche: nunca apaga tags nem muda editoria sem você pedir.
- **Prévia do banner** no cadastro de anúncios: mostra, no computador e no celular, o tamanho padrão AdSense que o banner vai usar (muda na hora ao escolher a imagem).
- **Menos repetição na página inicial**: "Mais lidas" não aparece na lateral quando já existe o bloco de Mais lidas, e as notícias do bloco "Últimas" não se repetem nos blocos das editorias.

- **Cor da letra e cor de fundo no editor:** dois botões novos ("A" sublinhado e "A" amarelo) mudam a cor de uma palavra ou trecho. Há cores prontas, um seletor para **qualquer cor** e "Tirar a cor". O botão de link (🔗) continua ali para transformar a palavra em link. Por segurança, só cor da letra e cor de fundo passam; qualquer outro estilo é removido ao salvar.
- **Banners no padrão do Google AdSense:** todos os banners (os cadastrados no sistema e os blocos de AdSense/Ad Manager) passam a aparecer nos tamanhos padrão do AdSense (728x90, 970x90, 970x250, 468x60, 300x250, 336x280, 250x250, 300x600, 160x600, 320x50, 320x100 e outros). Para os banners próprios o sistema escolhe o tamanho padrão mais parecido com a imagem, nunca estica imagem pequena e mantém a proporção. Liga e desliga em Configurações › Anúncios (vem ligado). No celular a imagem continua se ajustando à largura da tela.
- O guia "Onde fica cada ajuste?" ganhou o item dos banners.

## 1.9.18 — dezembro de 2026

- **Vídeos de redes sociais sem corte:** uma regra de 16:9 aplicada a todo `iframe` das matérias cortava Instagram, TikTok, X e Facebook. Agora só YouTube e Vimeo usam 16:9; Instagram, TikTok e X usam a altura que a própria rede manda; Reels do Facebook ganham caixa em pé e publicações do Facebook ganham altura própria. Vale para matérias novas e antigas, porque o código é montado na hora de exibir.
- **Shorts do YouTube em qualquer link:** o sistema confere no YouTube se o vídeo é um Short, mesmo com link `youtu.be` ou `watch?v=`, e usa a caixa em pé. O resultado fica guardado por 90 dias e, se o YouTube não responder, o vídeo aparece normalmente.
- **Verificação em duas etapas (2FA):** em Meu perfil cada pessoa pode ligar um código de 6 dígitos de aplicativo autenticador (Google Authenticator, Microsoft Authenticator, Authy). Com ela ligada, a senha sozinha não entra no painel. Vem com 8 códigos de recuperação de uso único, limite de 5 tentativas, código que não pode ser reutilizado e senha para desligar. O segredo fica criptografado no banco.

## 1.9.17 — dezembro de 2026

- **"Onde fica cada ajuste?"**: em todas as abas de Configurações há um guia que leva direto, com destaque, a cada ajuste (posição do logo, fontes e tamanhos, faixa colorida do nome antes do autor, redes sociais no fim da matéria, cantos, cards, rádio ao vivo).
- **Logo por aparelho mais claro:** cada aparelho mostra a faixa de tela que ele cobre (celular até 768 px, tablet 769 a 1100 px, computador 1101 px ou mais) e o painel avisa qual regra a janela atual está usando. Dar zoom no navegador muda a regra, por isso o computador com zoom pode cair na regra do tablet.
- **Aba Conteúdo:** corrigida uma caixa que ficava sem fechar entre "Fonte e tamanho do texto" e "Linha fina".

## 1.9.16 — dezembro de 2026

- **Download da atualização mais resistente:** o painel confere o tamanho e o SHA-256 do pacote, baixa sem compressão e tenta até 3 vezes. Se mesmo assim não vier inteiro, o erro diz quantos bytes chegaram e orienta usar "Enviar pacote" na mesma página.

## 1.9.15 — dezembro de 2026

- **Atualização pelo painel mais confiável:** a conferência do pacote agora usa a impressão digital (SHA-256) consultada na hora no GitHub, e não a guardada em cache. Isso evita o erro "pacote corrompido" quando o pacote da versão foi reenviado depois de o painel ter verificado a versão.

## 1.9.14 — dezembro de 2026

- **Títulos não ficam mais cortados nos destaques da página inicial:** o card cresce para caber o título inteiro sobre a foto; a foto só é aparada quando o título é mais alto que ela. Os cards de uma mesma linha ficam com a mesma altura.

## 1.9.13 — dezembro de 2026

- **Logo centralizado, por aparelho:** em Configurações › Logo e ícone, celular, tablet e computador têm, cada um, o seu espaço entre logo e nome e a sua posição do logo (à esquerda ou centralizado). Vale para todos os temas.

## 1.9.12 — dezembro de 2026

- **Rádio ao vivo:** programa ao vivo por cima da grade, com três fontes: transmissão do YouTube (só o áudio), link de áudio ao vivo ou gravação do próprio sistema. Nome do programa, apresentador e logo aparecem no player. Botão "Entrar no ar / Sair do ar" na tela Rádio e músicas.
- **Três novos estilos do player:** Retrô, Vidro e Gradiente (total de 8).
- **Manual e documentação atualizados** com tudo das versões 1.9.8 a 1.9.12.

## 1.9.11 — dezembro de 2026

- **Linha fina (subtítulo) com fonte e tamanho próprios:** padrão do site em Configurações › Conteúdo (vale sozinho para todas as matérias, novas e antigas) e escolha em cada matéria.
- **Espaço entre o logo e o nome do portal configurável** para celular, tablet e computador (padrão, médio, grande, extra grande), em Configurações › Logo e ícone. Vale para todos os temas.
- **Texto fixo no fim das matérias**, antes do nome de quem escreveu: texto, negrito, cor do fundo (azul) e da letra (branca) configuráveis. Matérias que já trazem esse texto no fim (digitado ou importado) não ganham uma segunda cópia: o parágrafo existente recebe o mesmo visual, só na hora de mostrar, sem alterar o que está salvo.

## 1.9.10 — dezembro de 2026

- **Fotos da página inicial sem esticar e sem cortar:** cards, destaques (mosaico), listas e vídeos mostram a foto inteira, na proporção original, sem faixa desfocada. O título sobre a foto continua funcionando.

## 1.9.9 — dezembro de 2026

- **Busca do topo redesenhada em todos os temas:** campo em formato de pílula, com o botão da lupa redondo dentro dele, foco com contorno e, no celular, só a lupa.
- **Visibilidade da cor também na letra da etiqueta de crédito:** duas barras (cor da etiqueta e cor da letra), com padrão do site em Configurações › Logo e ícone, valor próprio da capa de cada matéria e de cada foto do texto. A visibilidade vale mesmo sem marcar "usar cores próprias".
- **Logo do cabeçalho e do rodapé sem moldura criada pelo sistema, em todos os temas:** aparece exatamente como foi enviado.
- **Faixa do topo removida:** a data (e o clima, se ligado) agora ficam no rodapé, em todos os temas, no computador e no celular.
- **Capa e cards sem bordas desfocadas:** a foto preenche toda a área (cards e vídeos cortam o excesso, a capa da matéria usa a largura toda).
- **Card com foto separada do texto (opcional):** em Configurações › Botões, escolha o padrão do site; cada matéria pode escolher o seu.
- **Sem repetição no caminho da matéria:** "Início › Política" não é mais repetido pela etiqueta acima do título.
- **Cantos quadrados** em todos os temas (opção em Configurações › Botões; ligada).
- **"Nossas redes sociais" no fim de cada matéria**, com os ícones já configurados; o título é editável e o bloco pode ser desligado (Configurações › Redes sociais).
- **Fonte e tamanho da matéria** passam a ficar logo acima do texto no editor, onde são fáceis de achar.

## 1.9.7 — dezembro de 2026

- **Novo tema HS:** o Horizonte com a mesma paleta, só que com a faixa do nome do portal em azul e o anúncio do topo logo abaixo do menu, sem o espaço em branco.
- **Cor do nome do site** (Configurações › Logo e ícone): escolhe a cor do nome ao lado do logo.
- **Crédito da foto com visibilidade da cor (0 a 100%)**, no padrão do site, na capa de cada matéria e em cada foto do texto.
- **Sem a palavra "Publicidade"** em cima dos anúncios, em todo o site (a configuração do rótulo foi retirada).
- **Fonte e tamanho do texto por matéria**, mais um padrão do site (Configurações › Conteúdo). O editor mostra a fonte e o tamanho enquanto se escreve. Novas fontes: Georgia, Verdana e máquina de escrever.
- **Colar texto no editor** passa a limpar fonte, tamanho e cores do original (Word, sites, WhatsApp), o que evitava partes da matéria com aparência diferente.
- **Editor de matérias:** ao clicar numa foto do texto, a janela agora tem **Retirar da matéria** (só tira do texto) e **Excluir do sistema** (apaga o arquivo da biblioteca, com confirmação; o logo e o ícone do portal ficam protegidos).
- Manual do sistema, documentação e prints atualizados.

## 1.9.6 — dezembro de 2026

- **Fotos repetidas:** a tela do painel não fazia nada porque a política de segurança do site bloqueia scripts escritos dentro da página. O script foi para o arquivo do painel e a simulação/limpeza passam a rodar.
- **Topo do site:** a faixa de cima mostra só data e clima. Links rápidos, "Envie sua notícia" e redes sociais, que já estão no rodapé, não se repetem mais no topo (vale para todos os temas). Os links do menu "Topo" que não estavam no rodapé passam a aparecer na coluna Institucional.
- **Entrar / Painel:** o link foi para o rodapé e pode ser ligado ou desligado em Configurações › Geral. Desligado, a página /entrar continua funcionando.

## 1.9.5 — dezembro de 2026

- **Fotos repetidas nas matérias importadas, corrigido.** O site antigo guardava cada foto em dois arquivos com o mesmo nome (`.webp` e o original `.jpeg`/`.png`) e a importação tratava cada arquivo como uma foto: a capa saía repetida no começo do texto e cada foto da galeria saía em par. O importador agora traz uma foto por nome-base (prefere `.webp`).
- **Limpeza segura das matérias já importadas.** Novo comando `php artisan portal:limpar-fotos-duplicadas` e tela **Fotos repetidas** no painel (Conteúdo). Começa sempre por uma simulação (não muda nada), só tira a segunda cópia de uma foto repetida logo em seguida (ou a capa repetida no começo do texto) depois de conferir o conteúdo dos arquivos, não apaga nenhum arquivo, guarda o texto original de cada matéria alterada e pode ser desfeita. Passo a passo em `docs/fotos-duplicadas.md`.
- **Matéria:** autor, data, tempo de leitura e botões de compartilhar agora ficam só no final da matéria, depois do texto.
- **Anúncios:** o banner "Topo do site" passa a aparecer logo abaixo do nome do site e do menu (antes ficava acima). Novas posições para escolher em Anúncios: logo abaixo do título, antes de "Veja também", final da coluna lateral, final das listas e acima dos direitos reservados.

## 1.9.4 — dezembro de 2026

**Segurança: feed RSS (/feed) e proteção contra abuso**
- O feed RSS agora fica guardado em cache por 10 minutos e é refeito sozinho quando uma matéria é criada, editada, apagada ou restaurada, ou quando muda o nome do site, uma editoria ou o nome de um autor. Matérias agendadas entram no horário marcado.
- Limite de requisições por IP no feed (30 por minuto e 300 por hora), com resposta 429. O feed sempre tem no máximo 30 itens, e nenhum parâmetro da URL muda isso (a query string é ignorada).
- Só matérias publicadas aparecem (nunca rascunho, agendada, arquivada ou apagada). Editoria desativada deixa de abrir em `/feed/{editoria}`.
- `dc:creator` mostra só o nome público do autor; se o nome for um e-mail, um endereço ou um login genérico (admin, root...), aparece o nome do portal. A consulta não traz mais o texto completo das matérias nem as colunas internas do autor.
- `description` leva só o resumo, sem HTML. Todo texto é limpo de caracteres proibidos em XML (que quebravam o feed) e escapado; endereços só aceitam http e https.
- Cabeçalhos: `Content-Type: application/rss+xml; charset=UTF-8`, `X-Content-Type-Options: nosniff`, `Cache-Control` público de 10 minutos, `ETag` com resposta 304. O feed não envia cookie de sessão, então navegador, proxy e CDN podem guardá-lo. Um Host falso não contamina o cache.
- Mapas do site (`sitemap*.xml`) agora também têm cache curto e limite por IP; a busca e o clique em banner têm limite por IP (30 por minuto), contra raspagem e robôs que inflam contagens.
- O cookie de sessão passa a ser sempre "somente https" quando o site é aberto por https, mesmo que o endereço do `.env` esteja com http.
- **RSS liga/desliga pelo painel:** em Configurações › SEO e Google há a caixa "Feed RSS ligado" (vem ligada, então nada muda para quem já usa). Desligado, o `/feed` e o `/feed/editoria` passam a responder "não encontrado" e os links "RSS" e a tag para leitores de feed somem do site.
- **Rodapé editável:** o texto "© 2026 Portal HS. Todos os direitos reservados." agora pode ser trocado em Configurações › Geral (campo "Texto de direitos reservados"). Vazio, continua o texto padrão; `{ano}` vira o ano atual sozinho. O que já existe não muda.
- **Tradução do navegador:** o idioma do site sai do idioma configurado (`lang` na página, `og:locale` e cabeçalho `Content-Language`), para o Chrome, Edge e Safari oferecerem a tradução automática para qualquer língua; nada no site bloqueia o tradutor.
- **Ícone do site não aparecia (globo cinza na aba):** sem um ícone enviado, o site entregava um ícone em SVG, que o Chrome do celular e do tablet não mostra. Agora o ícone padrão é um PNG, e o manifesto do app sempre leva um ícone. No painel, o envio do ícone aceita até 4 MB (antes 1 MB, e o erro não explicava) e as mensagens dizem o que fazer. O ícone que você enviar continua tendo prioridade, e a importação do site antigo também traz o ícone dele.
- **"VEJA TAMBÉM" mostrava um texto estranho (`{"id":...}`) no lugar do título dos cartões** nas matérias que têm assuntos (tags): corrigido, e o cartão agora só aceita um título HTML válido.
- Testes novos cobrem tudo isso (feed, cabeçalhos, cache, limites, XML malicioso, Host falso). A atualização não mexe em matérias, configurações, uploads nem no `.env`.

## 1.9.3 — dezembro de 2026

**Instalação nova na Hostinger (e em qualquer hospedagem)**
- No primeiro acesso, o site mandava o visitante para `http://localhost/install` (o endereço de exemplo do `.env`), e a instalação não abria no domínio. Agora o redirecionamento é pelo próprio endereço aberto, e nada do endereço de exemplo é forçado antes de terminar a instalação.
- Conferido de ponta a ponta: pacote ZIP gerado, extraído do zero, instalador executado no navegador, login, e 62 páginas do site e do painel abrindo sem erro em modo de produção.

## 1.9.2 — dezembro de 2026

**Visual antigo, ícone antigo e site "cortado" mesmo depois de atualizar**
- Causa principal: CSS, JS e imagens eram carregados do "Endereço do site" (ou APP_URL). Quando esse endereço era de outro domínio (por exemplo, o portal no ar enquanto você testa no computador, ou www / domínio temporário), a página pegava o visual e o ícone da outra instalação, que podia estar numa versão antiga. Agora CSS, JS, imagens e ícones vêm sempre do mesmo endereço em que a página foi aberta.
- Margem lateral: uma regra do CSS zerava o espaçamento do conteúdo (texto, menu e o link "Painel" encostavam na borda da tela em tablet e computador). Corrigido: 16 px nas laterais (12 px no celular, 10 px em telas muito pequenas), respeitando o entalhe do iPhone.
- O endereço do ícone agora muda a cada atualização do sistema, para o navegador não segurar o ícone antigo.
- Testes novos cobrem as duas situações (endereço do site diferente do endereço aberto).

## 1.9.1 — dezembro de 2026

**Favicon que não aparecia mesmo depois de atualizar e salvar de novo**
- Causa: o ícone da aba era entregue com o endereço completo do "Endereço do site" (ou do APP_URL) e por redirecionamento. Quando o domínio da página era outro (teste local, com ou sem www, http/https, domínio temporário), o navegador buscava o ícone no lugar errado, ou recebia o ícone antigo.
- Agora o ícone usa endereço relativo (`/favicon.ico`), sempre do mesmo domínio da página, e é entregue direto como imagem, sem redirecionar. Vale para o site, o painel, o login, a janela da rádio, as páginas de erro e o manifesto do app. Se o arquivo do ícone sumir, cai no ícone padrão em vez de quebrar.
- Proteção: o logo, o ícone e a imagem padrão em uso não podem mais ser excluídos pela biblioteca de imagens.
- Testes novos garantem que o ícone continua certo mesmo com o endereço do site configurado errado.

## 1.9.0 — dezembro de 2026

**Rádio própria (AutoDJ): você coloca as músicas**
- Novo item **Rádio** no painel: envie várias músicas de uma vez (MP3, M4A, AAC, OGG, WAV), organize em listas de reprodução e escolha a lista padrão.
- Cada programa da grade pode ter a sua lista; ao entrar no ar, ela passa a tocar.
- As músicas tocam em sequência, 24 horas, sincronizadas pelo relógio do servidor: todo ouvinte escuta a mesma faixa no mesmo ponto. Não precisa de servidor de streaming.
- Envio seguro (confere o tipo real do arquivo, limite de 60 MB, pasta sem execução de scripts) e preservado em todas as atualizações.
- Documentação e capturas de tela de todo o sistema atualizadas, com guia novo de Rádio e TV ao vivo.

## 1.8.1 — dezembro de 2026

**Correção do ícone da aba (favicon)**
- A janela da rádio e as páginas de erro (403, 419, 429, 500, 503) mostravam um ícone antigo ou o padrão. Agora todas as páginas usam o mesmo ícone atual, com versão no endereço para o navegador trocar o antigo.
- O endereço /favicon.ico passa a ser guardado por 5 minutos (antes 1 hora), então trocar o ícone aparece bem mais rápido.
- Teste novo garante que atualizar nunca apaga nem troca favicon, configurações, notícias e uploads.

**Site cortado nas laterais e busca**
- Anúncios com imagem larga empurravam a página além da tela (no celular, tablet e computador) e o excesso era cortado. Agora o anúncio se ajusta à largura.
- A busca virou um campo visível no cabeçalho (computador e tablet); no celular, a lupa grande abre o campo de busca.

**Rádio profissional, tudo dentro do sistema**
- Cinco estilos de player (Moderno, Vinil, Neon, Claro, Faixa) com cor própria, capa, equalizador, timer para desligar, compartilhar e controles na tela bloqueada do celular.
- Grade de programação montada no painel (programa, locutor, horário, dias), com "no ar agora", "a seguir" e abas por dia na página da rádio.
- "Tocando agora" (artista, música e capa) para Icecast, Shoutcast 2 e AzuraCast, com cache e proteção contra endereços internos.
- Botão "Peça sua música" pelo WhatsApp.

## 1.8.0 — dezembro de 2026

**Rádio, TV ao vivo e extras, tudo opcional**
- Rádio online com player em vários lugares (topo, flutuante, cabeçalho, rodapé, lateral, página inicial, `[radio]`, janela própria) e programação com "no ar agora".
- TV ao vivo (YouTube, .m3u8 ou iframe https), clima por link, podcast, botão flutuante de WhatsApp, contagem de seguidores e blocos novos da página inicial.
- Nada aparece sem estar configurado; nova aba "Botões e menus" para ligar e desligar elementos.
- Novo tema "Copa Verde".
- Atualizador mais robusto (aborta conexão parada, mensagem clara, indicador de progresso) e pacote do GitHub cerca de 30 vezes menor.

## 1.7.4 — dezembro de 2026

- Guia da Hostinger: erro 403 por CDN/permissões, envio lento e banco acima de 256 MB.

## 1.7.3 — dezembro de 2026

**Instalar na Hostinger direto do GitHub, sem SSH**
- Novo branch `hospedagem`, gerado sozinho a cada versão: é o pacote completo (com `vendor/`). O Git do hPanel só
  copia arquivos e não roda Composer, então é este branch que ele deve puxar.
- Guia da Hostinger conferido com a ajuda oficial: pasta raiz fixa em `public_html`, auto-deploy desligado depois
  de instalar, migração, logs de erro, erros 508/429 e limites do plano.

## 1.7.2 — dezembro de 2026

**Conferido com a documentação oficial da Hostinger (hPanel)**
- Cron: o hPanel não aceita `>>`, `&&` nem `2>&1` no comando. A tela **Sistema** agora mostra a linha certa para
  a Hostinger (PHP 8.3 com caminho completo, só o comando).
- O portal reconhece a Hostinger (hPanel): Monitoramento e certificado mostram que o SSL grátis é renovado pela
  própria Hostinger, e a tela Sistema lista as funções do PHP que a hospedagem desligou.
- Guia da Hostinger: SSH na porta 65002, `composer2`, PHP do terminal diferente do do site, limites reais do
  plano, phpMyAdmin (256 MB), limite de arquivos (inodes) na importação, backups por abas (site, arquivos ou banco).

## 1.7.1 — dezembro de 2026

**Créditos antigos e todos os aparelhos**
- Matérias já importadas: ao atualizar, o "Crédito:/Foto:/Imagem:" dos créditos antigos é tirado automaticamente
  (só o texto do crédito; o resto da matéria não é tocado).
- Todos os aparelhos: tela inteira no iPhone com notch, áreas seguras, foco visível para controle remoto de TV,
  campos sem zoom no iOS, vídeos e tabelas que não estouram a tela, TVs 4K e telas pequenas (360 px).

## 1.7.0 — dezembro de 2026

**Ícone, busca, crédito das fotos e manutenção**
- Ícone do site (favicon) igual em todas as páginas, inclusive login, painel e páginas de erro (o arquivo
  antigo `public/favicon.ico` saiu; o ícone vem das Configurações).
- Lupa de busca no topo do site, como nos grandes portais: abre uma barra de pesquisa de matérias (Esc fecha).
- Crédito das fotos mostra **só o texto digitado** (sem "Crédito:" nem "Foto:"). Cor da etiqueta e da letra
  podem ser escolhidas por foto no editor e na capa (ou ficam com a cor padrão do site). O importador do
  site antigo tira "Crédito:/Imagem:" dos textos e não zera mais as cores.
- Administração › Sistema: **Limpar caches** agora só apaga cache (nunca matérias, fotos ou banco);
  novo **Limpar arquivos temporários** (envios incompletos +24 h, logs +14 dias, telas compiladas);
  nova conferência do servidor para o envio de backup (Hostinger, cPanel, VPS, computador).
- Novo guia: instalar na Hostinger (hPanel) direto do GitHub, pelo pacote ou por SSH, com volta se der errado.

## 1.6.1 — dezembro de 2026

**Correções no envio do site antigo pelo painel**
- Envio de arquivos de vários GB parava em 100% com "Too Many Attempts": o limite de requisições contava cada
  parte. Agora as partes não têm limite e, se o servidor pedir pausa, o painel espera e continua sozinho.
- O seletor de arquivos do Android escondia o `.sql` (filtro por extensão). O filtro saiu; a extensão é conferida
  depois de escolher o arquivo, com aviso claro.
- Mesmo arquivo nos dois quadros (por exemplo o `.zip` do site) é enviado uma vez só.

## 1.6.0 — dezembro de 2026

**Envio de arquivos grandes pelo painel e segurança reforçada**
- Importar matérias: novo quadro **Importar o site antigo de uma vez**. Escolha o .sql e o .zip do site antigo
  (vários GB), clique em **Executar importação** e o painel envia em partes (retomável se a internet cair),
  reconhece o formato e já começa a importar, sem mais cliques. Se o .zip tiver o .sql dentro, basta o .zip.
  Só para o super administrador.
- Guia de troca do site antigo mais simples: respostas rápidas (o que o backup da hospedagem faz e não faz),
  caminho A (pelo servidor) e caminho B (envio pelo painel).
- Segurança: HSTS em https, `object-src 'none'`, painel e login sem cache no navegador, bloqueio de arquivos
  ocultos e de sobras (.sql, .bak, .log, .ini) na pasta pública, confiança no aviso de https de proxies
  (Cloudflare, Nginx, LiteSpeed) sem aceitar IP falsificado (`TRUSTED_PROXIES` no `.env` para quem tem proxy próprio).

## 1.5.2 — dezembro de 2026

**Manual de troca do site antigo e atualizador mais firme**
- Novo guia **Trocar o site antigo pelo portal (Hostinger)**: backup em 3 camadas, endereço de teste, instalação,
  importação, conferência, a troca em 15 a 30 minutos e a volta. No GitHub (`docs/`) e no manual do painel.
- Atualizações: com a cota da API do GitHub esgotada ("Limite de consultas atingido"), o painel continua
  achando a versão nova e baixando o código por endereços que não contam nela.
- Importador do Portal HS: as fotos dentro do texto ficam sem o domínio de quem importou (`/uploads/...`), então
  a importação pode rodar no computador ou num endereço de teste e continuar certa no domínio final.

## 1.5.1 — dezembro de 2026

**Créditos editáveis, banners reais do Portal HS e importação pelo .zip**
- Clicar numa foto do texto, no editor, abre a caixa do crédito: criar, editar, mudar a posição ou tirar.
- Configurações › Etiqueta: lista de **créditos prontos**, oferecida na capa e nas fotos do texto.
- Cabeçalho: nova opção **Onde fica o nome** (na frente do logo, ao lado, ou embaixo do logo).
- Importar matérias: o campo dos arquivos do site antigo aceita o **.zip** baixado da hospedagem (sem extrair) e
  acha sozinho `editor/midia` ou `wp-content`, mesmo dentro de `public_html/`.
- Importador do Portal HS: banners com o nome exato do site antigo (maiúsculas/minúsculas), em webp, gif, jpg, png
  ou mp4 (vídeo), nas posições das páginas antigas, e banners de dentro das matérias com o link do anunciante.
- Corrige o teste do atualizador que dependia da internet; exemplos do painel sem nomes de cidade ou cliente.

## 1.5.0 — dezembro de 2026

**Primeiro cliente: migração do Portal HS, segurança e hospedagem compartilhada**
- Crédito da foto de capa embaixo ou sobre a foto; etiqueta de crédito (cores configuráveis) em cima das fotos da capa e do texto.
- Marca d'água do logo sobre a foto, cabeçalho com logo, nome do site ou os dois, e logo corrido ao lado.
- `php artisan portal:importar-portalhs`: migra o sistema antigo do Portal HS (notícias com blocos, fotos, legendas,
  vídeos, banners, equipe e logos). Links antigos `.php` redirecionam para as páginas novas.
- Importar matérias › **Backup do banco de dados (.sql)**: WordPress (qualquer prefixo) e Portal HS, em etapas com
  barra de progresso; .sql, .zip ou .gz, ou caminho do arquivo no servidor. Autores viram usuários.
- Acessos: o super admin escolhe o que cada perfil pode fazer e, se quiser, os acessos de cada pessoa. Repórter
  publica e edita as próprias matérias. Foto do usuário no cadastro e na assinatura da matéria.
- Etiqueta de crédito sempre sobre a foto, em 9 posições ou faixa larga, com posição padrão nas configurações.
- Menu do painel retrátil no computador e no celular.
- Corrige: scripts do Adicionar em massa, Buscar agora e busca do manual eram bloqueados pela segurança do painel.
- Funciona em hospedagem que desativa funções do PHP (set_time_limit, disk_free_space...).
- Correções de segurança: anúncio HTML só para super admin, links de e-mail fixos no endereço do site, backup
  (baixar, enviar, restaurar) só para super admin, CSS próprio sem fechar a tag, mídia só do próprio autor,
  importadores sem acesso à rede interna.
- Correções: posts agendados do WordPress, backup de matérias entre portais, prévia para repórter, newsletter
  após cancelamento, site preso em manutenção depois de atualização interrompida.

## 1.4.0 — dezembro de 2026

**Importação, fontes automáticas e manual do sistema**
- Adicionar em massa: cada link é processado separadamente, com barra de progresso e resultado por link.
  Quem já foi trazido antes aparece como "já estava no portal", com link para a matéria existente.
- Fontes automáticas: o botão **Buscar agora** trabalha em etapas de 5 matérias, sem estourar o tempo do navegador,
  e mostra o andamento até terminar.
- Importação de arquivo explica o que significa "puladas" (já existiam ou não têm título).
- Novo **Manual do sistema** na barra lateral (Painel): explica cada tela, botão e configuração, com busca e opção de imprimir.

## 1.3.2 — dezembro de 2026

**Atualização pelo terminal e detecção de versões**
- Detecção corrigida: uma release antiga não esconde mais uma versão nova enviada à branch principal.
- Versão e changelog lidos pelo endereço raw do GitHub, fora da cota de consultas da API (hospedagem
  compartilhada deixava de conferir).
- Conferência automática a cada 6 horas (antes, uma vez por dia).
- Guia de atualização pelo terminal para VPS, cPanel, computador e Windows (Laragon), e para Termux (Android).
- Tema Carajás (portal regional), com captura de tela e na proposta comercial.

## 1.3.1 — novembro de 2026

**Certificado de segurança (https) com renovação automática**
- VPS: o instalador liga a renovação do Let's Encrypt (agendador do certbot + cron duas vezes por dia),
  recarrega o Nginx sozinho depois de renovar e testa a renovação (`certbot renew --dry-run`).
- Novo `sudo bash instalar.sh --ssl`: emite o certificado numa VPS já instalada, troca o endereço para
  https e liga a renovação. `--atualizar` liga a renovação em instalações antigas que não a tinham.
- Monitoramento: vencimento, emissor, domínios e se o navegador confia no certificado; alerta por e-mail
  quando faltam menos de 14 dias; botão "Renovar agora" na VPS (uma vez por dia).
- cPanel: renovação pelo AutoSSL da hospedagem, acompanhada pelo painel.

## 1.3.0 — novembro de 2026

**Atualizações pelo painel** ([guia](docs/atualizacoes.md))
- Nova tela Administração › Atualizações: confere a última versão publicada no GitHub, mostra as novidades,
  baixa e confere o pacote (SHA-256) e lista o que muda antes de instalar.
- Instala só os arquivos que mudaram, com backup do banco e dos arquivos antes, manutenção de segundos,
  migrações novas e retorno automático se algo falhar. Desfazer as 3 últimas atualizações.
- Nunca toca em `.env`, fotos e vídeos, backups, registros nem nos ajustes da hospedagem (`.htaccess`).
- Funciona com repositório público (sem token) ou privado (token somente leitura, guardado criptografado),
  pela release publicada ou direto pelo código da branch principal (mantendo as bibliotecas do servidor).
- Atualizar com pacote enviado, pela linha de comando (`portal:atualizar`) e pelo `instalar.sh --atualizar`.
- Aviso diário por e-mail quando sai versão nova. Ferramenta `publicar-versao.sh` para publicar versões.

**Varredura e correções**
- Todas as telas do painel testadas com os 7 níveis de acesso, todos os formulários e links conferidos.
- Links da visão geral e a busca do topo só aparecem para quem pode abrir as notícias.
- Ícone padrão do site (favicon.svg e favicon.ico) que faltava.
- Páginas em português para "página expirada", "muitas tentativas" e "voltamos em instantes" (manutenção).
- Arquivo maior que o limite do servidor mostra uma explicação em vez de uma página de erro.
- Nova opção "Levar todo acesso para o endereço principal" (com/sem www e https, 301) e suporte a
  Cloudflare/proxy (`TRUSTED_PROXIES`). Removidas opções antigas que não faziam nada.
- Instalador do Windows aceita SQLite; mensagens dos instaladores revisadas.
- Proposta comercial também em PDF.

## 1.2.0 — novembro de 2026

**Fotos sem corte e de qualquer formato**
- Em todo o site a foto aparece inteira: capa da matéria, fotos do texto, cobertura ao vivo, manchetes,
  listas e cartões (o quadro fica alinhado e a sobra é preenchida pela própria foto desfocada).
- Aceita JPG, PNG, WebP, GIF, BMP, AVIF e, com Imagick, HEIC do iPhone e TIFF, em todos os campos de foto.
- Fotos enormes são só reduzidas (lado maior até 2400 px), mantendo a proporção; envio de até 30 MB.

**Vídeos**
- Vídeo enviado do computador (MP4, WebM, MOV) na biblioteca e em qualquer ponto do texto, com capa
  automática quando o servidor tem ffmpeg.
- "Vídeo das redes": Instagram, TikTok, YouTube, Facebook, X e Vimeo podem **abrir na rede social** (só a
  imagem com play e a marca da rede) ou tocar no site; formato em pé ou deitado; imagem automática do
  YouTube e do TikTok.
- Matéria de vídeo: o vídeo principal pode abrir na rede social; sem foto, a imagem do vídeo vira a capa.

**Anúncios**
- Novo tipo **Vídeo próprio** (toca sem som, em repetição, clique para o anunciante, impressões e cliques).
- Anúncios dentro do texto nos parágrafos escolhidos (ex.: 2, 5, 9), até 8 por matéria, sem repetir anúncio.

## 1.1.0 — novembro de 2026

**Backup e restauração** ([guia](docs/backup.md))
- Backup completo, só do banco, só das matérias ou só das imagens, em um arquivo .zip.
- Backup automático diário ou semanal, com horário, retenção e aviso de falha por e-mail.
- Baixar, enviar e restaurar pelo painel (com senha e cópia automática antes) ou pela linha de comando.
- Funciona em VPS, cPanel e localhost, com MySQL/MariaDB, PostgreSQL e SQLite, sem mysqldump.
- Backup de matérias portátil: junta com o que existe e leva o acervo para outro portal.

**Monitoramento do servidor** ([guia](docs/monitoramento.md))
- Disco, memória, processador, tempo ligado, banco, imagens, backups e registros.
- Verificação de PHP, extensões, permissões, cron, https e modo de depuração, com a solução de cada problema.
- Gráficos dos últimos 7 dias, últimos erros e alertas por e-mail.

**Importação automática** ([guia](docs/importacao-automatica.md))
- Fontes automáticas: feed RSS/Atom, site em WordPress (API) e mapa do site / Google Notícias.
- Filtros por palavra, texto completo, foto baixada, crédito com link, sem duplicar, testar e buscar agora.
- Adicionar em massa: cole vários links e o portal monta cada matéria.
- Comandos `portal:backup`, `portal:restaurar`, `portal:fontes`, `portal:importar-links` e `portal:monitor`.

**Outros**
- Lista de notícias filtrável por fonte; link de origem com até 1.000 caracteres.
- Avisos de erro em vermelho em todas as telas do painel.

## 1.0.0

Primeira versão: site, painel, 8 temas, página inicial montável, níveis de acesso, anúncios de todas as
plataformas, SEO para o Google Notícias, LGPD, e-mails e instaladores (VPS, cPanel e computador).
