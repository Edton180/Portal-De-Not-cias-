# Temas

Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.

[← README](../README.md) · [Manual](manual/README.md)

## Temas prontos

Em **Painel › Temas e cores**, clique em **Ativar**. O site muda na hora.

| Tema | Estilo | Página inicial | Cabeçalho |
|---|---|---|---|
| **Aurora** | Vermelho e branco, títulos fortes; o visual mais comum dos grandes portais | Clássico | Logo à esquerda |
| **Gazeta** | Preto e branco com fontes serifadas, como um jornal impresso | Jornal (3 colunas) | Logo centralizado |
| **Horizonte** | Azul, cartões arredondados, mosaico de destaques | Revista | Logo à esquerda |
| **Horizonte Azul** | O Horizonte com a faixa azul: mesma paleta, faixa do nome em azul e anúncio do topo colado ao menu | Revista | Logo à esquerda |
| **Noturno** | Fundo escuro, confortável à noite | Revista | Logo à esquerda |
| **Amazônia** | Verde e amarelo, para portais regionais do Norte | Clássico | Logo à esquerda |
| **Arena** | Preto e laranja, fonte condensada; esportes e polícia | Compacto | Logo à esquerda |
| **Essencial** | Minimalista, foco no texto | Compacto | Logo centralizado |
| **Tribuna** | Azul-marinho e dourado; política e economia | Jornal | Logo centralizado |

| **Carajás** | Tema regional de cores quentes | Revista | Logo à esquerda |
| **Copa Verde** | Verde e lima, formato revista; combina com rádio, TV, clima e podcast | Revista | Logo à esquerda |

![Temas](screenshots/painel/13-temas.png)

## Personalizar

Em **Personalizar**, cada tema tem:

- **16 cores:** principal, destaque, fundo, cartões, texto, texto secundário, bordas, cabeçalho, menu de
  editorias, rodapé e faixa "Urgente" (fundo e texto de cada um).
- **Formato das manchetes:** Clássico, Revista, Jornal ou Compacto.
- **Cabeçalho:** logo à esquerda (com anúncio ao lado) ou centralizado (estilo jornal, com o slogan).
- **Fontes** dos títulos e do texto, e **arredondamento** dos cantos.
- **CSS próprio** para ajustes finos.

**Restaurar original** desfaz a personalização daquele tema. Cada tema guarda a própria personalização:
trocar de tema e voltar mantém as cores escolhidas.

O logo, o logo do rodapé, o favicon e a imagem para redes sociais ficam em **Configurações › Logo e ícone**;
a organização da página inicial em **Página inicial**; as abas em **Menus e abas**.

## Tema próprio (programadores)

Qualquer tela do site pode ser trocada sem mexer no sistema:

1. Escolha a chave de um tema (ex.: `aurora`) e crie a pasta `resources/themes/aurora/views`.
2. Copie para lá a tela que quer mudar, mantendo o caminho. Exemplo: para mudar o rodapé, copie
   `resources/views/site/layouts/app.blade.php` para `resources/themes/aurora/views/site/layouts/app.blade.php`.
3. Edite a cópia. Com o tema ativo, ela é usada no lugar da original.

Telas mais trocadas: `site/layouts/app.blade.php` (cabeçalho e rodapé), `site/partials/card.blade.php`
(cartão de notícia), `site/post.blade.php` (matéria) e `site/home/*.blade.php` (seções da página inicial).

Para criar um tema novo na lista, acrescente-o em `config/themes.php` com as mesmas chaves dos outros.
Mantenha o crédito "Desenvolvido por Edton Braz" no rodapé (exigência da [licença](../LICENSE)).

## Ajustes que valem para todos os temas (1.9.8 a 1.9.12)

- **Logo sempre como foi enviado:** nenhum tema coloca moldura, fundo ou arredondamento no logo.
- **Espaço entre o logo e o nome do portal e posição do logo (esquerda ou centralizado):** padrão, médio, grande ou extra grande, por aparelho (celular, tablet, computador), em Configurações › Logo e ícone.
- **Cantos quadrados** (ligado por padrão) e **fotos na proporção original**, sem fundo desfocado.
- **Data e clima no rodapé**, não mais numa faixa no topo.
- **Cards da home:** título sobre a foto (padrão) ou foto e título separados, por padrão do site ou por matéria.
- **Fim da matéria:** texto fixo configurável e bloco "Nossas redes sociais" com título editável.
- **Etiqueta de crédito:** visibilidade da cor do fundo e da letra, por padrão do site, capa ou foto.
- **Linha fina:** fonte e tamanho próprios.
