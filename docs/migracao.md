# Migração de outro site

Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

[← README](../README.md) · [Manual](manual/README.md) · [Trocar o site no ar, passo a passo](trocar-site-antigo-hostinger.md)

Para trazer o arquivo de notícias de outro site **com as datas originais**. Sistemas próprios têm
importador específico: veja [Sistema antigo (PHP próprio)](#sistema-antigo-php-proprio-passo-a-passo-na-hostinger). Fica em **Painel › Importar
matérias** (Super admin, Dono e Editor). Backups `.sql` do WordPress e do sistema antigo (PHP próprio) também
entram por lá (seção *Backup do banco de dados*), em etapas e com barra de progresso.

![Importar matérias](screenshots/painel/10-importar.png)

## De onde importar

| Origem | Como obter o arquivo | O que vem |
|---|---|---|
| **WordPress** | No site antigo: **Ferramentas › Exportar › Posts › Baixar arquivo de exportação** (XML) | Título, texto, resumo, endereço, data de publicação e de edição, categoria, tags, imagem destacada e autor |
| **Planilha CSV** | Excel ou Google Planilhas › Salvar como CSV | As colunas abaixo |
| **Feed RSS** | Endereço `/feed` do site antigo | As matérias mais recentes do feed (normalmente 10 a 50) |
| **Backup do banco (.sql)** | phpMyAdmin › **Exportar** (WordPress ou sistema antigo (PHP próprio)) | Todas as matérias, editorias, tags, autores (viram usuários) e fotos |

## Colunas da planilha CSV

Primeira linha com os nomes. Separador vírgula ou ponto e vírgula. Só `titulo` é obrigatória.

| Coluna | Exemplo |
|---|---|
| `titulo` | Ponte é inaugurada no centro |
| `subtitulo` | Obra levou dois anos |
| `chapeu` | Infraestrutura |
| `texto` | HTML ou texto com uma linha em branco entre parágrafos |
| `resumo` | Texto curto para listas |
| `editoria` | Cidades (criada se não existir) |
| `tags` | obras, ponte, centro |
| `data_publicacao` | 31/05/2019 14:30 ou 2019-05-31 14:30 |
| `data_atualizacao` | 01/06/2019 09:00 |
| `imagem` | https://siteantigo.com.br/fotos/ponte.jpg |
| `credito_imagem` | João Silva |
| `autor` | Nome igual ao de um usuário do painel |
| `video` | https://www.youtube.com/watch?v=... |
| `endereco` | ponte-e-inaugurada-no-centro (o final do link antigo) |

## Opções

- **Editoria padrão** para matérias sem editoria ("Sem categoria"/"Uncategorized" do WordPress também cai
  aqui).
- **Autor:** um usuário fixo ou pelo nome que vier no arquivo.
- **Importar como publicadas** (com a data original) ou **rascunhos** para revisar antes.
- **Baixar as imagens para o portal** (recomendado: o site antigo pode sair do ar). Desmarcado, as capas
  continuam carregando do endereço antigo.
- **Atualizar matérias já importadas:** quem tem o mesmo endereço é atualizada em vez de pulada. Sem isso,
  repetir a importação não duplica nada.
- **Mostrar "Atualizado em"** com a data de edição do site antigo. Desmarcado, as matérias mostram só a data
  de publicação.

## Arquivos grandes

O navegador e a hospedagem limitam o tamanho do envio. Para exportações grandes (milhares de matérias), use o
comando no servidor (Terminal do cPanel ou SSH):

```bash
php artisan portal:import /caminho/export.xml --baixar-imagens
php artisan portal:import materias.csv --editoria=cidades --autor=redacao@portal.com.br
php artisan portal:import https://siteantigo.com.br/feed --tipo=rss
```

Opções: `--tipo=wordpress|csv|rss`, `--editoria=slug`, `--autor=email`, `--baixar-imagens`, `--atualizar`,
`--rascunho`, `--mostrar-atualizacao`.

No WordPress, exporte por período (**Ferramentas › Exportar** permite filtrar por datas) para gerar arquivos
menores, se precisar.

## Depois de importar

1. Abra algumas matérias e confira texto, imagem e data.
2. Ajuste as editorias criadas (cor, ordem, menu) em **Editorias** e monte o menu.
3. Envie os novos mapas do site ao Google Search Console ([Google e SEO](google-e-seo.md)).
4. Se o domínio é o mesmo do site antigo, mantenha o **endereço final** das matérias (o importador usa o
   nome do post do WordPress ou a coluna `endereco`), assim os links antigos compartilhados continuam
   chegando à matéria certa.

## Matérias novas com data antiga

Também dá para cadastrar uma matéria à mão com data passada: em **Escrever notícia**, preencha **Data e hora
de publicação** com a data original e clique em **Publicar**. Ela entra no lugar certo das listas, do mapa do
site e do RSS, sem aparecer como "nova".

---

## Sistema antigo (PHP próprio) (passo a passo na Hostinger)

O site antigo (PHP próprio) é um sistema em PHP próprio: as notícias estão no banco MySQL (tabela
`noticias_table`) e as fotos ficam na pasta `editor/midia/` do site. O comando abaixo traz tudo:

| Do site antigo | Vira no portal |
|---|---|
| Editorias (`categorias_noticias_table`) | Editorias, com os nomes corrigidos (Música, TBT, BBB 23) |
| Notícias, com até 6 blocos de texto | Uma matéria com o texto inteiro, na mesma ordem |
| Foto principal e legenda ("Reprodução", "Ag. Pará"...) | Foto de capa, com a etiqueta de crédito em cima da foto |
| Fotos dos blocos 2 a 6 e legendas | Fotos dentro do texto, cada uma com a sua etiqueta |
| YouTube e Instagram dos blocos | Vídeos e posts incorporados no texto |
| Notícias de vídeo | Matérias do tipo Vídeo, com a miniatura do YouTube como capa |
| Palavra-chave | Chapéu (menos "MEU PORTAL") |
| Região (Tucuruí, Breu Branco...) | Campo "Local" e uma tag com o nome da cidade |
| Notícias desativadas | Matérias arquivadas (fora do site, mas guardadas) |
| Matérias de teste desativadas ("Teste", "Lorem ipsum"...) | Não entram |
| Banners (A_1 a N_5, DESTAQUE, HS_TOP, HS_BOTTOM) com link, em webp, gif, jpg, png ou mp4 | Anúncios de imagem ou de vídeo, já com o link de cada anunciante. F, K, L, HS_TOP e HS_BOTTOM não apareciam nas páginas de notícias: entram desligados |
| Banner de dentro da matéria (`banner/noticias/{id}_banner_img_N`) | Imagem com o link do anunciante, no mesmo trecho do texto |
| `img/hs-site.png` e `img/hs-logo.png` | Logo do site e ícone |
| Usuários administradores | Contas de Editor com a mesma senha |
| Leitores cadastrados | Não são migrados (dados pessoais ficam de fora, LGPD) |
| Links antigos (`index.php`, `noticias.php?id=10`, `...php?id=123`) | Redirecionam (301) para a página nova |

> **Vai substituir o site que está no ar?** Use o guia completo [Trocar o site antigo pelo portal na
> Hostinger](trocar-site-antigo-hostinger.md): ele monta e testa o portal num endereço provisório, faz a troca
> em 15 a 30 minutos e tem a volta pronta. O texto abaixo é o resumo do importador.

### Antes de começar: subir sem perder nada

A troca foi pensada para **nunca apagar o site antigo**. O portal novo usa um **banco novo** e o site antigo
vai para uma pasta guardada; se algo der errado, dá para voltar em 5 minutos (veja
[Voltar ao site antigo](#voltar-ao-site-antigo-se-algo-der-errado)).

Faça estas cópias antes de mexer em qualquer coisa:

1. **Backup da Hostinger:** hPanel › **Arquivos › Backups** › *Gerar novo backup*. Espere terminar e baixe os
   dois arquivos (arquivos do site e banco de dados).
2. **Banco antigo:** hPanel › **Bancos de dados › phpMyAdmin** › escolha o banco antigo › **Exportar** ›
   *Rápido* / *SQL* › **Executar**. Guarde o `.sql`.
3. **Arquivos antigos:** Gerenciador de Arquivos › clique com o botão direito em `public_html` › **Compactar**
   (zip) › baixe o zip.
4. Guarde as três cópias em **dois lugares** (computador e Google Drive).

Outras dicas:

- Escolha um horário de pouco acesso: o site fica fora do ar enquanto troca (de 15 a 30 minutos).
- Confira se o plano tem **Acesso SSH** (hPanel › **Avançado › Acesso SSH**). Não é obrigatório: a migração
  também roda pelo painel do portal (passo 5) ou pelo Cron (passo 6).

### 1. Guardar o site antigo fora do ar

No **Gerenciador de Arquivos**, dentro de `domains/meusite.com.br/`:

1. Crie a pasta `site-antigo`.
2. Entre em `public_html`, selecione **tudo** e mova para `site-antigo`.
3. Envie o arquivo `.sql` do banco antigo para `domains/meusite.com.br/` (fora da `public_html`) e renomeie
   para `banco-antigo.sql`.

O banco antigo continua no MySQL; não precisa apagar.

### 2. PHP 8.3 e banco novo

1. hPanel › **Avançado › Configuração do PHP**: escolha **PHP 8.3**. Em *Opções do PHP*, coloque
   `upload_max_filesize` e `post_max_size` em `64M` e `memory_limit` em `512M`.
2. hPanel › **Bancos de dados › Gerenciamento**: crie um banco novo e um usuário (anote os três: banco,
   usuário e senha). Não use o banco antigo.

### 3. Enviar e instalar o portal

Siga os passos 4 e 5 de [Instalar no cPanel / hPanel](instalacao/cpanel.md): envie o
`portal-de-noticias.zip` para a `public_html`, extraia, abra `https://meusite.com.br/install`, preencha o banco
novo e crie a conta de super administrador.

### 4. Testar a migração com 20 notícias

Abra o **Terminal** (hPanel › Avançado › Acesso SSH, ou o terminal do navegador) e rode:

```bash
cd ~/domains/meusite.com.br/public_html
php artisan portal:importar-sistema-antigo ../banco-antigo.sql --pasta=../site-antigo --limite=20
```

Abra o site e confira as matérias, as fotos e os créditos.

### 5. Migrar tudo

**No computador (localhost), para testar antes:** deixe o `.sql` e o `.zip` do site antigo numa pasta do
computador (por exemplo `C:\migracao\`) e cole os dois caminhos nos campos abaixo. O arquivo de 4 GB **não**
passa pelo botão de envio: ele é lido direto do disco.

**Pelo painel (sem terminal):** Painel › Conteúdo › **Importar matérias** › *Backup do banco de dados (.sql)*.
Em *Caminho do arquivo já no servidor* cole `/home/USUARIO/domains/meusite.com.br/banco-antigo.sql`, em
*Arquivos do site antigo* cole `/home/USUARIO/domains/meusite.com.br/site-antigo` (ou o caminho do `.zip` do site
antigo baixado da hospedagem, sem extrair) e clique em **Enviar e conferir**
e depois em **Começar importação**. A barra mostra o andamento; se a página fechar, abra de novo e clique em
**Continuar importação**. Nada é duplicado.

**Pelo terminal:**


```bash
cd ~/domains/meusite.com.br/public_html
nohup php artisan portal:importar-sistema-antigo ../banco-antigo.sql --pasta=../site-antigo > ../migracao.log 2>&1 &
tail -f ../migracao.log
```

- `nohup ... &` deixa o comando rodando mesmo se a conexão do terminal cair. `tail -f` mostra o andamento
  (aperte Ctrl+C para parar de olhar; a migração continua).
- Com cerca de 5 mil notícias e fotos, leva de 30 minutos a algumas horas.
- Pode rodar de novo quantas vezes precisar: o que já foi importado é pulado. Para continuar de um ponto,
  use `--a-partir-de=NÚMERO` (o log mostra a última notícia lida).

### 6. Sem SSH: rodar pelo Cron

hPanel › **Avançado › Cron Jobs** › crie um cron **a cada minuto** com o comando:

```
cd /home/USUARIO/domains/meusite.com.br/public_html && php artisan portal:importar-sistema-antigo ../banco-antigo.sql --pasta=../site-antigo >> ../migracao.log 2>&1
```

Quando o arquivo `migracao.log` mostrar a linha final (`Editorias novas: ... notícias: ...`), **apague esse
cron**. Enquanto uma migração roda, as chamadas seguintes só avisam e saem; rodar de novo depois não
duplica nada, mas gasta recursos à toa.

### 7. Depois da migração

1. Crie o cron permanente do portal (passo 6 de [Instalar no cPanel / hPanel](instalacao/cpanel.md)).
2. **Publicidade › Anúncios**: os banners entram com o nome `Site antigo – A_1` etc. Confira a posição de
   cada grupo e ajuste se precisar. Posições usadas (tiradas das páginas do site antigo): DESTAQUE → topo;
   A → depois da manchete; B e E → entre seções; C e G → lateral (topo); D e M → lateral fixa; H → antes do
   rodapé; I e J → dentro das listas; N → depois da matéria. Em **Posições e carrossel**, ligue o carrossel nas posições com vários
   banners.
3. **Organização do site › Menus e abas**: monte o menu (por exemplo Notícias, Tucuruí, Região, Vídeos).
4. **Configurações › Logo e ícone**: confira o logo, escolha o que mostrar no cabeçalho e as cores da etiqueta
   de crédito.
5. **Usuários e acessos**: a equipe do site antigo entra com o mesmo e-mail e senha. Ajuste os perfis.
6. Envie o mapa do site novo no Google Search Console: `https://meusite.com.br/sitemap.xml`.
7. Guarde a pasta `site-antigo` por algumas semanas. Depois de conferir tudo, apague-a para liberar espaço.

### Voltar ao site antigo (se algo der errado)

O banco antigo não foi tocado e os arquivos antigos estão em `site-antigo`. Para voltar:

1. Gerenciador de Arquivos › `domains/meusite.com.br/`: crie a pasta `portal-novo`.
2. Entre em `public_html`, selecione tudo e mova para `portal-novo`.
3. Entre em `site-antigo`, selecione tudo e mova de volta para `public_html`.
4. hPanel › **Avançado › Configuração do PHP**: volte para a versão que o site antigo usava (você anotou antes
   de trocar; confira em [Trocar o site antigo](trocar-site-antigo-hostinger.md#fase-0-antes-de-começar)).
5. Abra o site: ele está como antes. O portal novo fica guardado em `portal-novo` com tudo o que foi feito;
   para tentar de novo, faça o caminho inverso.

Se precisar de mais que isso, restaure o backup que a Hostinger gerou (hPanel › Arquivos › Backups ›
Restaurar).

**Depois que o portal novo estiver no ar:** em Administração › **Backups**, ligue o backup automático diário e
baixe uma cópia de vez em quando. Guarde a pasta `site-antigo` e o `.sql` antigo por pelo menos 30 dias.

### Opções do comando

| Opção | Para que serve |
|---|---|
| `--pasta=` | Pasta do site antigo ou o `.zip` dele (o sistema acha `editor/midia` sozinho, mesmo dentro de `public_html/`) |
| `--url=https://meusite.com.br` | Se a pasta não existir mais, baixa as fotos do site antigo ainda no ar |
| `--limite=20` | Importa só algumas notícias, para testar |
| `--a-partir-de=3000` | Continua a partir da notícia de número 3000 |
| `--autor=email@...` | Quem assina as matérias "Redação Exemplo" (padrão: o super administrador) |
| `--rascunho` | Importa como rascunho, para revisar antes de publicar |
| `--atualizar` | Atualiza as matérias já importadas |
| `--sem-fotos`, `--sem-banners`, `--sem-equipe`, `--sem-logos` | Pula essa parte |

### Problemas comuns

| Sintoma | Solução |
|---|---|
| `Could not open input file: artisan` | Rode o comando dentro da `public_html` (onde está o arquivo `artisan`). |
| "fotos não achadas" alto no final | Confira o caminho de `--pasta`: a pasta ou o `.zip` precisa conter `editor/midia` (pode ser dentro de uma subpasta). |
| O terminal fechou no meio | Rode de novo com `--a-partir-de=` a última notícia do log. Nada é duplicado. |
| Matéria aparece sem foto | A foto não estava na pasta antiga. Envie pela tela da matéria. |
| Banner na posição errada | Publicidade › Anúncios › Editar › Posição. |
