# Monitoramento do servidor

> Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição — todos os direitos reservados.

Menu do painel: **Administração › Monitoramento** (só Super admin). O número vermelho no menu mostra
quantos pontos de atenção existem.

![Monitoramento](screenshots/painel/38-monitoramento.png)

## O que aparece

- **Disco, memória (RAM) e processador**, com barra verde/laranja/vermelha. A tela se atualiza sozinha a
  cada 30 segundos.
- **Servidor**: tipo reconhecido automaticamente (VPS/dedicado, hospedagem cPanel, Windows, Docker ou
  computador local), tempo ligado, banco respondendo e última execução do cron.
- **Últimos 7 dias**: gráficos de disco, memória, carga do processador e tamanho do banco (uma leitura
  por hora, guardadas por 30 dias).
- **Verificação do servidor**: versão do PHP, extensões obrigatórias, permissão de gravação das pastas,
  cron, modo de depuração, https, backup recente, espaço em disco e OPcache — cada problema vem com a
  explicação de como resolver.
- **Espaço usado pelo portal**: banco de dados, imagens, backups, registros (logs) e cache.
- **Conteúdo**: matérias, imagens, usuários, anúncios e tarefas na fila.
- **PHP e sistema**: limites de memória, tempo e envio, versões do Laravel e do portal.
- **Certificado de segurança (https)**: domínio, emissor, data de vencimento, se o navegador confia nele
  e como a renovação automática funciona neste servidor (VPS: Let's Encrypt pelo certbot; cPanel: AutoSSL).
  Na VPS instalada pelo `instalar.sh`, o botão **Renovar agora** pede a renovação, feita em até 5 minutos
  (no máximo uma vez por dia, pelo limite da Let's Encrypt). **Conferir de novo** lê o certificado na hora.
- **Últimos erros registrados** do `storage/logs/laravel.log`, com botão para limpar.

Em hospedagem compartilhada a hospedagem às vezes esconde memória e processador: a tela mostra
"não informado pela hospedagem" e continua monitorando o resto.

## Alertas por e-mail

No quadro **Alertas por e-mail**: ligue o envio, escolha o limite do disco (70% a 95%) e os e-mails que
recebem (vazio = os e-mails de aviso da redação em Configurações). O aviso sai quando há disco acima do
limite, cron parado, nenhum backup há mais de 8 dias, certificado https vencendo em menos de 14 dias (ou
não confiável), extensão faltando, pasta sem permissão, depuração
ligada ou site sem https — no máximo **um e-mail por dia** para o mesmo conjunto de problemas.

## Requisitos

O histórico e os alertas dependem do cron (`php artisan schedule:run` a cada minuto). Para gravar uma
leitura na hora: `php artisan portal:monitor`.
