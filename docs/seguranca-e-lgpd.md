# Segurança e LGPD

Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

[← README](../README.md) · [Manual](manual/README.md)

## Segurança

**Acesso**
- Senhas com bcrypt; mínimo de 8 caracteres; recuperação por link válido por 60 minutos.
- Limite de tentativas de login por e-mail e IP (padrão 5, `LOGIN_ATTEMPTS` no `.env`), com bloqueio de 5
  minutos.
- **Verificação em duas etapas (2FA)** opcional em Meu perfil: aplicativo autenticador (TOTP), 8 códigos de
  recuperação de uso único, limite de tentativas e segredo criptografado. Recomendada para todos os administradores.
- **Aviso por e-mail a cada login** (data, IP e navegador), com link para trocar a senha.
- Contas desativadas saem do painel na hora. Registro de atividades (quem publicou, editou, apagou ou mudou
  configurações).
- Níveis de acesso conferidos no servidor em todas as ações. O super admin não pode ser excluído nem
  rebaixado; só ele cria administradores, mexe em domínio/e-mail e cola códigos no site.

**Conteúdo**
- O texto das matérias e das páginas é limpo no servidor: ficam só as marcações de texto permitidas; scripts,
  estilos, `iframe`, eventos (`onclick`...) e links `javascript:` são removidos. Vídeos e posts de redes
  sociais entram por link e o sistema monta o código oficial (YouTube sem cookies).
- Comentários e formulários são texto puro (HTML escapado), com armadilhas contra robôs (campo escondido e
  tempo mínimo) e limite de envios por minuto.
- Imagens são abertas e regravadas pelo GD (descartando qualquer conteúdo escondido); a pasta `uploads`
  bloqueia a execução de scripts (`.htaccess` no Apache e regra no Nginx).
- Arquivos enviados por leitores ficam fora da pasta pública e só são baixados pelo painel.

**Servidor**
- Proteção CSRF em todos os formulários.
- Painel e login com Content-Security-Policy rígida (só scripts do próprio domínio), `X-Frame-Options`,
  `nosniff`, `Referrer-Policy` e `Permissions-Policy`.
- O site público libera scripts externos porque redes de anúncio, YouTube e redes sociais precisam deles, mas
  impede que o portal seja aberto dentro de outro site e força https nos recursos.
- `.env`, `storage` e `vendor` bloqueados pelo `.htaccess` da raiz; senha do e-mail criptografada no banco.
- `Strict-Transport-Security` (HSTS) quando o acesso é por https, `object-src 'none'`, `Cross-Origin-Opener-Policy`
  e páginas do painel e do login sem cache no navegador (`no-store`).
- A pasta `public/` bloqueia arquivos ocultos (`.env`, `.git`...) e sobras como `.sql`, `.bak`, `.log` e `.ini`.
- **Atrás de proxy** (Cloudflare, Nginx, LiteSpeed): o portal confia no aviso de https do proxy, mas **não** no
  IP informado por ele, para ninguém burlar o limite de tentativas de login falsificando o cabeçalho. Se você tem
  um proxy próprio e quer o IP real do visitante, defina `TRUSTED_PROXIES=*` (ou a lista de IPs) no `.env`.
- Envio de arquivos grandes pelo painel só para o super administrador, só `.sql`, `.zip` e `.gz`, com nome
  limpo, gravados fora da pasta pública.

**Recomendações**
- Use https e ligue **Forçar https** (Configurações › Domínio e e-mail).
- Senhas fortes e únicas para cada pessoa da redação; desative quem saiu.
- Backup diário do banco e da pasta `public/uploads` (veja os guias de instalação).
- Mantenha o PHP e o sistema atualizados (`sudo bash instalar.sh --atualizar` na VPS).

## LGPD

**Barra de cookies** (Configurações › Privacidade):
- Texto, botões ("Aceitar todos" / "Só os necessários"), posição (rodapé, canto ou centro) e prazo para
  perguntar de novo, tudo editável.
- Google Analytics, Tag Manager, Google Ads e Meta Pixel só rodam depois do "Aceitar".
- Com **Só carregar redes de anúncio depois do consentimento** (Configurações › Anúncios), AdSense, Ad
  Manager e outras redes também esperam o aceite.
- O leitor muda a escolha a qualquer momento pelo link **Preferências de cookies** no rodapé.

**Dados coletados e onde ficam**

| Formulário | Dados | Onde ver |
|---|---|---|
| Comentários | nome, e-mail (não publicado), comentário, IP cifrado (hash) | Painel › Comentários |
| Newsletter | e-mail, data de confirmação e de cancelamento | Painel › Newsletter (exporta CSV) |
| Envie sua notícia | nome, contatos, relato, anexo, autorização de crédito | Painel › Envie sua notícia |
| Fale conosco | nome, e-mail, telefone, assunto, campos extras, mensagem | Painel › Fale conosco |

Todos os formulários pedem o aceite da política de privacidade. A newsletter tem dupla confirmação e
cancelamento em um clique. Para atender a um pedido de exclusão, apague o registro na tela correspondente.

**Encarregado de dados (DPO):** informe o e-mail em Configurações › Privacidade; ele aparece no rodapé.

**Política de privacidade:** o portal já vem com uma página modelo (Páginas › Política de privacidade).
Revise o texto com o seu jurídico e escolha a página em Configurações › Privacidade.
