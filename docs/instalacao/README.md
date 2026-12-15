# Guia de instalação

Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

Nunca instalou um site? Sem problema: os guias explicam cada clique, e os comandos são só copiar e colar.

| | Guia | Para quem |
|---|---|---|
| 1️⃣ | [Antes de começar](antes-de-comecar.md) | Todos: o que você precisa e como baixar o sistema |
| 🟣 | [Instalar na Hostinger (hPanel / GitHub)](hostinger.md) | Hostinger: pacote pronto, Git do hPanel (branch `hospedagem`) ou SSH, com volta se der errado |
| 🌐 | [Instalar no cPanel](cpanel.md) | Hospedagem compartilhada (Hostinger, HostGator, KingHost, Locaweb...) |
| 🖥️ | [Instalar na VPS](vps.md) | Servidor próprio com Ubuntu (Contabo, DigitalOcean, Vultr, Hetzner, AWS...) |
| 💻 | [Instalar no computador](computador.md) | Testar no Windows, Linux ou macOS (localhost) |
| 🔁 | [Trocar um site que já está no ar](../trocar-site-antigo-hostinger.md) | Substituir o site antigo por este portal, com backup e volta (Hostinger/hPanel) |

## Qual escolher?

- **Portal pequeno ou começando, com hospedagem cPanel?** Use o [cPanel](cpanel.md). Não exige nenhum
  comando e aguenta bem alguns milhares de leitores por dia.
- **Portal com muito acesso (picos de notícia urgente, muitos vídeos e anúncios)?** Use uma [VPS](vps.md).
  O auto instalador faz tudo com um comando: Nginx, PHP 8.3, MariaDB, https e cron.
- **Só quer conhecer o sistema?** Instale no [computador](computador.md) e marque "dados de demonstração".

## Auto instaladores

| Arquivo | O que faz |
|---|---|
| [`instalar.sh`](../../instalar.sh) | `sudo bash instalar.sh` instala tudo numa VPS Ubuntu 22.04 ou 24.04 (banco, domínio, https, super admin e cron); `sudo bash instalar.sh --atualizar` atualiza mantendo banco, `.env` e imagens; `bash instalar.sh --local` prepara o sistema no Linux ou macOS e abre o instalador no navegador; `bash instalar.sh --cpanel`, no Terminal do cPanel, cria o banco pela UAPI e acerta permissões, `.htaccess` e cron. Todos podem ser repetidos depois de uma falha. |
| [`instalar-windows.bat`](../../instalar-windows.bat) | Dois cliques no Windows: confere o PHP, instala as bibliotecas e abre o instalador no navegador. |
| [`docs/ferramentas/empacotar.sh`](../ferramentas/empacotar.sh) | Gera o `portal-de-noticias.zip` pronto para o cPanel (também gerado pelo GitHub, veja [Antes de começar](antes-de-comecar.md#2-baixar-o-sistema)). |

Em todos os casos, o **instalador do navegador** termina o trabalho: confere o servidor, pede o nome do
portal, o tema, o modelo de página inicial, os dados do banco e do super admin, e cria tudo.

![Instalador](../screenshots/install.png)

Depois de instalado, siga o [manual do painel](../manual/README.md), tela por tela.

## Depois de instalar (lista rápida)

1. **Configurações › Geral**: nome, slogan, e-mail e WhatsApp da redação, editor-chefe.
2. **Configurações › Logo e ícone**: logo do cabeçalho, logo do rodapé, favicon e imagem para redes sociais.
3. **Configurações › Domínio e e-mail** (super admin): endereço oficial do site, https e o e-mail (Gmail,
   Google Workspace ou SMTP da hospedagem). Clique em **Enviar teste**.
4. **Temas e cores**: escolha um dos 8 temas e ajuste as cores da marca.
5. **Editorias** e **Menus e abas**: monte as abas do site (com submenus, como Região › cidades).
6. **Página inicial**: aplique um modelo pronto e ajuste as seções.
7. **Usuários e acessos**: crie o dono do portal, editores e repórteres.
8. **Configurações › SEO e Google**: Search Console, Analytics e o mapa do Google Notícias. Veja
   [Google e SEO](../google-e-seo.md).
9. **Anúncios**: cadastre banners, carrosséis, AdSense e outras redes. Veja [Anúncios](../anuncios.md).
10. Migrando de outro site? **Importar matérias** traz o arquivo antigo com as datas originais. Veja
    [Migração](../migracao.md).

## Mudar de servidor sem perder nada

O portal guarda tudo em dois lugares: o **banco de dados** e a pasta **`public/uploads`** (imagens). Para
mudar de servidor:

1. Exporte o banco (phpMyAdmin › Exportar, ou `mysqldump -u USUARIO -p BANCO > portal.sql`).
2. Copie a pasta `public/uploads` inteira e o arquivo `.env`.
3. Envie o sistema para o servidor novo, importe o `portal.sql` num banco vazio, coloque a pasta
   `public/uploads` e o `.env` (ajuste os dados do banco), e crie o arquivo `storage/app/installed.json` com
   o conteúdo `{"installed_at":"manual"}`.
4. Rode `php artisan optimize:clear` e, se o domínio mudou, atualize em **Configurações › Domínio e e-mail**.

## Problemas comuns

| Sintoma | Solução |
|---|---|
| Página "Falta instalar as bibliotecas" | Envie o pacote `portal-de-noticias.zip` (já com `vendor/`) ou rode `composer install --no-dev`. |
| Erro 500 logo depois de enviar os arquivos | Dê permissão de escrita a `storage/`, `bootstrap/cache/` e `public/uploads/` (755 ou 775). |
| Visual antigo, ícone antigo ou site "colado" na borda da tela depois de atualizar | Atualize para a 1.9.2 ou mais nova (o visual e o ícone passam a vir sempre do endereço aberto, não do "Endereço do site"). Depois aperte Ctrl+F5 ou feche e abra a aba. Confira também se o "Endereço do site" (Configurações › Domínio e e-mail) é o domínio real do portal. |
| Erro 419 (página expirou) no instalador | Abra o site pelo mesmo endereço do campo "Endereço do site" (com ou sem `www`, `http` ou `https`). |
| Imagens não aparecem | Confira se a pasta `public/uploads` existe e tem permissão de escrita. |
| E-mails não chegam | Em **Configurações › Domínio e e-mail**, troque "Não enviar (log)" por SMTP e use **Enviar teste**. No Gmail, use uma senha de app. |
| Newsletter não sai | Falta o cron. Veja o passo do cron no guia do seu servidor. |
| Mudei algo no `.env` e não mudou | **Sistema › Limpar caches** ou `php artisan optimize:clear`. |

## Atualizar depois de instalado

Pelo painel: **Administração › Atualizações** — troca só os arquivos que mudaram, com backup e opção de
desfazer. Guia completo: [docs/atualizacoes.md](../atualizacoes.md).

Pelo terminal, em qualquer tipo de instalação: VPS com `sudo bash instalar.sh --atualizar`; cPanel e computador
com `php artisan portal:atualizar` dentro da pasta do portal. Os comandos de cada caso estão no guia.
