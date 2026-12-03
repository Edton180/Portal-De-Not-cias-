# Fontes automáticas e adicionar em massa

> Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição — todos os direitos reservados.

Menu do painel: **Conteúdo › Fontes automáticas** e **Conteúdo › Adicionar em massa** (Editor, Dono e
Super admin). Para migrar o arquivo inteiro de um site antigo, use [Importar matérias](migracao.md).

> **Direitos autorais.** Traga matérias só de quem autoriza a reprodução: agências públicas e de governo
> que liberam o conteúdo com crédito, parceiros com acordo e sites do próprio grupo. O crédito com link
> para a matéria original fica ligado por padrão, e as matérias entram como rascunho para a redação
> revisar. A responsabilidade pelo conteúdo publicado é do portal.

## Fontes automáticas

![Fontes automáticas](screenshots/painel/39-fontes-automaticas.png)

Uma fonte é um site que o portal confere sozinho, de tempos em tempos, trazendo só as matérias que ainda
não tem (o link de origem fica guardado; parâmetros como `utm_source` são ignorados).

| Tipo | Endereço | O que vem |
|---|---|---|
| **Feed RSS / Atom** | `https://site.com.br/feed`, `/rss`, `/rss.xml`, feed de uma editoria | título, data, editoria, foto; o texto completo é lido da página |
| **Site em WordPress** | só o endereço do site | texto completo, foto destacada, editoria e tags pela API (`/wp-json`) |
| **Mapa do site** | `/sitemap.xml` ou `/sitemap-news.xml` | os links mais recentes; cada página é aberta e lida |

### Opções

- **Editoria**: fixa (todas na mesma) ou a mesma da fonte (cria se não existir).
- **Autor no portal** e **Entram como**: rascunho (recomendado), aguardando revisão ou publicadas direto.
- **Buscar**: de 15 em 15 minutos até uma vez por dia; **Máximo por busca** (1 a 50).
- **Só trazer se tiver as palavras** / **Nunca trazer se tiver**: filtros no título e no texto
  (ex.: só matérias com "Tucuruí, Marabá").
- **Abrir cada matéria e trazer o texto completo**: para feeds que só mostram o resumo.
- **Baixar a foto de capa**: a imagem é otimizada e gravada no seu servidor (WebP e tamanhos menores).
- **Mostrar "Fonte: ..."**: crédito com link para a matéria original, abaixo do texto.
- **Manter a data original** ou usar a hora em que a matéria chegou ao portal.
- **Remover da página (avançado)**: partes do site de origem que não devem entrar no texto
  (`.leia-tambem`, `#newsletter`, `aside`).

### Testar antes de ligar

O botão **Testar fonte** mostra as próximas matérias, quais já estão no portal e como a primeira vai
ficar — sem gravar nada.

![Testar fonte](screenshots/painel/41-testar-fonte.png)

**Buscar agora** roda a fonte na hora, em etapas de 5 matérias com o andamento na tela. A coluna **Trazidas** leva à lista das matérias daquela fonte.

## Adicionar em massa

![Adicionar em massa](screenshots/painel/43-resultado-em-massa.png)

Cole até 50 links por envio (um por linha, ou um texto qualquer com links). Para cada link o portal:

1. abre a página;
2. lê os dados que o Google usa (`NewsArticle`, Open Graph): título, linha fina, foto, data, autor,
   editoria e assuntos;
3. separa o **texto principal** (como o "modo leitura" dos navegadores), tirando menus, propagandas,
   botões de compartilhar, "leia também", comentários e rodapé; corrige imagens com carregamento tardio
   e links relativos; limpa o HTML;
4. grava a matéria com crédito e link para o original.

O resultado mostra o que entrou (com link para editar) e o que não entrou, e por quê. Links já trazidos
antes são pulados (ou atualizados, se marcar a opção).

## Linha de comando

```bash
php artisan portal:fontes                 # roda as fontes cujo intervalo venceu (o cron faz isso)
php artisan portal:fontes --todas         # todas agora
php artisan portal:fontes --fonte=3       # só uma
php artisan portal:importar-links links.txt --editoria=regiao --publicar --credito="Agência Pará"
```

## Requisitos

- O servidor precisa conseguir acessar a internet (padrão em VPS e cPanel).
- O cron é o que faz as fontes buscarem sozinhas. Sem ele, use **Buscar agora**.
- Alguns sites bloqueiam robôs ou só mostram o texto para assinantes; nesse caso a matéria entra com o
  que estiver disponível ou é pulada, e o motivo aparece na tela.
