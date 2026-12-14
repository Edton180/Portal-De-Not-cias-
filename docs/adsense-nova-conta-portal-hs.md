# Google AdSense do Portal HS: configuração da NOVA conta (o que funcionou)

Registro, passo a passo, da configuração técnica da **nova conta do Google AdSense** do Portal HS (portalhs.com), feita em 14/12/2026. Só consta aqui o que foi feito e funcionou.

> **Pagamentos NÃO foi tocado.** Nada sobre pagamentos, informações do cliente, beneficiário, identidade ou forma de pagamento foi preenchido ou enviado. Essa etapa continua pendente e intocada, para o responsável pela conta.

## Contexto

- O Edton criou uma nova conta AdSense e deu acesso de **usuário padrão** a outro e-mail, usado para fazer a configuração técnica.
- ID de editor da nova conta: **`pub-2649745243365082`** (no sistema, com o prefixo: `ca-pub-2649745243365082`). Esse ID é público: aparece no código-fonte de qualquer página do site.
- O site `portalhs.com` já estava cadastrado nessa nova conta.
- A conta antiga (`pub-6252242260017311`) **não é mais a usada no site**.

## Passo a passo que funcionou

### 1. Pegar o código novo no AdSense
Na nova conta, em **"Conecte seu site ao Google AdSense"**, o método **"Código do AdSense"** mostrou o código novo: o script `adsbygoogle.js` com `client=ca-pub-2649745243365082`.

### 2. Colocar o código no painel do Portal HS
Em **Configurações › Anúncios**:

- substituiu o código antigo pelo novo na caixa **"Colar o código do Google"**;
- trocou o campo **"ID de editor do AdSense"** para `ca-pub-2649745243365082`;
- manteve marcadas: **"Mostrar anúncios no site"**, **"Anúncios automáticos do Google"** e **"Colocar o código do Google no topo de todas as páginas"**;
- manteve o campo **"Conteúdo do ads.txt" vazio**, para o sistema gerar a linha sozinho;
- salvou.

O painel confirmou "Configurações de anúncios salvas": ID salvo `ca-pub-2649745243365082`, código no topo ligado e ads.txt automático.

### 3. Ligar os anúncios nas matérias
Clicou em **"Ligar anúncios do Google em todas as matérias"**. O painel confirmou "Anúncios do Google ligados em todas as matérias", com o bloco Automático do Google no topo, depois do título, a cada 3 parágrafos e no fim das matérias.

### 4. Conferir o ads.txt
Abriu `https://portalhs.com/ads.txt`. Mostra exatamente:

```
google.com, pub-2649745243365082, DIRECT, f08c47fec0942fa0
```

Não foi preciso criar arquivo: o sistema gera essa linha a partir do ID salvo.

### 5. Verificar o site no AdSense
No AdSense, marcou **"Adicionei o código"** e clicou em **"Verificar"**. Resultado: **"Sua propriedade foi verificada"** (o Google encontrou o código novo no site). Em **"Avançar"**, o detalhe do site passou a mostrar **"As configurações de anúncios estão prontas"**.

### 6. Ligar os anúncios automáticos dentro do AdSense
Em **Anúncios › portalhs.com**, os "Anúncios automáticos" estavam **desativados** na nova conta. Em **Editar**: ligou a chave **"Anúncios automáticos"**, clicou em **"Aplicar ao site"** e confirmou em **"Salvar"**. A lista passou a mostrar **"Anúncios automáticos: ATIVADO"** para portalhs.com.

> Os dois lados precisam estar ligados: o painel do portal (código no topo) e a chave de anúncios automáticos no AdSense. Sem a chave no AdSense, o código fica no site mas o Google não coloca anúncios.

### 7. Pedir a revisão do site
Em **Sites › portalhs.com**, clicou em **"Pedir revisão"**. Resultado: **"Revisão solicitada"**, situação **"Preparando"**. O Google avisou que a análise leva de alguns dias a 2–4 semanas e que enviará e-mail ao terminar. A revisão pôde ser pedida **sem a etapa de pagamentos**.

## O que NÃO foi feito

- **Pagamentos: não foi tocado em hipótese alguma.** Nada foi preenchido ou enviado sobre pagamentos, informações do cliente, beneficiário, identidade ou forma de pagamento.
- A página inicial do AdSense mostra **"Conte sobre você"** como etapa obrigatória pendente (botão "Inserir informações"). A configuração parou nela, e ela continua pendente para o responsável pela conta.
- Nenhum backup foi apagado e nenhum acesso foi alterado.

## Observações e faltas encontradas durante a configuração

Nenhuma delas tem relação com pagamentos.

### 1. ads.txt "Não encontrado" no AdSense, mas correto no site
Na lista de sites da nova conta (`pub-2649745243365082`), `portalhs.com` aparecia como **"Preparando"**, com **"Status do ads.txt: Não encontrado"** e última atualização em 14/12/2026 às 13:19 (GMT-3). Ao mesmo tempo, `https://portalhs.com/ads.txt` já respondia corretamente com `google.com, pub-2649745243365082, DIRECT, f08c47fec0942fa0`.

- **Conclusão:** o arquivo está correto e acessível no site. O "Não encontrado" é o tempo de o Google reler o arquivo, não uma falta do sistema.
- **Se persistir por mais de um dia:** conferir no servidor se o `ads.txt` responde **sem redirecionamento** e com o **ID novo**. O painel (Configurações › Anúncios › "Conferência do AdSense") também avisa se existe um `ads.txt` solto na pasta pública do site tomando o lugar do gerado pelo sistema.

### 2. Troca de conta: código colado e campo de ID
Ao trocar de conta AdSense, foi preciso trocar manualmente, em Configurações › Anúncios, **tanto o código colado quanto o campo "ID de editor do AdSense"**, e o `ads.txt` automático depende do campo de ID.

- **Como o sistema se comporta na 1.9.23:** ao salvar com algo na caixa "Colar o código do Google", o sistema lê o `ca-pub-...` do código colado, grava esse ID (substituindo o do campo) e liga o código no topo. Isso foi coberto por teste automático. O sistema não guarda o código colado, só o ID, então o `ads.txt` e a metatag sempre usam o ID salvo.
- **O que ainda falta (sugestão):** mostrar um aviso quando o ID digitado no campo for diferente do ID do código colado no mesmo envio (hoje o do código vence sem avisar), e avisar na tela quando o ID salvo for diferente do que o Google mostra. Ficou como melhoria para uma próxima versão.
- **Na prática, ao trocar de conta:** cole o código novo, confira que o campo de ID mostra o ID novo, salve e abra `/ads.txt` para confirmar a linha com o ID novo.

### 3. Anúncios automáticos: são dois lados, passos separados
Na conta nova, os **"Anúncios automáticos" vieram DESATIVADOS no AdSense**. Foi preciso ligar em **Anúncios › portalhs.com › Editar › Aplicar ao site › Salvar**.

- **Lado do Portal HS** (painel): "Ligar anúncios do Google em todas as matérias" coloca o código no topo e liga o uso dos automáticos no site.
- **Lado do Google** (AdSense): a chave "Anúncios automáticos" do site precisa ser ligada por lá. **Ligar no painel do Portal HS não liga os automáticos do lado do Google.**
- Os dois precisam estar ligados; sem o do AdSense, o código fica no site mas o Google não coloca anúncios.

### 4. Pagamentos
**Continua não tocado e pendente do proprietário da conta**, como já relatado acima ("Conte sobre você" segue pendente).

## Situação atual e ressalvas

| Item | Situação |
|---|---|
| Código do AdSense no site | Pronto e verificado |
| ads.txt | Pronto (gerado pelo sistema) |
| Propriedade do site | Verificada pelo Google |
| Anúncios automáticos (portal e AdSense) | Ligados |
| Revisão do site pelo Google | **Pendente** (alguns dias a 2–4 semanas) |
| Etapa "Conte sobre você" / pagamentos | **Pendente e intocada** (responsável pela conta) |

A configuração técnica está completa e verificada, mas **os anúncios só serão exibidos depois da aprovação na revisão do Google**. Até lá, é normal não aparecer anúncio no site.

## Como repetir em outro site

1. No AdSense, copie o código do método "Código do AdSense".
2. Cole em Configurações › Anúncios › "Colar o código do Google" e salve.
3. Clique em "Ligar anúncios do Google em todas as matérias".
4. Confira `seusite/ads.txt`.
5. No AdSense: Verificar, ligar "Anúncios automáticos" em Anúncios › Editar › Aplicar ao site, e Pedir revisão.

Mais detalhes no Manual do painel, capítulo "Licença e verificação do Google AdSense", e em [anuncios.md](anuncios.md).
