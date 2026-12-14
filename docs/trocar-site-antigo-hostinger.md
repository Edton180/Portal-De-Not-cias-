# Trocar o site antigo pelo Portal de Notícias (Hostinger / hPanel)

Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

[← README](../README.md) · [Migração de outro site](migracao.md) · [Instalar no cPanel / hPanel](instalacao/cpanel.md) · [Backup](backup.md)

Guia completo para **substituir o site que está no ar** (por exemplo, o sistema PHP antigo do Meu Portal em
`meusite.com.br`) por este portal, **sem perder nada**, com backup antes e volta rápida se algo der errado.
Serve para qualquer hospedagem da Hostinger (hPanel). Em outra hospedagem com cPanel, os passos são os mesmos
com outros nomes de menu (veja o [guia do cPanel](instalacao/cpanel.md)).

> **A ideia central:** o site antigo **não é apagado nem alterado** até o último minuto. O portal novo é
> montado e testado num endereço provisório (`novo.meusite.com.br`), com um **banco de dados novo**. Só quando
> tudo estiver conferido é que as pastas são trocadas, o que leva de 15 a 30 minutos. O banco antigo nunca é
> tocado, então voltar atrás é sempre possível.

Troque `meusite.com.br` pelo domínio do seu cliente e `USUARIO` pelo seu usuário da hospedagem (o hPanel mostra
em **Acessar: FTP · SSH · IP**; é algo como `u` seguido de números).

## Respostas rápidas (leia primeiro)

**Se eu só fizer o backup da Hostinger e restaurar, o site novo aparece?**
Não. O backup da Hostinger é uma **rede de segurança**: ele guarda uma foto do site antigo (arquivos e banco) e
devolve o site antigo do jeito que estava. Ele não transforma o site antigo em portal novo. Quem faz a
transformação (matérias, fotos, banners, equipe, créditos) é a **importação do próprio painel**, na fase 4.
Segundo a Hostinger, restaurar um backup (arquivos e banco de dados) **substitui** os arquivos e bancos atuais do site pela versão escolhida, e o botão **Restaurar site** devolve os dois juntos; depois de alguns minutos, arquivos e banco estão restaurados, automaticamente. Pelo que a tela de Backups da Hostinger informa, o backup **não inclui arquivos `.sql` soltos na pasta do
site, cache e plugins de backup**, e arquivos e banco são restaurados em separado. Por isso, além dele, você
exporta o banco por conta própria (fase 1).

**As fotos e as matérias passam pelo painel, sem eu copiar arquivos?**
Sim. Em **Conteúdo › Importar matérias › Backup do banco de dados** o painel lê o `.sql` e as fotos do site
antigo e monta tudo no padrão novo. Você escolhe **um** destes dois caminhos (a fase 4 explica):

| Caminho | Quando usar | O que você faz |
|---|---|---|
| **A. Pelo servidor** (o mais simples) | O site antigo e o portal novo estão **na mesma hospedagem** (o caso mais comum) | Nada para enviar: você só informa a pasta do site antigo. Os 4 GB de fotos não viajam pela internet. |
| **B. Um clique pelo painel** | O site antigo está em **outra** hospedagem, ou você tem só os arquivos no computador/Drive | Em **Conteúdo › Importar matérias**, escolha o `.sql` e o `.zip` do site e clique em **Executar importação**. Envio **por partes e retomável**, vários GB, e a importação começa sozinha. |

**E o Google Drive?**
Use o Drive como **cópia de segurança**. O painel não lê o Drive direto. Se precisar do caminho B, baixe os
arquivos do Drive para o aparelho e escolha-os no painel. Subir 4 GB é demorado: com o site antigo na mesma
hospedagem, o caminho A evita isso.

**Quanto tempo o site fica fora do ar?**
Nenhum. O portal novo é montado num endereço de teste. A troca (fase 6) leva de 15 a 30 minutos, e dá para
voltar ao site antigo em 5 minutos.

---

## Visão geral

| Fase | O que fazer | Mexe no site no ar? | Tempo |
|---|---|---|---|
| 0 | Checagens antes de começar | Não | 15 min |
| 1 | **Backups** (3 camadas) | Não | 30 min a 2 h |
| 2 | Preparar: endereço de teste, PHP 8.3, banco novo, enviar o portal | Não | 30 min |
| 3 | Instalar no endereço de teste | Não | 10 min |
| 4 | Importar as matérias, fotos, banners e equipe | Não | 30 min a algumas horas |
| 5 | Conferir tudo (lista de verificação) | Não | 1 h |
| 6 | **A troca** | **Sim** | 15 a 30 min |
| 7 | Depois da troca | Não | 30 min |
| 8 | Voltar ao site antigo (só se precisar) | Sim | 5 min |

Faça as fases 0 a 5 em qualquer dia e horário. Só a fase 6 precisa de horário de pouco acesso e de aviso à
redação.

---

## Fase 0: antes de começar

Confira cada item:

- [ ] **A hospedagem não vence nos próximos dias.** O hPanel mostra o vencimento no topo do **Painel de
  controle**. Renove antes de mexer: um site fora do ar por vencimento no meio da troca é o pior cenário.
- [ ] **Anote a versão de PHP que o site antigo usa hoje** (hPanel › **Avançado › Configuração do PHP**).
  Você vai precisar dela para voltar atrás. Este portal exige **PHP 8.3 ou mais novo**.
- [ ] **Espaço em disco:** hPanel › **Plano de hospedagem** (uso de disco). Precisa caber o site antigo, o portal
  novo e as fotos. O portal guarda várias cópias de cada foto em tamanhos diferentes, então as fotos ocupam
  mais que no site antigo.
- [ ] **Você tem o pacote do portal:** `portal-de-noticias.zip`, já com as bibliotecas (veja
  [Como baixar](instalacao/antes-de-comecar.md#2-baixar-o-sistema)).
- [ ] **Você é o dono da conta** da hospedagem (ou tem as senhas do hPanel) e o **super administrador** do
  portal novo será você.
- [ ] **Avisou a redação** de que haverá uma janela de troca (fase 6).

---

## Fase 1: backups (não pule nenhuma camada)

São três camadas, porque cada uma cobre uma falha diferente.

### Camada A: backup da Hostinger

1. hPanel › **Arquivos › Backups › Gerenciar backups**.
2. Em **Backups manuais**, clique em **Criar backup**. A Hostinger permite um backup manual a cada 24 horas;
   os automáticos são semanais (a tela mostra o último e o próximo).
3. Espere terminar e confira na aba **Restaurar e baixar**. Baixe os arquivos do site e o do banco de dados.

> **Atenção, a Hostinger não leva tudo.** Ela avisa que os backups **não incluem** arquivos de plugins de
> backup, cache e **arquivos de exportação de banco de dados** (como um `.sql` solto na pasta do site). Por
> isso a camada B é obrigatória: **não conte só com o backup da Hostinger**.

### Camada B: o banco de dados, exportado por você

1. hPanel › **Bancos de dados › Gerenciamento** › no banco do site antigo, clique em **phpMyAdmin**.
2. No phpMyAdmin, clique no nome do banco (à esquerda) e depois em **Exportar**.
3. Método **Rápido**, formato **SQL** › **Exportar**. O navegador baixa o arquivo.
4. Renomeie para `banco-antigo-AAAA-MM-DD.sql` (com a data de hoje).
5. **Confira:** abra o arquivo num editor de texto. Ele deve ter milhares de linhas e conter
   `CREATE TABLE` e `INSERT INTO` com o nome das tabelas das notícias. Arquivo com poucos KB é sinal de erro.

Se o phpMyAdmin demorar ou falhar com banco grande: use o método **Personalizado** e, em *Compressão*, escolha
**zip**. O portal aceita `.sql`, `.zip` e `.gz`.

### Camada C: os arquivos do site antigo

1. hPanel › **Gerenciador de arquivos** › pasta `public_html` › selecione **tudo** › botão direito ›
   **Compactar** (zip) → baixe o `.zip`.
2. Site muito grande (vários GB)? A compactação pode demorar ou falhar. Alternativa: baixe por **FTP**
   (FileZilla, com os dados de **Acessar › FTP**). Se for inviável baixar tudo, baixe pelo menos as pastas
   `editor` e `img` (fotos e logos): o resto é código, que também está no backup da Hostinger.

### Fechando a fase 1

- Guarde as cópias em **dois lugares** (computador e Google Drive, por exemplo).
- Teste se o `.zip` abre no computador e se o `.sql` abre no editor de texto.
- **Nunca deixe o arquivo `.sql` dentro de `public_html`**: qualquer pessoa que adivinhar o nome baixa o banco
  inteiro. Se precisar dele no servidor, ele vai numa pasta **fora** da `public_html` (veja a fase 4).

---

## Fase 2: preparar o terreno

### 2.1 Endereço de teste

1. hPanel › **Domínios › Subdomínios** › crie `novo` (fica `novo.meusite.com.br`).
2. Anote a **pasta** que o hPanel mostra para o subdomínio (normalmente `public_html/novo`, dentro de
   `domains/meusite.com.br/`).
3. Em **Segurança › SSL**, espere o cadeado do subdomínio ficar ativo.

### 2.2 PHP 8.3 e limites

1. hPanel › **Avançado › Configuração do PHP**. Escolha **PHP 8.3** (ou mais novo).
2. Em **Extensões**, confirme `gd`, `zip`, `fileinfo`, `pdo_mysql`, `mbstring` e `curl`.
3. Em **Opções do PHP**: `upload_max_filesize` e `post_max_size` em `64M`, `memory_limit` em `512M` e
   `max_execution_time` em `300`.

> **Cuidado com o site antigo.** Se a Hostinger aplicar a versão do PHP ao domínio inteiro (o subdomínio
> herda), trocar para 8.3 muda também o site antigo que está no ar. Depois de trocar, **abra o site antigo e
> navegue por ele**. Se aparecer erro, volte o PHP para a versão que você anotou e use o **Plano B** da
> fase 4 (importar no computador). Se a tela deixar escolher o PHP só do subdomínio, o site antigo não é
> afetado até a fase 6.

### 2.3 Banco de dados novo

1. hPanel › **Bancos de dados › Gerenciamento** › crie um banco **novo** e um usuário **novo** com senha forte.
2. Anote os três dados: nome do banco, usuário e senha (a Hostinger coloca um prefixo como `u123456789_`;
   use o nome completo que ela mostrar). O servidor é `localhost`.
3. **Nunca use o banco antigo como destino do portal novo.**

### 2.4 Enviar o portal

1. **Gerenciador de arquivos** › pasta do subdomínio (a que você anotou) › **Carregar** › `portal-de-noticias.zip`.
2. Botão direito no zip › **Extrair**. Confira se apareceram `artisan`, `.htaccess` e as pastas `app`, `public`
   e `vendor` (ative **Configurações › Mostrar arquivos ocultos** para ver o `.htaccess`).
3. Apague o zip.
4. Permissões (botão direito › **Alterar permissões**): `storage`, `bootstrap/cache` e `public/uploads` com
   **755** (ou 775, se a hospedagem pedir).

---

## Fase 3: instalar no endereço de teste

1. Abra `https://novo.meusite.com.br`. O instalador abre sozinho.
2. Preencha:

| Bloco | O que colocar |
|---|---|
| Servidor | Só conferir: tudo com ✔. Um ✘ diz o que corrigir. |
| Portal | Nome do portal; **endereço do site: `https://novo.meusite.com.br`** (provisório); tema. **Não marque** "dados de demonstração". |
| Banco de dados | MySQL, servidor `localhost`, porta 3306 e os dados do banco **novo** (passo 2.3). |
| Super admin | Seu nome, e-mail e senha (mínimo 8 caracteres). |

3. Clique em **Instalar o portal** e entre no painel.

**No endereço de teste, não ligue** em *Configurações › Domínio e e-mail* a opção **Levar todo acesso para o
endereço principal**, e **não publique matérias novas** (para o endereço provisório não ficar gravado nas
fotos do texto). O Google pode achar o endereço de teste: ele é temporário e será desativado na fase 7.

---

## Fase 4: importar o site antigo

O importador lê o `.sql` e as fotos do site antigo e monta tudo no padrão do portal novo (veja a tabela do
que vira o quê em [Migração de outro site](migracao.md#sistema-antigo-php-proprio-passo-a-passo-na-hostinger)).
**Não precisa subir os 4 GB do site:** as fotos são lidas direto da pasta do site antigo, que já está na
hospedagem.

### 4.1 Pelo painel (sem terminal)

Entre em **Conteúdo › Importar matérias › Backup do banco de dados (.sql)** e siga **um** dos caminhos.

**Caminho A: arquivos já na hospedagem (recomendado)**

1. No **Gerenciador de arquivos**, dentro de `domains/meusite.com.br/`, crie a pasta `importacao` (**fora** da
   `public_html`) e coloque nela o `.sql` da camada B (pode enviar pelo próprio Gerenciador de arquivos).
2. Abra **Avançado: arquivos que já estão na hospedagem** e, em **Caminho do banco no servidor**, cole:
   `/home/USUARIO/domains/meusite.com.br/importacao/banco-antigo-AAAA-MM-DD.sql`
3. Em **Pasta ou .zip do site antigo no servidor**, cole `/home/USUARIO/domains/meusite.com.br/public_html`.
   O sistema acha `editor/midia` sozinho.

**Caminho B: um clique, pelo painel (qualquer hospedagem)**

Onde fica: painel do portal › menu **Conteúdo › Importar matérias**, quadro **Importar o site antigo de uma vez**
(aparece para o super administrador).

1. Em **1) Backup do banco de dados**, escolha o `.sql` (ou `.zip`/`.gz`).
2. Em **2) Arquivos do site antigo**, escolha o `.zip` do `public_html` (as fotos). Se esse `.zip` já tiver o
   `.sql` dentro, você pode pular o passo 1: o sistema usa o maior `.sql` do zip.
3. Mais abaixo, escolha a editoria padrão, o autor e se entram **publicadas** ou como **rascunho**.
4. Clique em **Executar importação**. O painel envia os arquivos em partes (aceita vários GB), reconhece o
   formato (sistema antigo ou WordPress) e **já começa a importar as matérias**, sem outro clique.
5. Deixe a página aberta até a barra terminar. Internet caiu ou a página fechou? Abra a tela de novo, escolha
   **os mesmos arquivos** e clique em **Executar importação**: o envio continua de onde parou.
6. Os arquivos ficam em `storage/app/importacoes`, fora da pasta pública, e são apagados quando você clica em
   **Apagar o arquivo do backup** no fim.

**Caminho A, depois:**

1. Clique em **Enviar e conferir (sem começar)**. A tela mostra o formato (sistema antigo) e **quantas matérias há no backup**:
   anote esse número.
2. Clique em **Começar importação**. A barra mostra o andamento. Se a página fechar, abra de novo e clique em
   **Continuar importação**. Nada é duplicado.
3. No fim, clique em **Apagar o arquivo do backup**.

### 4.2 Pelo terminal (SSH), mais rápido e sem limite de tempo

hPanel › **Avançado › Acesso SSH** (ou o terminal do navegador). Na Hostinger a porta do SSH é a **65002**
(`ssh -p 65002 u123456789@IP`). Rode `php -v` e confirme PHP 8.3 ou mais novo; se aparecer versão menor, use
`export PATH="/opt/alt/php83/usr/bin:$PATH"` e rode de novo. O SSH não existe em todos os planos.

```bash
cd ~/domains/meusite.com.br/public_html/novo
php artisan portal:importar-sistema-antigo ../../importacao/banco-antigo-AAAA-MM-DD.sql --pasta=../ --limite=20
```

Confira as 20 matérias no site e, estando tudo certo, rode sem o `--limite`, em segundo plano:

```bash
nohup php artisan portal:importar-sistema-antigo ../../importacao/banco-antigo-AAAA-MM-DD.sql --pasta=../ > ../../migracao.log 2>&1 &
tail -f ../../migracao.log
```

(`Ctrl+C` para de acompanhar, a importação continua.) As opções do comando estão em
[Migração de outro site](migracao.md#opções-do-comando). Sem SSH, use o Cron: veja o passo 6 do mesmo guia.

### 4.3 Plano B: importar no seu computador

Use se o PHP 8.3 afetar o site antigo ou se o servidor não aguentar a importação:

1. [Instale o portal no computador](instalacao/computador.md) (sem dados de demonstração).
2. Em **Importar matérias**, use o `.sql` e o `.zip` do site antigo que estão no seu computador (os dois
   caminhos são lidos direto do disco).
3. Em **Administração › Backups**, crie um backup **Completo** e baixe.
4. Na hospedagem, com o portal instalado (fase 3), envie o backup em **Backups › Enviar um backup** (ou pelo
   Gerenciador de arquivos para `storage/app/private/backups`) e clique em **Restaurar**, marcando **Usar a
   chave do sistema (APP_KEY) que veio no backup**. Detalhes em [Backup e restauração](backup.md).

---

## Fase 5: conferir (lista de verificação)

Só siga para a fase 6 com **todos** os itens marcados.

- [ ] O número de matérias no painel bate com o número que a tela de importação mostrou.
- [ ] Abri 10 matérias de épocas diferentes: texto completo, fotos nos lugares certos, legendas.
- [ ] Matérias com **vídeo do YouTube** e com **post do Instagram** aparecem.
- [ ] As **tarjas de crédito** aparecem sobre as fotos (e abrem para editar no painel).
- [ ] **Capas** e página inicial corretas; menu e editorias montados (**Organização do site › Menus e abas**).
- [ ] **Publicidade › Anúncios:** banners com imagem e link, nas posições certas. Os desligados (F, K, L, HS_TOP,
  HS_BOTTOM) eram grupos que o site antigo não mostrava.
- [ ] **Logo, ícone e cabeçalho** (Configurações › Logo e ícone): logo do portal, nome do site ao lado ou embaixo.
- [ ] **Usuários e acessos:** a equipe do site antigo está lá; entrei com uma conta de repórter e ela só
  vê o que deve.
- [ ] **Links antigos** funcionam: `https://novo.meusite.com.br/slug-da-materia` e links `.php` redirecionam.
- [ ] Abri no **celular**.
- [ ] **Monitoramento** do painel sem alertas; nenhum erro novo em `storage/logs/` (Gerenciador de arquivos).
- [ ] **Backup Completo** do portal novo feito (Administração › Backups) e baixado.

---

## Fase 6: a troca (janela de 15 a 30 minutos)

Escolha um horário de pouco acesso e avise a redação.

### 6.1 Recarga final das matérias

Matérias publicadas no site antigo **depois** do `.sql` que você importou não estão no portal novo. Por isso:

1. Peça à redação para **parar de publicar** no site antigo.
2. Exporte o banco antigo de novo (camada B), com um nome novo (`banco-antigo-final.sql`).
3. Importe-o de novo (fase 4). O que já existe é pulado, só as matérias novas entram. Para atualizar as
   alteradas, use `--atualizar` (terminal) ou marque *Atualizar matérias já importadas* (painel).

### 6.2 Último backup

hPanel › **Arquivos › Backups › Criar backup** (se já fez um nas últimas 24 horas, o botão fica bloqueado:
tudo bem, o da fase 1 vale, desde que o site antigo não tenha mudado).

### 6.3 Tirar o site antigo do caminho

No **Gerenciador de arquivos** (com **arquivos ocultos visíveis**: o `.htaccess` do site antigo tem que sair
junto), dentro de `domains/meusite.com.br/`:

1. Crie a pasta `site-antigo`.
2. Entre em `public_html`, selecione **tudo, exceto a pasta `novo`**, e use **Mover** para `site-antigo`.
   Mover só troca de pasta, não copia os arquivos: costuma ser rápido, mesmo com vários GB.
3. Entre em `public_html/novo`, selecione **tudo** (inclusive `.htaccess` e `.env`) e **Mova** para
   `public_html`.
4. Confira: dentro de `public_html` estão `artisan`, `.env`, `.htaccess`, `app`, `public`, `vendor`.

### 6.4 Ajustar o endereço

1. Edite o arquivo `.env` (botão direito › **Editar**) e troque `APP_URL=https://novo.meusite.com.br` por
   `APP_URL=https://meusite.com.br`. Salve.
2. Abra `https://meusite.com.br/painel` e entre.
3. **Configurações › Domínio e e-mail:** em *Endereço do site*, coloque `https://meusite.com.br` e salve.
   Se quiser, ligue agora **Levar todo acesso para o endereço principal** (com ou sem `www`) e **Forçar https**.
4. **Sistema › Limpar caches**.
5. hPanel › **Painel de controle › Cache › Limpar cache**.
6. Se o PHP 8.3 ainda não estava valendo para o domínio principal: **Avançado › Configuração do PHP** › 8.3.

### 6.5 Cron

hPanel › **Avançado › Cron Jobs** › crie um cron **a cada minuto** (ele roda os agendamentos, backup automático
e newsletter):

O campo de comando do hPanel **não aceita `>>`, `&&` nem `2>&1`**. Use o caminho completo do PHP e só o comando
(a tela **Administração › Sistema** mostra a linha pronta):

```
/opt/alt/php83/usr/bin/php /home/USUARIO/domains/meusite.com.br/public_html/artisan schedule:run
```

### 6.6 Teste de cinco minutos

Em outro navegador ou aba anônima: página inicial, uma matéria com foto, o login do painel, um link antigo
(`https://meusite.com.br/slug-da-materia`), o cadeado do https, `https://meusite.com.br/sitemap.xml` e o celular.
Qualquer problema sério nos **primeiros 30 minutos**: vá direto para a [fase 8](#fase-8-voltar-ao-site-antigo).

---

## Fase 7: depois da troca

1. **Administração › Backups:** ligue o **backup automático diário** e baixe uma cópia fora do servidor toda
   semana.
2. **Google Search Console:** envie `https://meusite.com.br/sitemap.xml`. Como o domínio é o mesmo e os links antigos
   redirecionam, o Google reaproveita o que já conhece.
3. hPanel › **Domínios › Subdomínios:** apague `novo.meusite.com.br` (já não tem pasta).
4. **Guarde `site-antigo` e os `.sql` antigos por pelo menos 30 dias.** Só depois de ter certeza, apague
   para liberar espaço.
5. Configure o e-mail em **Configurações › Domínio e e-mail** e clique em **Enviar teste**.
6. **Administração › Atualizações:** o portal avisa quando sai versão nova. Se aparecer "Limite de consultas
   do GitHub atingido", é só esperar uma hora: sem token o GitHub permite 60 consultas por hora por internet.
   Para nunca ver isso, cadastre um token de acesso somente leitura na mesma tela.
7. Renove a hospedagem antes do vencimento.

---

## Fase 8: voltar ao site antigo

Se algo der errado, o site antigo está inteiro em `site-antigo` e o banco antigo nunca foi alterado.

1. **Antes de voltar**, se a redação já publicou matérias no portal novo: **Administração › Backups › Só as
   matérias › Criar backup › Baixar**. Assim elas não se perdem (podem ser juntadas depois).
2. **Gerenciador de arquivos**, em `domains/meusite.com.br/`: crie `portal-novo`. Selecione **tudo** de
   `public_html` (com ocultos) e **mova** para `portal-novo`.
3. Entre em `site-antigo`, selecione **tudo** e **mova** de volta para `public_html`.
4. hPanel › **Avançado › Configuração do PHP:** volte para a versão que você anotou na fase 0.
5. hPanel › **Cache › Limpar cache** e abra o site: ele está como antes.
6. O portal novo e o banco novo ficam guardados em `portal-novo`, com tudo o que foi feito. Para tentar de novo,
   faça o caminho inverso.

Se o site antigo também estiver com defeito: hPanel › **Arquivos › Backups › Restaurar e baixar** e restaure
o backup da fase 1 (arquivos e, separadamente, o banco). Como último recurso, o `.sql` e o `.zip` das camadas
B e C restauram tudo à mão: phpMyAdmin › **Importar** (banco) e descompactar o zip em `public_html`.

---

## Problemas comuns

| Sintoma | O que fazer |
|---|---|
| Página em branco ou erro 500 depois de extrair o portal | Permissões de `storage`, `bootstrap/cache` e `public/uploads` (755). Veja o motivo em `storage/logs/`. |
| "Falta instalar as bibliotecas" | Você enviou o código, não o pacote. Use o `portal-de-noticias.zip` (traz a pasta `vendor`). |
| A página abre sem estilo ou dá 404 em tudo | O `.htaccess` não foi extraído ou movido. Mostre os arquivos ocultos e confira. |
| "Access denied for user" no instalador | Use o nome **completo** do banco e do usuário (com o prefixo da Hostinger) e a senha criada no passo 2.3. |
| O instalador diz que o PHP é antigo | Passo 2.2: escolha PHP 8.3 para o domínio ou subdomínio certo e atualize a página. |
| A importação parou no meio | Abra a tela de importação e clique em **Continuar importação**, ou rode o comando de novo. Nada é duplicado. |
| "fotos não achadas" alto no fim | O caminho de **Arquivos do site antigo** está errado: dentro dele tem de existir `editor/midia`. |
| O site antigo quebrou depois de trocar o PHP | Volte o PHP para a versão anotada e use o Plano B (fase 4.3). |
| Depois da troca o site redireciona para `novo.meusite.com.br` | O endereço do site ainda é o provisório: refaça o passo 6.4 (a opção *Levar todo acesso para o endereço principal* só deve ficar ligada com o endereço certo). |
| Fotos não aparecem depois da troca | Confirme que `public/uploads` veio junto no passo 6.3 e limpe os caches (6.4). |
| Atualizações mostra "Limite de consultas do GitHub" | Espere uma hora ou cadastre um token somente leitura em **Administração › Atualizações**. |

## Lista de bolso (imprima)

1. Hospedagem em dia · PHP antigo anotado · espaço em disco.
2. Backup Hostinger + `.sql` exportado + `.zip` do site, em dois lugares.
3. Subdomínio `novo` · PHP 8.3 · banco novo · portal enviado.
4. Instalar no `novo` · importar · conferir tudo.
5. Troca: parar publicações · recarga final · backup · mover pastas · `APP_URL` · endereço no painel · limpar
   caches · cron · teste.
6. Depois: backup automático · Search Console · apagar `novo` · guardar `site-antigo` por 30 dias.
