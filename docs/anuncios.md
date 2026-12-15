# Anúncios

Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

[← README](../README.md) · [Manual](manual/README.md)

O portal mostra anúncios em **18 posições** e aceita quatro tipos de anúncio. Tudo fica em
**Painel › Publicidade** (perfis Super admin, Dono/Administrador e Comercial).

![Anúncios](screenshots/painel/15-anuncios.png)

## Tipos

| Tipo | Quando usar | O que preencher |
|---|---|---|
| **Banner próprio** | Anunciantes locais que pagam direto ao portal | Imagem de qualquer formato (JPG, PNG, WebP, GIF animado...), imagem para celular (opcional), link do anunciante |
| **Vídeo próprio** | Anúncio vendido em vídeo (dentro da matéria, na lateral, no topo...) | Arquivo MP4, WebM ou MOV (em pé ou deitado) e link do anunciante. Toca sozinho, sem som e em repetição — a regra dos navegadores para vídeo automático; o clique leva ao site do anunciante |
| **Google AdSense** | Renda automática do Google | ID do bloco (`data-ad-slot`) e formato; o ID de editor (`ca-pub-...`) vai em Configurações › Anúncios |
| **Google Ad Manager** | Portais que vendem por Ad Manager (GAM/DFP) | Caminho do bloco (`/1234567/portal_topo`) e tamanhos (`728x90, 970x90, fluid`) |
| **Código de outra rede** | Taboola, Outbrain, MGID, Prebid, Amazon, afiliados, banners em HTML | Cole o código como a rede entregou |

Os banners próprios contam **impressões e cliques**. O clique passa por `/publicidade/ID/clique`, que conta e
leva ao site do anunciante (com `rel="sponsored"`, como o Google pede).

## Posições

| Posição | Onde aparece | Tamanho sugerido |
|---|---|---|
| Topo do site | Acima do cabeçalho, em todas as páginas | 970x90, 728x90 ou 970x250 |
| Cabeçalho, ao lado do logo | No cabeçalho (computador) | 728x90 |
| Página inicial: abaixo das manchetes | Seção "Anúncio" da página inicial | 970x250 |
| Página inicial: entre as editorias | A cada duas editorias | 970x90 |
| **Página inicial: carrossel de banners** | Seção "Anúncio" da página inicial | 1200x300 ou 970x250 |
| Coluna lateral: topo | Lateral da matéria e das listas | 300x250 |
| Coluna lateral: **fixo ao rolar** | Lateral, acompanha a rolagem | 300x600 |
| Notícia: antes do texto | Abaixo da foto | 728x90 |
| **Notícia: carrossel de banners** | Abaixo da foto, passando todos os banners | 728x90 ou 970x250 |
| Notícia: dentro do texto | Depois do parágrafo escolhido (e repetido, se quiser) **ou nos parágrafos da lista** (ex.: `2, 5, 9`, até 8 por matéria) | 336x280, 300x250 ou vídeo |
| Notícia: depois do texto | Antes dos assuntos e do "Veja também" | 728x90 ou recomendação de conteúdo |
| Listas: topo | Editoria, tag, autor e busca | 728x90 |
| Listas: no meio | Depois da sexta notícia | 728x90 ou nativo |
| Rodapé | Acima do rodapé | 970x90 |
| **Laterais fixas** (esquerda e direita) | Monitores grandes (1600 px ou mais), paradas ao rolar | 160x600 ou 300x600 |
| **Celular: faixa fixa** | Embaixo da tela do celular, com botão fechar | 320x50 ou 320x100 |
| **Janela (popup)** | Sobre o site, no máximo uma vez a cada X horas por leitor | 300x250 a 600x400 |

## Anúncios dentro do texto

Em **Configurações › Anúncios**: depois de qual parágrafo entra o primeiro anúncio e de quantos em quantos
parágrafos ele se repete — ou, no campo **Ou escolha os parágrafos**, a lista exata (ex.: `2, 5, 9`). Cada
espaço mostra um anúncio **diferente** cadastrado na posição "Notícia: dentro do texto": banner, **vídeo**,
AdSense, Ad Manager ou outra rede. Os anúncios automáticos do AdSense continuam funcionando junto.
Para vender um espaço só para uma matéria, use **Só nestas matérias** no anúncio.

![Anúncio em vídeo](screenshots/painel/48-anuncio-em-video.png)

## Rodízio, carrossel ou empilhado

Em **Publicidade › Posições e carrossel**, cada posição tem um modo:

- **Rodízio:** um anúncio por vez, sorteado pelo **peso** (peso 3 aparece três vezes mais que peso 1).
- **Carrossel:** **todos** os anúncios da posição passam sozinhos, sem limite de quantidade, no intervalo
  escolhido (2 a 60 segundos), com bolinhas para navegar e pausa ao passar o mouse. **Cada banner é
  clicável e leva ao site do seu anunciante.**
- **Empilhados:** todos, um embaixo do outro.

![Posições e carrossel](screenshots/painel/17-posicoes-carrossel.png)

Para o carrossel da página inicial: cadastre os banners na posição "Página inicial: carrossel de banners" e
confira se a página inicial tem uma seção **Anúncio** com essa posição (os modelos prontos já trazem).
Para o carrossel nas matérias: use a posição "Notícia: carrossel de banners".

## Segmentação

No cadastro de cada anúncio:

- **Início e fim:** o anúncio entra e sai do ar sozinho.
- **Aparelhos:** computador e celular, só computador ou só celular.
- **Só nas editorias:** por exemplo, um anúncio de concessionária só em Esportes.
- **Só nestas matérias:** cole os links (ou números) das matérias. Bom para patrocínio de uma reportagem.
- **Só na página inicial.**
- **Limite de impressões e de cliques:** o anúncio sai do ar ao atingir o contratado.

Na matéria, a opção **Sem anúncios nesta matéria** tira todos os anúncios dela (notas de falecimento,
tragédias, conteúdo patrocinado).

## Google AdSense passo a passo

1. Crie a conta em <https://adsense.google.com> com o domínio do portal.
2. Em **Configurações › Anúncios**, cole o **ID de editor** (`ca-pub-...`). O `ads.txt` passa a existir
   sozinho em `https://seu-portal/ads.txt` (o AdSense exige).
3. O AdSense pede para colocar um código para verificar o site: com o ID de editor salvo, o script já está
   no site. Clique em **Verificar** no AdSense.
4. Depois da aprovação, escolha:
   - **Anúncios automáticos:** marque "Usar anúncios automáticos" em Configurações › Anúncios e ligue-os no
     AdSense. O Google decide onde mostrar.
   - **Blocos manuais:** no AdSense, **Anúncios › Por bloco de anúncios › Display**, copie o número do
     `data-ad-slot` e cadastre um anúncio do tipo Google AdSense na posição desejada.
5. Use os dois juntos, se quiser.

> Outras redes também pedem linhas no `ads.txt`. Cole-as em **Configurações › Anúncios › ads.txt** (com a
> linha do Google).

## Google Ad Manager

1. Crie os blocos no Ad Manager (ex.: `/1234567/portal_topo`).
2. Cadastre um anúncio do tipo Google Ad Manager com o caminho e os tamanhos.
3. O script do Google Publisher Tag (`gpt.js`) é carregado sozinho só nas páginas que têm um bloco do Ad
   Manager. Divs vazias são recolhidas.

## Redes de recomendação e outras

Taboola, Outbrain e MGID costumam ir em "Notícia: depois do texto". Cadastre como **Código de outra rede** e
cole o código exatamente como veio. O código roda sem alterações (só o perfil com permissão de anúncios
cadastra).

## Cookies e LGPD

Em **Configurações › Anúncios**, a opção **Só carregar redes de anúncio depois que o leitor aceitar os
cookies** faz os scripts do AdSense, do Ad Manager e das outras redes esperarem o "Aceitar" da barra de
cookies. Banners próprios aparecem sempre (não usam cookies).

## Relatórios

**Publicidade › Relatório** mostra impressões, cliques e CTR por anúncio e um gráfico por dia, com filtro por
período, anunciante e anúncio. Baixe em **CSV** (abre no Excel) ou em **PDF** para enviar ao cliente.
Impressões contam cada exibição para leitores (robôs de busca e pré-visualizações do WhatsApp não contam).

![Relatório](screenshots/painel/18-relatorio-anuncios.png)

Os números do AdSense e do Ad Manager ficam no painel do Google: o portal conta só as exibições, não a receita.
