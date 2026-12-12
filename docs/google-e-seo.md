# Google e SEO

Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

[← README](../README.md) · [Manual](manual/README.md)

O portal já sai pronto para o Google indexar, mostrar e recomendar as matérias (Busca, **Google Notícias**,
**Principais notícias** e **Google Discover**). Este guia diz o que o sistema faz sozinho e o que a redação
precisa fazer.

## O que o sistema faz sozinho

| Recurso | Para quê |
|---|---|
| Dados estruturados `NewsArticle` em cada matéria (título, imagem, datas, autor, editoria, editora com logo) | Elegibilidade para "Principais notícias" e carrosséis do Google |
| `OpinionNewsArticle` (colunas) e `LiveBlogPosting` (ao vivo) | Selo de opinião e de cobertura ao vivo |
| `VideoObject` para matérias com vídeo do YouTube | Aba Vídeos e miniatura na busca |
| `BreadcrumbList`, `WebSite` com caixa de busca e `NewsMediaOrganization` com redes sociais | Caminho na busca, busca do site no Google e painel do veículo |
| **Mapa do Google Notícias** (`/sitemap-noticias.xml`, últimas 48 horas) | Indexação em minutos |
| Mapa do site (`/sitemap.xml`) com imagens e páginas de editoria | Indexação do arquivo inteiro |
| `robots.txt` com os mapas | O Google acha os mapas sozinho |
| RSS geral (`/feed`) e por editoria (`/feed/politica`) | Google Notícias, agregadores e redes |
| `max-image-preview:large` e imagem de 1600 px | **Google Discover** (exige imagem grande) |
| Link canônico, Open Graph e Twitter Card | Sem conteúdo duplicado; prévia bonita no WhatsApp, Facebook e X |
| Endereços com palavras (`/politica/camara-aprova-orcamento`) e 301 quando a editoria muda | Links que não quebram |
| Data de publicação e "Atualizado em" visíveis e no código | O Google confere as datas |
| Imagens WebP leves, `loading="lazy"`, espaço reservado para anúncios | Velocidade (Core Web Vitals) |
| Páginas Quem somos, Expediente e autor com biografia | Confiabilidade (E-E-A-T) |
| Barra de cookies com consentimento antes do Analytics e dos anúncios | LGPD |

## O que a redação precisa fazer

### 1. Google Search Console

1. Acesse <https://search.google.com/search-console> e adicione a propriedade **Prefixo do URL** com o
   endereço do portal.
2. Escolha **Tag HTML**, copie só o código do `content="..."` e cole em **Configurações › SEO e Google ›
   Google Search Console**. Salve e clique em **Verificar**.
3. Em **Sitemaps**, envie `sitemap.xml` e `sitemap-noticias.xml`.

### 2. Google Notícias (Publisher Center)

1. Acesse <https://publishercenter.google.com>, adicione a publicação com o mesmo nome do portal e o
   domínio verificado.
2. Em **Configurações › SEO e Google**, preencha **Nome da publicação no Google Notícias** igual ao do
   Publisher Center.
3. Mantenha as páginas **Quem somos**, **Expediente** e **Fale conosco** completas (o Google avalia).

### 3. Google Analytics 4

1. Crie a propriedade em <https://analytics.google.com>, copie o **ID de métricas** (`G-XXXXXXX`) e cole em
   **Configurações › SEO e Google**.
2. Com a barra de cookies ligada, a medição começa quando o leitor aceita. Use Tag Manager (`GTM-...`) se
   preferir gerenciar várias tags.

### 4. Google Ads (campanhas do próprio portal)

Para medir campanhas que divulgam o portal, cole a tag `AW-...` em **Configurações › SEO e Google › Google
Ads**. Para **ganhar** com anúncios do Google, use o AdSense ([guia](anuncios.md)).

### 5. Boas práticas de redação

- **Título** claro com o fato principal; até ~110 caracteres (o contador ajuda). Use o campo "Título para o
  Google" se quiser uma versão diferente.
- **Linha fina** que complementa o título; vira a descrição no Google se a "Descrição para o Google" ficar
  vazia.
- **Imagem de capa** em 1600×900 ou maior, com legenda e crédito. Sem imagem grande, a matéria não vai para o
  Discover.
- **Editoria e tags** corretas; tags iguais para o mesmo assunto (o painel junta tags repetidas).
- **Autor** com foto e biografia em Meu perfil.
- **Data:** não troque a data de publicação para "subir" uma matéria; use "Atualizado em" quando houver
  informação nova de verdade. Correções simples podem ficar sem "Atualizado" (opção da matéria).
- **Vídeos:** cole o link do YouTube no campo "Vídeo principal": a matéria ganha `VideoObject` e a
  miniatura do vídeo vira a capa se não houver foto.
- **Links internos:** use o botão "Leia também" do editor para ligar matérias relacionadas.

## Migração de outro site sem perder posição no Google

Veja [Migração](migracao.md). Resumo: importe mantendo o **mesmo endereço final** (coluna `endereco` ou o
nome do post no WordPress) e as **datas originais**; envie os novos mapas ao Search Console. Matérias
acessadas por `/editoria-antiga/endereco` são redirecionadas para a editoria nova.
