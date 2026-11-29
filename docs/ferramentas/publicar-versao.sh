#!/usr/bin/env bash
# Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
#
# Publica uma versão nova para os portais instalados (Painel › Atualizações):
#   1. confere que a versão em config/portal.php é a informada e que tudo está salvo no Git;
#   2. gera o portal-de-noticias.zip (com as bibliotecas e o manifesto de arquivos);
#   3. cria a tag vX.Y.Z e a release no GitHub com o pacote anexado e as novidades do CHANGELOG.md.
#
# Uso, na raiz do repositório (precisa do GitHub CLI "gh" logado com permissão de escrita):
#   bash docs/ferramentas/publicar-versao.sh 1.3.0
set -euo pipefail
cd "$(dirname "$0")/../.."
VERSAO="${1:?Informe a versão, ex.: bash docs/ferramentas/publicar-versao.sh 1.3.0}"
REPO="${REPO:-Edton180/Portal-De-Not-cias-}"

grep -q "'version' => '$VERSAO'" config/portal.php || { echo "config/portal.php não está na versão $VERSAO. Ajuste 'version' e salve no Git antes."; exit 1; }
[ -z "$(git status --porcelain)" ] || { echo "Há mudanças não salvas no Git. Faça o commit antes de publicar."; exit 1; }
command -v gh >/dev/null || { echo "Instale o GitHub CLI (gh) e rode: gh auth login"; exit 1; }

PACOTE="$(mktemp -d)/portal-de-noticias.zip"
bash docs/ferramentas/empacotar.sh "$PACOTE"

# novidades desta versão: o trecho do CHANGELOG.md entre "## X.Y.Z" e o próximo "## "
NOTAS="$(awk -v v="## $VERSAO" 'index($0, v) == 1 {on=1; next} on && /^## / {exit} on {print}' CHANGELOG.md)"
[ -n "$NOTAS" ] || NOTAS="Versão $VERSAO do Portal de Notícias."
NOTAS="$NOTAS

Atualize pelo painel: Administração › Atualizações (só os arquivos que mudaram, com backup e opção de desfazer).
Instalação nova: baixe o portal-de-noticias.zip e siga docs/instalacao."

git tag -a "v$VERSAO" -m "Portal de Notícias $VERSAO" 2>/dev/null || echo "A tag v$VERSAO já existe; usando a existente."
git push origin "v$VERSAO"
gh release create "v$VERSAO" "$PACOTE" --repo "$REPO" --title "Portal de Notícias $VERSAO" --notes "$NOTAS" --latest
echo "Versão $VERSAO publicada. Os portais instalados já podem atualizar pelo painel."
