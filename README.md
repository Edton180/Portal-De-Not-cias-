# Portal de Notícias

Sistema completo para portais de notícias: site no padrão dos grandes portais (G1, O Liberal, CNN Brasil,
Folha, Washington Post), painel administrativo onde tudo é configurável, 8 temas prontos, página inicial
montável, níveis de acesso da redação, anúncios de todas as plataformas (banners próprios em carrossel,
Google AdSense, Google Ad Manager e qualquer outra rede), SEO para o Google Notícias e LGPD, **backup e
restauração**, **monitoramento do servidor** e **importação automática de matérias** de outros sites. Em português,
feito em Laravel 13 com PHP 8.3+.

> Propriedade de **Edton Kaik Braz Da Conceição** — todos os direitos reservados. Software de **código
> fechado**: não pode ser copiado, revendido, reutilizado ou cedido sem autorização por escrito. Veja
> [LICENSE](LICENSE) e [THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md).

![Página inicial](docs/screenshots/site/01-pagina-inicial.png)

## Índice

- [O que o sistema faz](#o-que-o-sistema-faz)
- [Telas](#telas)
- [Manual de cada tela do painel](docs/manual/README.md)
- [Proposta comercial](PROPOSTA-COMERCIAL.md) ([PDF](docs/Proposta-Comercial-Portal-de-Noticias.pdf)) · [Novidades da versão](CHANGELOG.md)
- [Atualizações pelo painel](docs/atualizacoes.md) · [Backup e restauração](docs/backup.md) · [Monitoramento do servidor](docs/monitoramento.md) ·
  [Fontes automáticas e adicionar em massa](docs/importacao-automatica.md)
- [Rádio própria, TV, clima e podcast](docs/radio-tv-ao-vivo.md) · [Anúncios](docs/anuncios.md) · [Google e SEO](docs/google-e-seo.md) · [Temas](docs/temas.md) ·
  [Migração de outro site](docs/migracao.md) · [Trocar o site antigo pelo portal na Hostinger (com backup e volta)](docs/trocar-site-antigo-hostinger.md) ·
  [Segurança e LGPD](docs/seguranca-e-lgpd.md)
- [Requisitos](#requisitos)
- [Instalação](#instalação)
- [Tarefas agendadas e fila](#tarefas-agendadas-e-fila)
- [Segurança](#segurança)
- [Desenvolvimento e testes](#desenvolvimento-e-testes)
- [Estrutura do projeto](#estrutura-do-projeto)
- [Licença e autoria](#licença-e-autoria)

## O que o sistema faz

**Rádio, TV e extras (tudo opcional, só aparece se configurado)**
- **Rádio própria (AutoDJ)**: envie suas músicas no painel, monte listas e ligue cada lista a um programa da
  grade; o portal toca 24 horas, sincronizado para todos os ouvintes, **sem servidor de streaming**.
  Ou use o modo Stream com o link de uma rádio (Icecast, Shoutcast, AzuraCast) e "tocando agora".
- Player profissional com **8 estilos** (Moderno, Vinil, Neon, Claro, Faixa, Retrô, Vidro, Gradiente), programa ao vivo (YouTube, link de áudio ou gravação), grade com "no ar agora",
  "Peça sua música" pelo WhatsApp, timer para desligar e controles na tela bloqueada do celular.
- **TV ao vivo** (YouTube, m3u8 ou iframe), **clima**, **podcast**, botão flutuante e tema **Copa Verde**.
- Detalhes em [Rádio e TV ao vivo](docs/radio-tv-ao-vivo.md).

**Site de notícias**
- Página inicial montada por seções, em qualquer ordem: manchetes (4 formatos), destaques, últimas
  notícias com coluna lateral, mais lidas, blocos de editoria (grade, destaque + lista, lista, faixa
  colorida e carrossel), cobertura especial por assunto (tag), vídeos em carrossel, colunistas, "ao vivo
  agora", anúncios, newsletter, "Envie sua notícia" e texto livre.
- Abas de editorias com submenus (ex.: **Região › Tucuruí, Breu Branco, Marabá...**), barra do topo com links
  rápidos, busca, data e redes sociais, e faixa **Urgente** com as notícias de última hora.
- **Fotos sem corte em todo o site**: qualquer formato (JPG, PNG, WebP, GIF, BMP, AVIF, HEIC do iPhone,
  TIFF) e qualquer tamanho — deitada, em pé, quadrada ou panorâmica — aparecem inteiras na capa, no texto,
  nas manchetes e nas listas.
- **Vídeos**: vídeo enviado do computador tocando no site e **vídeo das redes que abre na rede social**
  (Instagram, TikTok, YouTube, Facebook: só a imagem com o play; o clique leva à rede) ou toca no site.
- Matéria completa: chapéu, título, linha fina, autor com foto, local, data de publicação, "Atualizado em"
  (opcional), tempo de leitura, foto com legenda e crédito ou **vídeo** no lugar da capa,
  intertítulos, citações, imagens, vídeos e posts de YouTube, TikTok, Instagram, X, Facebook, Vimeo,
  Spotify e Google Maps dentro do texto, "Leia também" automático, assuntos (tags), fonte, caixa do autor,
  "Veja também", comentários com moderação e barra de progresso de leitura.
- **Compartilhar e copiar link** como nos grandes portais: WhatsApp, Facebook, X, Telegram, LinkedIn,
  e-mail, compartilhamento do celular e **link curto** (`/n/123`) copiado num clique.
- **Cobertura ao vivo** com atualizações que aparecem sozinhas na tela do leitor (a cada 30 segundos),
  com destaque fixado.
- Páginas de editoria (com subeditorias), assunto, autor, busca, últimas, mais lidas, vídeos e opinião.
- **Envie sua notícia**: o leitor manda pauta, foto, vídeo ou áudio (até 50 MB), com aviso por e-mail à redação.
- **Fale conosco** personalizável: assuntos, campos extras (cidade, empresa, lista de opções...) e destinatário.
- Newsletter com confirmação por e-mail (dupla confirmação) e cancelamento em um clique.
- Páginas institucionais prontas: Quem somos, Expediente, Anuncie, Política de privacidade, Termos de uso e
  Trabalhe conosco.
- Funciona do celular pequeno (320 px) a TVs 4K; no celular o menu vira gaveta e as abas viram lista.

**Anúncios** ([guia completo](docs/anuncios.md))
- **18 posições**: topo, ao lado do logo, abaixo das manchetes, entre editorias, **carrossel da página
  inicial**, **carrossel na matéria**, coluna lateral (topo e **fixa ao rolar**), antes, dentro (entre
  parágrafos) e depois do texto, listas, rodapé, **laterais fixas** em monitores grandes, **faixa fixa no
  celular** (com fechar) e **janela (popup)** com frequência por leitor.
- Tipos: **banner próprio** (imagem para computador e outra para celular, GIF animado, link do anunciante),
  **vídeo próprio** (MP4 que toca sem som, com link do anunciante),
  **Google AdSense** (blocos e anúncios automáticos), **Google Ad Manager** (GPT) e **código de qualquer
  rede** (Taboola, Outbrain, MGID, Prebid, Amazon, afiliados).
- Cada posição em **rodízio** (sorteio pelo peso), **carrossel sem limite de banners** passando sozinho
  (cada banner leva ao site do anunciante) ou **todos empilhados**.
- Agendamento (início e fim), limite de impressões e de cliques, aparelho (computador/celular),
  editorias, **só em matérias escolhidas** e só na página inicial. Matéria sem anúncios com um clique.
  Dentro do texto: **nos parágrafos que você escolher** (ex.: 2, 5, 9), cada espaço com um anúncio diferente.
- Contagem de impressões e cliques por dia (robôs não contam), CTR, relatório por período, por anúncio e por
  anunciante, com **CSV** e **PDF** para enviar ao cliente. Cadastro de anunciantes.
- `ads.txt` editável (gerado sozinho a partir do ID do AdSense) e opção de só carregar as redes depois do
  consentimento de cookies.

**Google e audiência** ([guia completo](docs/google-e-seo.md))
- Dados estruturados para o Google: `NewsArticle` (ou `OpinionNewsArticle` e `LiveBlogPosting`),
  `VideoObject` para vídeos do YouTube, `BreadcrumbList`, `WebSite` com busca e `NewsMediaOrganization`.
- **Mapa do Google Notícias** (últimas 48 h), mapa do site com imagens, RSS geral e por editoria,
  `robots.txt`, link canônico, Open Graph e Twitter Card com imagem grande (Google Discover).
- Google Search Console, Bing, **Google Analytics 4**, Google Tag Manager, **Google Ads** (tag de
  conversão) e Meta Pixel, tudo pelo painel e respeitando o consentimento de cookies.
- Endereços limpos (`/politica/titulo-da-materia`); mudar a editoria redireciona (301) o endereço antigo.

**Painel administrativo**
- Visão geral: leituras do dia e dos últimos 30 dias (gráfico), mais lidas de hoje, fila de revisão,
  agendadas, comentários e sugestões pendentes, impressões e cliques de anúncios.
- Notícias com editor de texto próprio (intertítulos, negrito, links, listas, citação, imagem da
  biblioteca ou arrastada, vídeo/rede social por link, "Leia também", HTML), contador de palavras, abas
  por situação, filtros, ações em lote, duplicar, pré-visualizar, **copiar link**, lixeira e **30 versões
  guardadas** de cada matéria (com restaurar).
- **Datas sob controle**: publicar agora, agendar ou **publicar com data passada** (migração do arquivo);
  ao editar, escolher entre registrar "Atualizado em" agora, manter a data, usar uma data específica ou
  **não mostrar que houve edição**.
- **Importar matérias** do site antigo: WordPress (XML), planilha CSV ou feed RSS, mantendo as datas
  originais, editorias, tags, autor e capa (baixa as imagens). Comando para arquivos enormes.
- Manchete, destaque, **Urgente** (por quantas horas), patrocinado, sem anúncios, comentários, vídeo,
  local, fonte e SEO por matéria. Cobertura ao vivo com fixar/remover atualizações.
- Editorias e subeditorias com cor, ordem por arrastar, formato do bloco na página inicial e SEO; tags com
  junção; biblioteca de imagens com WebP automático; comentários com moderação em lote; páginas.
- **Página inicial** por arrastar e soltar, com **4 modelos prontos de organização** (Grande portal, Portal
  regional, Revista e Enxuto).
- **Menus e abas**: menu principal com submenus, barra do topo e rodapé (editorias, páginas ou links).
- **temas prontos** (Aurora, Gazeta, Horizonte, HS, Noturno, Amazônia, Arena, Essencial e Tribuna), cada um
  com 16 cores editáveis, fontes, cabeçalho (logo à esquerda ou centralizado), formato das manchetes,
  cantos e CSS próprio. Temas para programadores em `resources/themes`.
- **Configurações**: identidade e contato; logo do cabeçalho, logo do rodapé, favicon e imagem das redes;
  **domínio do site e https**; **e-mail (Gmail, Google Workspace, Outlook, SMTP)** com e-mail de teste;
  redes sociais com **ícones personalizáveis** e links extras; formulário de contato; SEO e Google;
  anúncios; conteúdo e comentários; **privacidade e cookies**; códigos extras.
- **Níveis de acesso**: Super admin (dono do sistema), Dono/Administrador, Editor, Repórter, Colunista,
  Moderador e Comercial, com tabela do que cada um pode fazer. Repórter escreve e envia para revisão;
  editor publica. O super admin não pode ser excluído nem rebaixado.
- E-mails: **aviso de login** (data, IP e navegador), **recuperação de senha**, avisos de novas pautas e
  mensagens, newsletter. Registro de atividades e tela do sistema (versões, servidor, fila, caches).

**Backup, monitoramento e importação automática** (versão 1.1)
- **Backup** completo (banco + imagens), só do banco, **só das matérias** ou só das imagens, em um arquivo
  .zip. **Backup automático** diário ou semanal no horário escolhido, guardando os últimos N, com aviso por
  e-mail se falhar. Baixar, enviar e **restaurar** pelo painel (com senha e cópia de segurança automática
  antes) ou pela linha de comando. Funciona igual em **VPS, cPanel e localhost**, com MySQL, PostgreSQL ou
  SQLite, sem precisar de mysqldump. O backup de matérias **junta** com o que existe e serve para levar
  as matérias de um portal para outro. Guia: [docs/backup.md](docs/backup.md).
- **Monitoramento do servidor**: disco, memória, processador, tempo ligado, espaço do banco, das imagens,
  dos backups e dos registros, verificação de PHP, extensões e permissões, cron, https, modo de depuração,
  últimos erros, **gráficos dos últimos 7 dias** e **alerta por e-mail** (disco cheio, cron parado, sem
  backup, **certificado https perto de vencer**). Reconhece se está em VPS, cPanel, Windows ou localhost.
- **Certificado https com renovação automática**: na VPS, Let's Encrypt renovado pelo certbot (Nginx
  recarregado sozinho) e botão **Renovar agora** no painel; no cPanel, AutoSSL. O painel mostra o vencimento. Guia: [docs/monitoramento.md](docs/monitoramento.md).
- **Fontes automáticas**: o portal traz matérias sozinho de **feeds RSS/Atom**, **sites em WordPress**
  (texto completo e foto pela API) e **mapas do site / Google Notícias**, de 15 em 15 minutos até uma vez
  por dia, com editoria, autor, rascunho/revisão/publicada, filtro por palavras, texto completo, foto
  baixada, crédito com link para o original e **sem duplicar**. Botões "Testar fonte" e "Buscar agora".
- **Adicionar em massa**: cole vários links e o portal monta cada matéria (título, linha fina, texto
  limpo, foto, data, editoria e tags), lendo os dados do Google (NewsArticle) e o texto principal da
  página, sem menus, propagandas nem "leia também". Guia: [docs/importacao-automatica.md](docs/importacao-automatica.md).

**Atualizações pelo painel** (versão 1.3) — [guia](docs/atualizacoes.md)
- Quando sai versão nova no GitHub, o painel avisa (e manda e-mail). Um clique baixa, confere e mostra o
  que muda; outro instala **só os arquivos que mudaram**, com backup antes, site em manutenção por segundos,
  migrações novas do banco e **retorno automático se algo falhar**. Dá para **desfazer** depois.
- Nunca toca no `.env`, nas fotos e vídeos, nos backups nem nos ajustes da hospedagem (`.htaccess`).
- Funciona com o repositório **público** (sem token) ou **privado** (token somente leitura), pela
  **release** publicada ou direto pelo **código da branch principal** (basta subir a versão e enviar).
- Também por pacote enviado (servidor sem internet) e pela linha de comando.

**Instalação**
- Instalador pelo navegador em 4 blocos (servidor, portal, banco e super admin), com tema e modelo de
  página inicial e dados de demonstração opcionais. MySQL/MariaDB ou SQLite.
- Auto instaladores para **VPS Ubuntu** (Nginx, PHP 8.3, MariaDB, https e cron num comando),
  **cPanel** (Terminal) e **computador** (Windows, Linux e macOS). Pacote pronto gerado pelo GitHub.
  `sudo bash instalar.sh --ssl` emite o https depois, numa VPS já instalada, com renovação automática.

## Telas

**Site**

| | |
|---|---|
| ![Matéria](docs/screenshots/site/02-materia.png) | ![Ao vivo](docs/screenshots/site/03-ao-vivo.png) |
| ![Editoria](docs/screenshots/site/04-editoria.png) | ![Região e submenu](docs/screenshots/site/05-regiao-submenu.png) |
| ![Vídeo do YouTube](docs/screenshots/site/10-video.png) | ![Busca](docs/screenshots/site/06-busca.png) |
| ![Envie sua notícia](docs/screenshots/site/07-envie-sua-noticia.png) | ![Fale conosco](docs/screenshots/site/08-fale-conosco.png) |
| ![Página do autor](docs/screenshots/site/09-autor.png) | ![Cookies (LGPD)](docs/screenshots/site/11-cookies-lgpd.png) |

No celular:

<img src="docs/screenshots/site/12-celular-inicio.png" alt="Início no celular" width="260"> <img src="docs/screenshots/site/13-celular-materia.png" alt="Matéria no celular" width="260"> <img src="docs/screenshots/site/14-celular-menu.png" alt="Menu no celular" width="260">

**Rádio no site**

| | |
|---|---|
| ![Rádio moderno](docs/screenshots/site/radio-moderno.png) | ![Rádio vinil](docs/screenshots/site/radio-vinil.png) |
| ![Rádio neon](docs/screenshots/site/radio-neon.png) | ![Rádio faixa](docs/screenshots/site/radio-faixa.png) |
| ![Página da rádio](docs/screenshots/site/22-pagina-da-radio.png) | ![TV ao vivo](docs/screenshots/site/23-tv-ao-vivo.png) |
| ![Rádio e músicas (painel)](docs/screenshots/painel/52-radio-e-musicas.png) | ![Configuração da rádio](docs/screenshots/painel/53-config-radio-tv-extras.png) |

**Temas prontos**

| | |
|---|---|
| ![Aurora](docs/screenshots/temas/aurora.png) | ![Gazeta](docs/screenshots/temas/gazeta.png) |
| ![Horizonte](docs/screenshots/temas/horizonte.png) | ![Noturno](docs/screenshots/temas/noturno.png) |
| ![Amazônia](docs/screenshots/temas/amazonia.png) | ![Arena](docs/screenshots/temas/arena.png) |
| ![Essencial](docs/screenshots/temas/essencial.png) | ![Tribuna](docs/screenshots/temas/tribuna.png) |
| ![Carajás](docs/screenshots/temas/carajas.png) | ![Copa Verde](docs/screenshots/temas/canopy.png) |

**Painel**

| | |
|---|---|
| ![Visão geral](docs/screenshots/painel/01-visao-geral.png) | ![Notícias](docs/screenshots/painel/02-noticias.png) |
| ![Escrever notícia](docs/screenshots/painel/03-escrever-noticia.png) | ![Página inicial](docs/screenshots/painel/11-pagina-inicial.png) |
| ![Menus e abas](docs/screenshots/painel/12-menus.png) | ![Temas](docs/screenshots/painel/13-temas.png) |
| ![Anúncios](docs/screenshots/painel/15-anuncios.png) | ![Posições e carrossel](docs/screenshots/painel/17-posicoes-carrossel.png) |
| ![Relatório de anúncios](docs/screenshots/painel/18-relatorio-anuncios.png) | ![Importar matérias](docs/screenshots/painel/10-importar.png) |
| ![Domínio e e-mail](docs/screenshots/painel/26-config-dominio-email.png) | ![Usuários e acessos](docs/screenshots/painel/23-usuarios.png) |
| ![Backups](docs/screenshots/painel/37-backups.png) | ![Monitoramento do servidor](docs/screenshots/painel/38-monitoramento.png) |
| ![Fontes automáticas](docs/screenshots/painel/39-fontes-automaticas.png) | ![Testar fonte](docs/screenshots/painel/41-testar-fonte.png) |
| ![Adicionar em massa](docs/screenshots/painel/43-resultado-em-massa.png) | ![Matéria importada com crédito](docs/screenshots/site/15-materia-importada-com-fonte.png) |
| ![Fotos e vídeos na matéria](docs/screenshots/site/16-fotos-e-videos-na-materia.png) | ![Vídeo das redes](docs/screenshots/painel/46-video-das-redes.png) |
| ![Capa em pé sem corte](docs/screenshots/site/18-capa-sem-corte-na-inicial.png) | ![Anúncio em vídeo](docs/screenshots/painel/48-anuncio-em-video.png) |
| ![Atualizações](docs/screenshots/painel/50-atualizacoes.png) | ![Atualização concluída](docs/screenshots/painel/51-atualizacao-concluida.png) |

As telas usam dados fictícios do `DemoSeeder`. O [manual](docs/manual/README.md) mostra e explica cada item
do painel. Para refazer as capturas: `python3 docs/ferramentas/capturar-telas.py` (detalhes no manual).

## Requisitos

- PHP **8.3** ou superior (os testes automáticos do GitHub rodam em 8.3 e 8.4), com as extensões `pdo_mysql` (ou `pdo_sqlite`),
  `mbstring`, `openssl`, `tokenizer`, `xml`, `ctype`, `json`, `fileinfo`, `gd` (com WebP), `curl`, `dom` e
  `zip`.
- MySQL 8 ou MariaDB 10.6+ (ou SQLite para testes).
- Apache (com `mod_rewrite`) ou Nginx.
- Composer 2 (o pacote pronto já traz as bibliotecas).
- Cron do servidor (uma linha).
- Opcionais: extensão `imagick` (fotos HEIC do iPhone e TIFF), `ffmpeg` (capa automática dos vídeos enviados) e
  `upload_max_filesize`/`post_max_size` maiores para enviar vídeos (o instalador de VPS já ajusta para 320 MB).
- Laravel **13** (versão atual do framework; vem no pacote).

## Instalação

Nunca instalou um site? Os guias explicam cada clique.

| | Guia | Para quem |
|---|---|---|
| 1️⃣ | [Antes de começar](docs/instalacao/antes-de-comecar.md) | Todos: o que você precisa e como baixar o sistema |
| 🌐 | [Instalar no cPanel](docs/instalacao/cpanel.md) | Hospedagem compartilhada (Hostinger, HostGator, KingHost, Locaweb...) |
| 🖥️ | [Instalar na VPS](docs/instalacao/vps.md) | Servidor próprio com Ubuntu (Contabo, DigitalOcean, Vultr, Hetzner, AWS...) |
| 💻 | [Instalar no computador](docs/instalacao/computador.md) | Testar no Windows, Linux ou macOS (localhost) |

**Auto instaladores:** `sudo bash instalar.sh` instala tudo numa VPS Ubuntu e `sudo bash instalar.sh
--atualizar` atualiza; `bash instalar.sh --local` (Linux/macOS) e `instalar-windows.bat` (Windows) preparam o
sistema no computador; `bash instalar.sh --cpanel` cria o banco e o cron no cPanel. O pacote pronto
(`portal-de-noticias.zip`, com a pasta `vendor/`) é gerado pelo GitHub (**Actions**) ou por
`bash docs/ferramentas/empacotar.sh`.

Resumo da instalação manual:

```bash
composer install --no-dev --optimize-autoloader
```

1. Crie um banco de dados vazio (`utf8mb4`).
2. Aponte o domínio para a pasta `public/` (se não der, o `.htaccess` da raiz encaminha para lá).
3. Abra o endereço no navegador: o instalador grava o `.env`, cria as tabelas, as editorias, as páginas, a
   página inicial e o super admin.
4. Configure o cron (abaixo).

Para ver o sistema com dados de exemplo: `php artisan db:seed --class=DemoSeeder`.

## Tarefas agendadas e fila

Uma única linha no cron cuida de tudo:

```
* * * * * cd /caminho/do/portal && php artisan schedule:run >> /dev/null 2>&1
```

| Quando | O quê |
|---|---|
| a cada minuto | processa a fila (newsletter, confirmações) e para sozinho (próprio para hospedagem compartilhada) |
| a cada minuto | sinal de vida do agendador (o monitoramento avisa se o cron parar) |
| a cada 5 minutos | tira da faixa "Urgente" as notícias cujo prazo acabou e busca matérias nas **fontes automáticas** cujo intervalo venceu |
| de hora em hora | grava a leitura do servidor (disco, memória, carga, banco) e manda alerta por e-mail se houver problema; faz o **backup automático** no horário escolhido |
| a cada 6 horas | confere se saiu versão nova do sistema (release ou branch principal) e avisa por e-mail |
| semanal | apaga estatísticas diárias com mais de 400 dias e falhas antigas da fila |

Comandos úteis:

| Comando | Para quê |
|---|---|
| `php artisan portal:atualizar` | atualiza para a última versão publicada (`--verificar`, `--arquivo=pacote.zip`) |
| `php artisan portal:backup completo` | backup (tipos: `completo`, `banco`, `materias`, `imagens`) |
| `php artisan portal:restaurar arquivo.zip` | restaura um backup (`--usar-chave` ao mudar de servidor) |
| `php artisan portal:fontes --todas` | busca agora em todas as fontes automáticas |
| `php artisan portal:importar-links links.txt` | adiciona em massa as matérias dos links do arquivo |
| `php artisan portal:monitor` | grava a leitura do servidor e mostra os alertas |
| `php artisan portal:import arquivo.xml --baixar-imagens` | importa o site antigo (WordPress, CSV ou RSS) |
| `php artisan portal:breaking-cleanup` · `portal:prune-stats` · `optimize` | manutenção |

## Segurança

Detalhes em [Segurança e LGPD](docs/seguranca-e-lgpd.md).

- Permissões conferidas no servidor em todas as ações (middleware por permissão e Policies); repórter não
  edita matéria de outro nem matéria publicada.
- Texto das matérias limpo no servidor (lista de etiquetas permitidas; sem scripts, eventos ou
  `javascript:`); vídeos e redes sociais montados pelo sistema a partir do link.
- Imagens regravadas pelo GD (descarta conteúdo escondido) e scripts bloqueados na pasta `uploads`; anexos
  de leitores fora da pasta pública, baixados só pelo painel.
- Senhas com bcrypt, limite de tentativas de login, aviso de login por e-mail, contas desativáveis.
- Proteção CSRF, armadilhas contra robôs nos formulários e limite de envios por minuto.
- Painel com Content-Security-Policy rígida (só scripts do próprio domínio); site público com
  `frame-ancestors`, `nosniff` e `Referrer-Policy` (redes de anúncio precisam carregar scripts externos).
- Senha do e-mail criptografada no banco. Códigos extras e domínio/e-mail só pelo super admin.

## Desenvolvimento e testes

```bash
composer install
cp .env.example .env && php artisan key:generate
php -S 127.0.0.1:8000 -t public server.php   # ou: bash instalar.sh --local
php artisan test
vendor/bin/pint
```

Os testes usam SQLite em memória (`pdo_sqlite`). Cobrem: páginas públicas, link curto, rascunhos e
agendadas escondidas, redirecionamento de endereço antigo, busca, contagem de leituras (sem robôs),
comentários (moderação, robôs e HTML escapado), newsletter com dupla confirmação, "Envie sua notícia"
(anexo e bloqueio de `.php`), ao vivo, anúncios (impressão, clique, pausado/vencido/agendado/limite,
carrossel com links, AdSense, Ad Manager, consentimento, editoria, aparelho, matéria específica, dentro do
texto, matéria sem anúncio, desligar tudo), fluxo da redação (repórter só envia para revisão, editor
publica), limpeza do HTML, agendamento, versões, capa com WebP, vídeos, permissões por perfil, proteção do
super admin, conta desativada, página inicial (ordem, ligar/desligar, modelos, todos os tipos de seção),
menu com submenu, temas, configurações, importação de WordPress e CSV com datas originais, datas de edição
ocultas ou específicas, aviso de login, recuperação de senha, contato personalizado, domínio e e-mail,
instalador e cabeçalhos de segurança.

## Estrutura do projeto

```
app/
  Enums/                 perfis e permissões (Role), situação e tipo da notícia
  Http/Controllers/      site (Site/), painel (Admin/), login (Auth/) e instalador
  Http/Middleware/       instalação, permissões, cabeçalhos de segurança
  Mail/ Notifications/   e-mails (newsletter, aviso de login, recuperação de senha)
  Models/                tabelas (posts, categories, ads, home_sections...)
  Policies/              quem edita e apaga cada notícia
  Services/              anúncios, montagem do texto, imagens, leituras, consultas e importação
  Support/               configurações, temas, limpeza de HTML, vídeos, e-mail, modelos da página inicial
config/                  portal.php (versão), themes.php (temas), ads.php (posições de anúncio)
database/                migrations e seeders (conteúdo inicial e demonstração)
public/css, public/js    estilos e scripts do site e do painel (sem bibliotecas)
resources/views/         telas Blade: site/, admin/, auth/, install/, emails/
resources/themes/        temas próprios (opcional, veja docs/temas.md)
routes/                  web.php e console.php (agendamentos e comandos)
tests/                   testes PHPUnit
docs/                    instalação, manual, guias e capturas de tela
```

## Licença e autoria

**Criado e desenvolvido por [Edton Braz](https://www.linkedin.com/in/edton-braz-8b61732a0).** O crédito
"Desenvolvido por Edton Braz" aparece no rodapé do site, no painel, no instalador e nas telas de acesso, e no
cabeçalho de cada arquivo de código. A licença proíbe remover, alterar, esconder ou ofuscar esse crédito.

O código, as telas, os temas e a documentação deste sistema são de propriedade exclusiva de **Edton Kaik
Braz Da Conceição**, com todos os direitos reservados. É um software de **código fechado**: não pode ser
copiado, vendido, revendido, reutilizado, cedido ou instalado para terceiros sem autorização por escrito do
titular ([LICENSE](LICENSE)). As bibliotecas de terceiros (Laravel, Symfony, Dompdf e as demais listadas em
[THIRD-PARTY-NOTICES.md](THIRD-PARTY-NOTICES.md)) seguem as licenças de seus autores.
