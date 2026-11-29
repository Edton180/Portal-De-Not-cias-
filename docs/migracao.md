# Migração de outro site

Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

[← README](../README.md) · [Manual](manual/README.md)

Para trazer o arquivo de notícias de outro site **com as datas originais**. Fica em **Painel › Importar
matérias** (Super admin, Dono e Editor).

![Importar matérias](screenshots/painel/10-importar.png)

## De onde importar

| Origem | Como obter o arquivo | O que vem |
|---|---|---|
| **WordPress** | No site antigo: **Ferramentas › Exportar › Posts › Baixar arquivo de exportação** (XML) | Título, texto, resumo, endereço, data de publicação e de edição, categoria, tags, imagem destacada e autor |
| **Planilha CSV** | Excel ou Google Planilhas › Salvar como CSV | As colunas abaixo |
| **Feed RSS** | Endereço `/feed` do site antigo | As matérias mais recentes do feed (normalmente 10 a 50) |

## Colunas da planilha CSV

Primeira linha com os nomes. Separador vírgula ou ponto e vírgula. Só `titulo` é obrigatória.

| Coluna | Exemplo |
|---|---|
| `titulo` | Ponte é inaugurada no centro |
| `subtitulo` | Obra levou dois anos |
| `chapeu` | Infraestrutura |
| `texto` | HTML ou texto com uma linha em branco entre parágrafos |
| `resumo` | Texto curto para listas |
| `editoria` | Cidades (criada se não existir) |
| `tags` | obras, ponte, centro |
| `data_publicacao` | 31/05/2019 14:30 ou 2019-05-31 14:30 |
| `data_atualizacao` | 01/06/2019 09:00 |
| `imagem` | https://siteantigo.com.br/fotos/ponte.jpg |
| `credito_imagem` | João Silva |
| `autor` | Nome igual ao de um usuário do painel |
| `video` | https://www.youtube.com/watch?v=... |
| `endereco` | ponte-e-inaugurada-no-centro (o final do link antigo) |

## Opções

- **Editoria padrão** para matérias sem editoria ("Sem categoria"/"Uncategorized" do WordPress também cai
  aqui).
- **Autor:** um usuário fixo ou pelo nome que vier no arquivo.
- **Importar como publicadas** (com a data original) ou **rascunhos** para revisar antes.
- **Baixar as imagens para o portal** (recomendado: o site antigo pode sair do ar). Desmarcado, as capas
  continuam carregando do endereço antigo.
- **Atualizar matérias já importadas:** quem tem o mesmo endereço é atualizada em vez de pulada. Sem isso,
  repetir a importação não duplica nada.
- **Mostrar "Atualizado em"** com a data de edição do site antigo. Desmarcado, as matérias mostram só a data
  de publicação.

## Arquivos grandes

O navegador e a hospedagem limitam o tamanho do envio. Para exportações grandes (milhares de matérias), use o
comando no servidor (Terminal do cPanel ou SSH):

```bash
php artisan portal:import /caminho/export.xml --baixar-imagens
php artisan portal:import materias.csv --editoria=cidades --autor=redacao@portal.com.br
php artisan portal:import https://siteantigo.com.br/feed --tipo=rss
```

Opções: `--tipo=wordpress|csv|rss`, `--editoria=slug`, `--autor=email`, `--baixar-imagens`, `--atualizar`,
`--rascunho`, `--mostrar-atualizacao`.

No WordPress, exporte por período (**Ferramentas › Exportar** permite filtrar por datas) para gerar arquivos
menores, se precisar.

## Depois de importar

1. Abra algumas matérias e confira texto, imagem e data.
2. Ajuste as editorias criadas (cor, ordem, menu) em **Editorias** e monte o menu.
3. Envie os novos mapas do site ao Google Search Console ([Google e SEO](google-e-seo.md)).
4. Se o domínio é o mesmo do site antigo, mantenha o **endereço final** das matérias (o importador usa o
   nome do post do WordPress ou a coluna `endereco`), assim os links antigos compartilhados continuam
   chegando à matéria certa.

## Matérias novas com data antiga

Também dá para cadastrar uma matéria à mão com data passada: em **Escrever notícia**, preencha **Data e hora
de publicação** com a data original e clique em **Publicar**. Ela entra no lugar certo das listas, do mapa do
site e do RSS, sem aparecer como "nova".
