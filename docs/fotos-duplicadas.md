# Fotos repetidas nas matérias importadas

## O que aconteceu
O site antigo guardava cada foto em dois arquivos com o mesmo nome (`5067_midia_pcipal_img_1.webp` e `.jpeg`). A importação trazia os dois como se fossem fotos diferentes: a capa aparecia de novo no começo do texto e cada foto da galeria saía em par. A versão 1.9.5 corrige o importador (uma foto por nome) e traz a rotina de limpeza das matérias que já foram importadas.

## Como a limpeza decide
- Só mexe no texto (`body`) das matérias. **Nenhum arquivo de foto é apagado** e nada em `backup-site-antigo` ou nos backups da Hostinger é tocado (a atualização e a limpeza só trabalham dentro da pasta do portal; `backup-site-antigo` fica fora de `public_html`).
- Duas fotos são "a mesma" quando têm o mesmo nome-base (sem extensão, sem `-large` e sem o sufixo aleatório de 6 letras) **e** o conteúdo confere (mesmo arquivo, ou mesma proporção e impressão visual quase igual).
- Só sai a **segunda** cópia, e só se estiver colada na anterior (sem texto no meio) ou se for a capa repetida no começo do texto. Galeria com fotos diferentes não muda. Foto repetida mais adiante só é listada como suspeita. Arquivo que não existe mais nunca é removido ("não confirmada").
- Rodar de novo não remove mais nada.

## Passo a passo na Hostinger
1. **Backup (só baixar):** hPanel → Backups: gere/baixe o backup dos arquivos e do banco (`u793137476_portal_novo`). Nunca clique em Restaurar. Guarde no seu computador.
2. **Atualizar o portal:** painel → Atualizações → Verificar → Atualizar para 1.9.5. (Ou envie o ZIP manualmente por cima do portal, sem apagar nada.)
3. **Simulação:** painel → Conteúdo → **Fotos repetidas** → "Rodar a simulação". Não muda nada. Confira o relatório: matérias examinadas (deve ser ~5.053), com foto repetida (esperado: a grande maioria, perto de 96%), fotos que seriam removidas (em geral uma por foto, ou seja, mais ou menos metade das fotos que as matérias mostram hoje), e "não confirmadas" (deve ser pequeno). Abra 3 exemplos listados e veja que são mesmo pares. Sinal de alerta: matérias examinadas muito abaixo do total, ou "diferentes"/"não confirmadas" muito altas.
4. **Aplicar:** marque a caixa de que o backup foi baixado e clique em "Aplicar a limpeza". Pode fechar a tela e rodar de novo se parar: é seguro repetir.
5. **Conferir:** abra "Leilão comercial colocará Tucuruí em Rede Nacional" (7 fotos, antes 14), "FILHO E NETO DE IDOSA..." (capa uma vez só), "Influenciadora que tem dois maridos..." (2 fotos) e uma galeria legítima. Veja também a capa na lista e no compartilhamento.
6. **Desfazer, se precisar:** na mesma tela, em "Rodadas anteriores", clique em Desfazer na limpeza. Devolve o texto original só das matérias que não foram editadas depois (as novas e as editadas ficam como estão). Pelo servidor: `php artisan portal:limpar-fotos-duplicadas --desfazer=<código>`. Em último caso, restaure o backup do banco baixado no passo 1.

## Comando (opcional)
```
php artisan portal:limpar-fotos-duplicadas                      # simulação
php artisan portal:limpar-fotos-duplicadas --aplicar --confirmo-backup
php artisan portal:limpar-fotos-duplicadas --desfazer=<código>
php artisan portal:limpar-fotos-duplicadas --id=5046            # só uma matéria
```
Cada rodada guarda em `storage/app/limpeza-fotos/<código>/`: `relatorio.json`, `removidas.jsonl` (matéria, foto removida, SHA-1) e `corpos/<id>.html` (texto original).
