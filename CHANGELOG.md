# Novidades

> Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição — todos os direitos reservados.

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
