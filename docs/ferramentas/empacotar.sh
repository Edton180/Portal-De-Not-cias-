#!/usr/bin/env bash
# Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
# Gera portal-de-noticias.zip pronto para enviar ao cPanel: já vem com a pasta vendor/ e sem os arquivos
# de desenvolvimento. Uso, na raiz do repositório: bash docs/ferramentas/empacotar.sh
set -euo pipefail
cd "$(dirname "$0")/../.."
SAIDA="${1:-portal-de-noticias.zip}"
TMP="$(mktemp -d)"
trap 'rm -rf "$TMP"' EXIT

git archive --format=tar HEAD | tar -x -C "$TMP"
if [ -n "${VERSAO_PACOTE:-}" ]; then
  sed -i "s/'version' => '[^']*'/'version' => '${VERSAO_PACOTE}'/" "$TMP/config/portal.php"
fi
# reaproveita as bibliotecas já baixadas (funciona sem internet); o composer só tira as de desenvolvimento
if [ -d vendor ] && [ -z "${PACOTE_LIMPO:-}" ]; then cp -a vendor "$TMP/"; fi
(cd "$TMP" && composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --quiet && find vendor -name .git -type d -prune -exec rm -rf {} +)
# arquivos que não servem no servidor
rm -rf "$TMP"/{tests,node_modules,.github,phpunit.xml,pint.json}
# cada instalação gera a própria chave (APP_KEY): o .env nunca vai no pacote
rm -f "$TMP"/.env "$TMP"/storage/app/installed.json "$TMP"/storage/logs/*.log
rm -rf "$TMP"/storage/framework/{cache/data,sessions,views}/*
# as capturas ficam só no GitHub (deixam o pacote leve)
rm -rf "$TMP/docs/screenshots"
# material de venda e ferramentas do desenvolvedor não vão para o cliente
rm -f "$TMP/PROPOSTA-COMERCIAL.md" "$TMP/docs/Proposta-Comercial-Portal-de-Noticias.pdf" "$TMP/docs/ferramentas/gerar-proposta-pdf.py" "$TMP/docs/ferramentas/publicar-versao.sh"
# manifesto: impressão digital (SHA-1) de cada arquivo, usado pelo atualizador para trocar só o que mudou
(cd "$TMP" && php -r '
  $files = [];
  $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(".", FilesystemIterator::SKIP_DOTS));
  foreach ($it as $f) { if ($f->isFile()) { $rel = ltrim(str_replace("\\", "/", substr($f->getPathname(), 1)), "/"); if ($rel !== "portal-manifest.json") $files[$rel] = sha1_file($f->getPathname()); } }
  ksort($files);
  preg_match("/.version. => .([^\x27]+)./", file_get_contents("config/portal.php"), $m);
  file_put_contents("portal-manifest.json", json_encode(["app" => "portal-de-noticias", "version" => $m[1] ?? "?", "created_at" => date("c"), "files" => $files], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
')
rm -f "$SAIDA"
(cd "$TMP" && zip -qr -X - .) >"$SAIDA"
echo "Pacote: $SAIDA ($(du -h "$SAIDA" | cut -f1))"
