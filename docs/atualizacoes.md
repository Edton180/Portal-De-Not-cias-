# Atualizações do sistema

> Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição — todos os direitos reservados.

Menu do painel: **Administração › Atualizações** (só Super admin). Quando sai uma versão nova, o menu
mostra um aviso e o super admin recebe um e-mail.

![Atualizações](screenshots/painel/50-atualizacoes.png)

## Como a atualização funciona

1. **Conferir** — o painel consulta o GitHub e mostra a versão nova e as novidades. A versão pode vir de
   dois lugares (veja [Origem das versões](#origem-das-versões)): a **release** publicada ou o **código da
   branch principal**.
2. **Baixar e conferir o que muda** — o pacote é baixado, conferido (impressão digital SHA-256) e aberto
   numa pasta temporária. O sistema compara arquivo por arquivo e mostra **quantos arquivos mudam, quantos
   são novos, quantos saem e quantas mudanças o banco vai receber**. Nada é alterado neste passo.
3. **Instalar** (com a sua senha):
   - backup do banco de dados e cópia dos arquivos que vão ser trocados;
   - site em manutenção por alguns segundos (os leitores veem "Voltamos em instantes");
   - grava **só os arquivos que mudaram** (cada um é gravado ao lado e trocado de uma vez);
   - roda só as migrações novas do banco (elas só acrescentam, nada é apagado);
   - limpa os caches e volta o site ao ar.
4. **Se algo falhar** em qualquer passo, o sistema devolve os arquivos e o banco como estavam e volta o
   site ao ar sozinho. A tentativa fica no histórico com o motivo.
5. **Desfazer** — as 3 últimas atualizações podem ser desfeitas pelo painel: os arquivos, a estrutura do
   banco e os dados voltam a como estavam antes dela.

![Atualização concluída](screenshots/painel/51-atualizacao-concluida.png)

### O que nunca é tocado

- O arquivo `.env` (domínio, banco, chave do sistema, e-mail);
- `public/uploads` (fotos, vídeos e **músicas da rádio própria**), `public/storage`, `bootstrap/cache`, `storage` (backups, registros, sessões) e o banco SQLite;
- arquivos de configuração do servidor alterados pela hospedagem (`.htaccess`, `.user.ini`, `php.ini`,
  `robots.txt`): se foram mudados no seu servidor, ficam como estão e o painel avisa;
- **suas configurações, notícias, favicon e logo**: ficam no banco de dados, que a atualização só estende (novas tabelas e colunas), nunca apaga. Um teste automático garante isso a cada versão;
- o **favicon**, os logos e a imagem padrão: nunca são trocados por uma atualização, e a biblioteca de imagens não deixa excluir os que estão em uso;
- arquivos que você criou (temas próprios, por exemplo): só saem arquivos que vieram na versão anterior e
  não foram mexidos.

## Configuração

Em **De onde vêm as atualizações**:

- **Repositório**: vazio = o oficial (`Edton180/Portal-De-Not-cias-`). Aceita `dono/repositório` ou o
  endereço completo do GitHub.
- **Origem das versões** e **Branch**: veja abaixo.
- **Token de acesso**: só para repositório **privado** (veja abaixo). Fica guardado criptografado. Também
  pode ir no `.env` (`UPDATE_TOKEN=`).
- **Conferir a cada 6 horas**: o agendador do sistema (`schedule:run`, configurado na instalação) confere o GitHub
  quatro vezes ao dia e manda e-mail aos endereços de aviso quando sai versão nova.

### Repositório público ou privado

| Repositório | O que fazer |
|---|---|
| **Público** | Nada: deixe o token vazio. O painel confere e baixa sem login. |
| **Privado** | Cadastre um token somente leitura. No GitHub: foto do perfil › **Settings** › **Developer settings** › **Personal access tokens** › **Fine-grained tokens** › **Generate new token**; em *Repository access* escolha **Only select repositories** e o repositório do portal; em *Permissions › Repository permissions › Contents* escolha **Read-only**. Copie o token (`github_pat_...`) e cole no painel. |

O painel mostra se o repositório é público ou privado. Mudou de privado para público? Pode tirar o token.
Se o token vencer ou for apagado, o painel avisa ("token inválido, vencido ou sem permissão").

### Origem das versões

| Origem | Como funciona |
|---|---|
| **Automática** (padrão) | Usa a última **release** publicada. Se a branch principal tiver versão **mais nova** que a release (ou se não houver release), usa o **código da branch principal**. |
| **Só releases** | Só versões publicadas como release, com o pacote `portal-de-noticias.zip` (já traz as bibliotecas). |
| **Código da branch** | Cada envio ao GitHub em que o número da versão subiu vira atualização. |

Nos dois casos a versão é o `'version'` do `config/portal.php`: **só aparece atualização quando o número
sobe** (1.3.0 → 1.3.1). As novidades mostradas vêm da release ou, no código da branch, da seção
`## X.Y.Z` do `CHANGELOG.md`.

Pelo código da branch, o pacote do GitHub não traz a pasta `vendor` (bibliotecas): as do servidor são
mantidas, e arquivos de desenvolvimento (`tests`, capturas de tela, material de venda) não vão para o
servidor. Se a versão nova trocar bibliotecas (`composer.lock` diferente), o painel avisa e pede o pacote
pronto da release — nada é alterado.

Sem acesso ao GitHub (servidor sem internet ou bloqueado)? Use **Atualizar com um pacote**: envie o
`portal-de-noticias.zip` da versão nova; ele passa pela mesma conferência.

## Atualizar pelo terminal (todos os tipos de instalação)

Pelo terminal, a atualização faz a mesma coisa que o painel: confere a versão, baixa só o que mudou, guarda
backup do banco e dos arquivos antes de trocar e roda as migrações. Use a opção que bate com a sua instalação.

| Instalação | Onde rodar | Comando para conferir | Comando para atualizar |
|---|---|---|---|
| **VPS (Ubuntu)** | Terminal da VPS, como root | `sudo -u www-data php /var/www/portal/artisan portal:atualizar --verificar` | `cd /root && sudo bash instalar.sh --atualizar` |
| **Hospedagem cPanel** | Terminal do cPanel, na pasta do site | `cd ~/public_html && php artisan portal:atualizar --verificar` | `cd ~/public_html && php artisan portal:atualizar --sim` |
| **Computador (Linux ou macOS)** | Terminal, na pasta do portal | `php artisan portal:atualizar --verificar` | `php artisan portal:atualizar` |
| **Computador (Windows, Laragon)** | Terminal do Laragon, na pasta do portal | `php artisan portal:atualizar --verificar` | `php artisan portal:atualizar` |
| **Android (Termux)** | Termux, na pasta do portal (ex.: `~/portal`), **sem `sudo`** | `php artisan portal:atualizar --verificar` | `php artisan portal:atualizar` |

**O que cada opção faz**

- `--verificar`: só confere se há versão nova (mostra a versão instalada, a publicada e as novidades). Não altera nada.
- Sem opções: mostra o que vai mudar e pede confirmação.
- `--sim`: atualiza sem perguntas (use no cron, no cPanel ou em scripts).
- `--arquivo=caminho/portal-de-noticias.zip`: usa um pacote baixado à mão, para quando o servidor não
  acessa o GitHub. Ex.: `php artisan portal:atualizar --arquivo=/home/CONTA/portal-de-noticias.zip --sim`.

**Antes de tudo:** os comandos têm que rodar **dentro da pasta do portal**, a que tem o arquivo `artisan`.
Se aparecer `Could not open input file: artisan`, você está em outra pasta: rode `cd` até a pasta do portal
(no Termux, geralmente `cd ~/portal`) e tente de novo.

**Termux (Android):** não existe `sudo` nem cron no Termux. Rode os comandos sem `sudo`. A conferência
automática a cada 6 horas não roda sozinha ali; use `--verificar` quando quiser, ou abra **Atualizações** no
painel (ele confere ao abrir e no botão **Verificar agora**).

**VPS:** o `instalar.sh --atualizar` baixa o código novo (ou usa o atualizador do sistema), acerta as
permissões e liga a renovação do certificado se ela faltar. Se o repositório for privado e o instalador
pedir o token, cole o token de acesso (`github_pat_...`). Não rode `php artisan portal:atualizar` como root
direto, porque os arquivos de cache ficariam com dono errado (o `instalar.sh` ajusta isso no fim). A conferência
acima roda como `www-data`, sem alterar nada.

**cPanel:** se o `php` do Terminal for antigo, use o caminho completo, por exemplo
`/opt/cpanel/ea-php83/root/usr/bin/php artisan portal:atualizar --sim`. Se a hospedagem bloquear o acesso
ao GitHub, envie o ZIP da versão nova pelo Gerenciador de Arquivos e rode com `--arquivo=`.

**Repositório privado:** o comando usa o token cadastrado no painel (em **Atualizações**, bloco **Origem das versões**) ou o
`UPDATE_TOKEN=` do `.env`.

**Desfazer:** a volta para a versão anterior é feita pelo painel (aba **Histórico** em **Atualizações**, botão
**Desfazer**). O terminal não tem comando de desfazer.

## Requisitos por tipo de instalação

| Instalação | Pelo painel | Observação |
|---|---|---|
| **Hospedagem cPanel** | Sim | O PHP roda com o usuário da conta e pode gravar os arquivos. |
| **VPS (instalar.sh)** | Pela linha de comando | Os arquivos do sistema pertencem ao root (mais seguro); use `sudo bash instalar.sh --atualizar` ou `sudo php artisan portal:atualizar`. O painel mostra o aviso. |
| **Computador (localhost)** | Sim | — |

Precisa de: extensão `zip` do PHP, uns 300 MB livres e permissão de escrita nas pastas do sistema.

## Para o desenvolvedor: publicar uma versão nova

1. Ajuste `'version'` em `config/portal.php` (ex.: `1.3.1`) e escreva as novidades em `CHANGELOG.md`
   (seção `## 1.3.1`).
2. Faça o commit e envie para a branch principal (`git push`). **Pronto**: com a origem "Automática" ou
   "Código da branch", os portais veem a versão nova na próxima conferência (ou em **Verificar agora**).
   Lembre: se o número em `config/portal.php` não subir, o portal não tem como saber que houve mudança.
3. Opcional (recomendado quando as bibliotecas mudam): publique uma release com o pacote pronto —
   `bash docs/ferramentas/publicar-versao.sh 1.3.1` gera o pacote com as bibliotecas e o manifesto, cria a
   tag e a release com as novidades. (O GitHub Actions também gera a release ao receber a tag `v1.3.1`,
   quando está ativo na conta.)

Os portais conferem a cada 6 horas (ou na hora, em **Verificar agora**).

## Depois de atualizar: o navegador ainda mostra o visual ou o ícone antigo?

1. Aperte **Ctrl+F5** (ou, no celular, feche a aba e abra de novo). O sistema já muda o endereço do ícone e do CSS a cada versão, mas cada navegador guarda arquivos por conta própria.
2. Confira que o **Endereço do site** (Configurações › Domínio e e-mail) é o do próprio portal. Desde a 1.9.2 o visual, os scripts e o ícone vêm sempre do endereço aberto no navegador; mesmo assim, o campo errado afeta links de e-mail e do mapa do site.
3. Se testa no computador (127.0.0.1) com o banco copiado do portal no ar, nada vem mais do portal no ar.

## Não apareceu atualização?

Confira nesta ordem (em **Atualizações**, o botão **Verificar agora** mostra a mensagem exata do GitHub):

1. **A versão subiu?** O número em `config/portal.php` da branch principal precisa ser maior que o instalado.
2. **Repositório certo?** Em **Repositório**, vazio ou `Edton180/Portal-De-Not-cias-`.
3. **Privado?** O painel mostra "privado" quando o token é aceito. Se ele vencer ou for apagado, aparece a mensagem de token inválido.
4. **Limite do GitHub?** Sem token, o GitHub limita as consultas da API por IP. Mesmo com a cota esgotada, o painel lê a versão e baixa o código por endereços que não contam nela (`raw.githubusercontent.com` e `codeload.github.com`); a consulta de *releases* é a única que precisa da API. Se a mensagem falar em limite (origem *Só releases*), espere uma hora ou cadastre um token somente leitura.
5. **Agendador ativo?** Sem o `schedule:run` no cron (VPS, cPanel ou computador), a conferência automática não roda. No Termux não há cron; o painel confere ao abrir e no botão **Verificar agora**.

