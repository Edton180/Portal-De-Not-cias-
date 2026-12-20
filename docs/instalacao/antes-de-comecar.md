# Antes de começar

[← Voltar para o início](README.md)

## 1. O que você precisa

| Item | Para quê |
|---|---|
| **Domínio** | O endereço do portal, por exemplo `meuportal.com.br` (registro.br para domínios `.br`). No computador não precisa. |
| **Hospedagem ou VPS** | Com PHP 8.3 ou mais novo (8.4 e 8.5 também funcionam) e MySQL 8 ou MariaDB 10.6+. |
| **Certificado https** | Grátis (Let's Encrypt/AutoSSL). O Google prefere sites com https e o Chrome marca os sem ele como "não seguro". |
| **E-mail** | Uma conta para o portal enviar o aviso de login, a recuperação de senha e a newsletter. Serve Gmail, Google Workspace, Outlook ou o e-mail da hospedagem. |
| **Cron** | Uma tarefa agendada por minuto (todo cPanel e VPS têm). Faz a fila da newsletter e tira notícias da faixa "Urgente" na hora certa. |

Requisitos técnicos do PHP: extensões `pdo_mysql` (ou `pdo_sqlite`), `mbstring`, `openssl`, `tokenizer`,
`xml`, `ctype`, `json`, `fileinfo`, `gd` (com WebP), `curl`, `dom` e `zip`. O instalador confere tudo isso e
mostra o que falta.

## 2. Baixar o sistema

O repositório é **privado**: só quem tem autorização do titular baixa o sistema.

**Pacote pronto (recomendado para cPanel):** no GitHub, abra **Actions › Testes e pacote para instalação**,
clique na execução mais recente com o sinal verde e baixe **portal-de-noticias** em *Artifacts*. Dentro vem
o `portal-de-noticias.zip`, já com a pasta `vendor/` (as bibliotecas). Versões numeradas também ficam em
**Releases**.

**Pelo Git (VPS e computador):**

```bash
git clone https://github.com/Edton180/Portal-De-Not-cias-.git portal
cd portal
```

Repositório privado pede usuário e um *token* do GitHub (Settings › Developer settings › Personal access
tokens) no lugar da senha.

## 3. Depois de instalar

1. Entre em `https://seu-dominio/entrar` com o e-mail e a senha do super admin criados no instalador.
2. Siga a [lista rápida](README.md#depois-de-instalar-lista-rápida): identidade, domínio e e-mail, tema,
   editorias, menu, página inicial, usuários, Google e anúncios.
3. Leia o [manual do painel](../manual/README.md).
