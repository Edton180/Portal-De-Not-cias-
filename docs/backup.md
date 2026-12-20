# Backup e restauração

> Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição — todos os direitos reservados.

Menu do painel: **Administração › Backups** (Dono/Administrador e Super admin).

![Backups](screenshots/painel/37-backups.png)

## Tipos de backup

| Tipo | O que leva | Quando usar |
|---|---|---|
| **Completo** | Banco de dados inteiro (matérias, usuários, anúncios, configurações, menus, página inicial...) + todas as imagens enviadas + a chave do sistema (APP_KEY) | Antes de mudanças grandes e para **mudar de servidor** |
| **Só o banco** | O banco de dados inteiro, sem as imagens | Backup diário rápido |
| **Só as matérias** | Notícias, editorias, tags, cobertura ao vivo e as imagens usadas nelas, em formato portátil | Guardar o acervo ou **levar as matérias para outro portal** |
| **Só as imagens** | A pasta `public/uploads` | Complemento do backup do banco |

Tudo vai para um único arquivo `.zip` em `storage/app/private/backups`, pasta que **não** fica acessível
pelo site. O sistema não depende do `mysqldump` nem de acesso SSH: funciona igual em **VPS**, **hospedagem
cPanel** e no **computador (localhost)**, com MySQL/MariaDB, PostgreSQL ou SQLite.

## Fazer um backup

1. Escolha o tipo em **Fazer backup agora** e, se quiser, escreva uma anotação ("antes de trocar o tema").
2. Clique em **Criar backup**.
3. Clique em **Baixar** e guarde o arquivo **fora do servidor** (computador, Google Drive, HD externo).
   Um backup que só existe no próprio servidor não protege contra a perda do servidor.

## Backup automático

No quadro **Backup automático**: frequência (todo dia ou uma vez por semana, aos domingos), tipo, horário
e quantos backups automáticos guardar. Os mais antigos são apagados sozinhos; os backups manuais nunca são
apagados automaticamente. Marque **Avisar por e-mail** para receber um aviso se o backup falhar.

Precisa do cron do servidor (a mesma linha que já faz a newsletter funcionar — veja o
[README](../README.md#tarefas-agendadas-e-fila)). Sem cron, a tela mostra um aviso.

## Restaurar

1. Na lista, clique em **Restaurar** no backup desejado (ou envie um arquivo em **Enviar um backup**).
2. Confirme com a sua senha.

O que acontece em cada tipo:

- **Completo / Só o banco**: o banco atual é **substituído** pelo do backup. Antes de começar, o sistema
  faz sozinho uma cópia do banco atual ("Cópia automática antes de restaurar"), para você poder desfazer.
  Se o backup veio de uma versão mais antiga do portal, os campos novos ficam com o valor padrão.
- **Só as matérias**: as matérias do backup são **juntadas** às atuais. As que têm o mesmo endereço são
  atualizadas, as outras são criadas; editorias e tags que faltam são criadas; nada é apagado.
- **Imagens**: os arquivos voltam para `public/uploads`. Por segurança, só entram imagens, PDF, vídeo e
  áudio — nunca arquivos `.php` ou caminhos fora da pasta.

Se a sua conta não existir no backup restaurado, o sistema sai e pede para entrar com uma conta do backup.

## Mudar de servidor

1. No servidor antigo: backup **Completo** › **Baixar**.
2. No servidor novo: instale o portal normalmente (instalador ou script).
3. Em **Backups › Enviar um backup**, envie o arquivo e clique em **Restaurar**, marcando **Usar a chave do
   sistema (APP_KEY) que veio no backup** — assim a senha do e-mail salva nas configurações continua
   funcionando.
4. Confira o domínio em **Configurações › Domínio** e mande o mapa do site ao Google Search Console.

Arquivo maior que o limite de envio da hospedagem? Envie por FTP ou pelo Gerenciador de arquivos do cPanel
para `storage/app/private/backups`: ele aparece na lista.

## Linha de comando (VPS / SSH)

```bash
php artisan portal:backup completo           # completo, banco, materias ou imagens
php artisan portal:backup banco --nota="antes da atualização"
php artisan portal:restaurar backup-completo-2026-11-29_141024-ab12c.zip
php artisan portal:restaurar /caminho/backup.zip --usar-chave --sim
php artisan portal:backup-agendado --agora   # roda o backup automático agora
```

## Segurança

- Só Dono/Administrador e Super admin veem a tela; restaurar pede a senha e fica registrado em **Atividades**.
- O backup completo contém dados pessoais (usuários, assinantes, mensagens) e a chave do sistema:
  guarde-o como documento confidencial (LGPD).
- A pasta dos backups tem `.htaccess` bloqueando acesso e fica fora de `public/`.
