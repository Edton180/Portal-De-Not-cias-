# Instalar na VPS (Ubuntu)

Servidor próprio com Ubuntu 22.04 ou 24.04 (Contabo, DigitalOcean, Vultr, Hetzner, AWS Lightsail...). O
auto instalador faz tudo em cerca de 10 minutos.

[← Voltar para o início](README.md) · Leia antes: [Antes de começar](antes-de-comecar.md)

Recomendado: 2 GB de memória ou mais (4 GB para portais com muito acesso).

## Passo 1: apontar o domínio

No painel onde o domínio foi registrado (registro.br, Cloudflare, Hostinger...), crie:

| Tipo | Nome | Valor |
|---|---|---|
| A | `@` | IP da VPS |
| A | `www` | IP da VPS |

A mudança pode levar de minutos a algumas horas. O instalador avisa se o domínio ainda não aponta para a VPS
(o https só é emitido depois disso).

> Usa Cloudflare? Deixe a nuvem **cinza** (só DNS) até o https ser emitido; depois pode ligar a laranja com
> SSL "Full (strict)".

## Passo 2: entrar na VPS

No Windows use o **Terminal** (ou PowerShell); no Linux e no macOS, o Terminal:

```bash
ssh root@IP_DA_VPS
```

## Passo 3: baixar o instalador

```bash
curl -fsSLO -H "Authorization: token SEU_TOKEN_DO_GITHUB" https://raw.githubusercontent.com/Edton180/Portal-De-Not-cias-/main/instalar.sh
```

O repositório é privado: o *token* é o mesmo do [Antes de começar](antes-de-comecar.md#2-baixar-o-sistema).
Tem o ZIP? Envie para `/root`, rode `unzip portal-de-noticias.zip -d /root/portal` e use
`sudo bash /root/portal/instalar.sh` no passo 4 (ele usa os arquivos do ZIP e não baixa nada).

## Passo 4: rodar o instalador

```bash
sudo bash instalar.sh
```

Ele pergunta:

| Pergunta | Exemplo |
|---|---|
| Domínio do portal | `meuportal.com.br` |
| Nome do portal | `Meu Portal` |
| Seu nome (super admin) | `Edton Braz` |
| Seu e-mail de acesso | `voce@gmail.com` |
| Senha | Enter gera uma forte |
| E-mail para o certificado https | Enter usa o mesmo |
| Dados de demonstração | `n` |

E faz, sozinho:

1. Instala Nginx, PHP 8.3 (FPM), MariaDB, Composer, Certbot e as extensões.
2. Baixa o sistema e as bibliotecas e copia para `/var/www/portal`.
3. Cria o banco `portal` com usuário e senha aleatória (testa a conexão).
4. Configura o Nginx (imagens com cache de 30 dias, scripts bloqueados em `/uploads`, gzip).
5. Emite o https (Let's Encrypt) e liga a **renovação automática**: o certbot confere duas vezes por dia
   e renova quando faltam 30 dias para vencer, recarregando o Nginx sozinho (sem derrubar o site). O teste
   de renovação (`certbot renew --dry-run`) roda na instalação. O vencimento aparece no painel
   (**Monitoramento**), com aviso por e-mail se faltar menos de 14 dias.
6. Cria as tabelas, as editorias, as páginas institucionais, a página inicial e o super admin.
7. Liga o cron.

No fim ele mostra o endereço, o login e a senha, e guarda tudo em `/root/portal-credenciais.txt`.

Sem perguntas (para automatizar):

```bash
sudo DOMINIO=meuportal.com.br PORTAL="Meu Portal" ADMIN_NOME="Edton Braz" \
  ADMIN_EMAIL=voce@gmail.com EMAIL_SSL=voce@gmail.com DEMO=n bash instalar.sh
```

Outra pasta: acrescente `DESTINO=/srv/portal`.

## Passo 5: terminar no painel

1. Abra `https://meuportal.com.br/entrar` e entre como super admin.
2. **Configurações › Domínio e e-mail**: confira o endereço, ligue **Forçar https** e configure o e-mail
   (Gmail/Workspace com senha de app). Clique em **Enviar teste**.
3. Siga a [lista rápida](README.md#depois-de-instalar-lista-rápida).

## Atualizar

```bash
cd /root && sudo bash instalar.sh --atualizar
```

Coloca o site em manutenção, faz backup do banco em `storage/app/private/backups`, copia os arquivos novos
(mantendo `.env`, `storage/` e `public/uploads`), roda as migrações, limpa os caches e volta ao ar.

Só quer conferir se há versão nova, sem alterar nada?

```bash
sudo -u www-data php /var/www/portal/artisan portal:atualizar --verificar
```

## Comandos úteis

| Para | Comando |
|---|---|
| Ver erros | `tail -n 100 /var/www/portal/storage/logs/laravel-$(date +%F).log` |
| Limpar caches | `cd /var/www/portal && sudo -u www-data php artisan optimize:clear` |
| Importar o site antigo (arquivo grande) | `cd /var/www/portal && sudo -u www-data php artisan portal:import /root/export.xml --baixar-imagens` |
| Rodar a fila agora | `cd /var/www/portal && sudo -u www-data php artisan queue:work --stop-when-empty` |
| Backup do banco | `mysqldump -u root portal | gzip > /root/portal-$(date +%F).sql.gz` |
| Backup das imagens | `tar czf /root/uploads-$(date +%F).tgz -C /var/www/portal/public uploads` |

## Desempenho para portais grandes

- **Cache de rotas e configuração:** **Sistema › Otimizar** (ou `php artisan optimize`).
- **Redis** (opcional): `apt install redis-server php8.3-redis` e, no `.env`, `CACHE_STORE=redis` e
  `SESSION_DRIVER=redis`.
- **Cloudflare** na frente do site segura picos de acesso e protege contra ataques.
- **OPcache** já vem ligado no PHP-FPM do Ubuntu.

## Problemas comuns

| Sintoma | Solução |
|---|---|
| "Já existe uma instalação" | O portal já está em `/var/www/portal`. Para atualizar, use `--atualizar`. |
| O https não foi emitido | O domínio ainda não aponta para a VPS. Depois que apontar: `sudo bash instalar.sh --ssl` (emite o certificado, troca o endereço para https e liga a renovação automática). |
| Certificado venceu ou vai vencer | Painel › **Monitoramento** › **Renovar agora** (renova em até 5 minutos) ou `sudo certbot renew`. Registro das renovações: `storage/logs/ssl.log`. |
| Parou com erro numa etapa | Leia a mensagem, corrija a causa e rode `sudo bash instalar.sh` de novo. |
| 502 Bad Gateway | `sudo systemctl restart php8.3-fpm nginx`. |
| E-mails não chegam | Muitas VPS bloqueiam a porta 25: use SMTP na porta 587 (Gmail, Workspace, SendGrid, Brevo). |
