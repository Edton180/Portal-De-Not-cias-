# Novidades

> Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição — todos os direitos reservados.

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
