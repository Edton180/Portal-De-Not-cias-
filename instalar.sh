#!/usr/bin/env bash
# Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
#
# Auto instalador.
#
#   VPS com Ubuntu 22.04 ou 24.04: baixa o sistema, instala Nginx, PHP 8.3, MariaDB e Composer, cria o
#   banco, configura o domínio, o https, o administrador e o cron. Basta este arquivo:
#       curl -fsSLO https://raw.githubusercontent.com/Edton180/Portal-De-Not-cias-/main/instalar.sh
#       sudo bash instalar.sh
#   (repositório privado: curl -fsSLO -H "Authorization: token SEU_TOKEN" ... e o mesmo token quando o
#   instalador pedir). Dentro de uma cópia do sistema ele usa os arquivos dela, sem baixar.
#   Sem perguntas: sudo DOMINIO=x.com.br ADMIN_EMAIL=voce@x.com.br EMAIL_SSL=voce@x.com.br bash instalar.sh
#
#   Computador com Linux ou macOS (instala as bibliotecas e abre o instalador no navegador):
#       bash instalar.sh --local
#
#   Atualizar uma VPS já instalada (mantém o .env, os arquivos enviados e o banco):
#       sudo bash instalar.sh --atualizar
#
#   Certificado https numa VPS já instalada (quando o domínio passou a apontar depois), com renovação automática:
#       sudo bash instalar.sh --ssl
#
#   Hospedagem cPanel com Terminal (cria o banco pela UAPI, ajusta permissões, .htaccess e cron):
#       bash instalar.sh --cpanel
#
#   Se algo falhar, corrija o que a mensagem pedir e rode o mesmo comando de novo: todos os modos
#   podem ser repetidos com segurança (uma instalação que parou no meio é refeita do zero).
#
# Guias completos: docs/instalacao/README.md

set -Eeuo pipefail

ORIGEM="$(cd "$(dirname "${BASH_SOURCE[0]:-$0}")" 2>/dev/null && pwd || pwd)"
REPOSITORIO="${REPOSITORIO:-https://github.com/Edton180/Portal-De-Not-cias-.git}"
CODIGO="${CODIGO:-/root/portal-codigo}" # onde o instalador baixa o sistema quando roda sozinho
DESTINO="${DESTINO:-/var/www/portal}"
PHP_VERSAO="8.3"
EXTENSOES=(pdo_mysql mbstring openssl tokenizer xml ctype json fileinfo gd zip curl dom zlib)

ETAPA="início"
azul() { ETAPA="$*"; printf '\n\033[1;34m==> %s\033[0m\n' "$*"; }
ok() { printf '\033[0;32m  ✓ %s\033[0m\n' "$*"; }
aviso() { printf '\033[0;33m  ! %s\033[0m\n' "$*"; }
erro() { printf '\033[0;31m  ✗ %s\033[0m\n' "$*" >&2; exit 1; }
falhou() { # qualquer comando que falhar cai aqui (set -e): diz em que etapa parou e como continuar
    local codigo=$?
    trap - ERR
    [ "${EM_MANUTENCAO:-0}" = 1 ] && artisan up >/dev/null 2>&1 && printf '  (o site saiu do modo de manutenção)\n' >&2
    printf '\n\033[0;31m  ✗ A instalação parou na etapa "%s" (código %s, linha %s).\033[0m\n' "$ETAPA" "$codigo" "${BASH_LINENO[0]}" >&2
    printf '    Corrija o que a mensagem acima indicar e rode o mesmo comando de novo: o instalador continua de onde parou.\n' >&2
    printf '    Ajuda: docs/instalacao/README.md (seção "Problemas comuns").\n' >&2
    exit "$codigo"
}
trap falhou ERR

# Rodando por "curl ... | bash" a entrada é o próprio script: as respostas vêm do teclado (/dev/tty).
ENTRADA=/dev/stdin
[ -t 0 ] || [ -n "${BASH_SOURCE[0]:-}" ] || { [ -r /dev/tty ] && ENTRADA=/dev/tty; }

perguntar() { # perguntar VARIAVEL "Texto" "padrão" (uma variável já definida no ambiente pula a pergunta)
    local resposta
    if [ -n "${!1:-}" ]; then return; fi
    read -r -p "  $2${3:+ [$3]}: " resposta <"$ENTRADA" || true
    printf -v "$1" '%s' "${resposta:-$3}"
}

perguntar_senha() { # perguntar_senha VARIAVEL "Texto" (sem eco na tela)
    local resposta
    if [ -n "${!1:-}" ]; then return; fi
    read -r -s -p "  $2: " resposta <"$ENTRADA" || true
    echo
    printf -v "$1" '%s' "$resposta"
}

definir_env() { # definir_env CHAVE valor (no .env de $DESTINO)
    local arquivo="$DESTINO/.env" valor
    valor=$(printf '%s' "$2" | sed -e 's/[\/&|]/\\&/g')
    if grep -q "^$1=" "$arquivo"; then
        sed -i "s|^$1=.*|$1=$valor|" "$arquivo"
    else
        printf '%s=%s\n' "$1" "$2" >>"$arquivo"
    fi
}

ligar() { # inicia e deixa o serviço ligado no boot (com ou sem systemd)
    systemctl enable --now "$1" >/dev/null 2>&1 || service "$1" start >/dev/null 2>&1 \
        || erro "Não foi possível iniciar o serviço $1."
}

artisan() { (cd "$DESTINO" && runuser -u www-data -- php artisan "$@"); } # runuser existe em todo Ubuntu (sudo nem sempre)

MODO="vps" # "local" quando rodar com --local: nunca mexe em Nginx, MariaDB, cron ou pacotes do sistema
somente_vps() { [ "$MODO" = vps ] || erro "Passo '$1' é só da VPS; no modo --local nada do sistema é alterado."; }

conferir_php() { # aborta se o PHP for menor que $PHP_VERSAO ou faltar alguma extensão obrigatória
    command -v php >/dev/null || erro "PHP não encontrado. Veja docs/instalacao/README.md para instalar o PHP $PHP_VERSAO."
    php -r "exit(version_compare(PHP_VERSION, '$PHP_VERSAO.0', '>=') ? 0 : 1);" \
        || erro "É preciso o PHP $PHP_VERSAO ou mais novo (encontrado: $(php -r 'echo PHP_VERSION;')). Na VPS: sudo update-alternatives --set php /usr/bin/php$PHP_VERSAO"
    local faltando=() modulos ext
    modulos="$(php -m)"
    for ext in "${EXTENSOES[@]}"; do
        grep -qix "$ext" <<<"$modulos" || faltando+=("$ext")
    done
    [ ${#faltando[@]} -eq 0 ] || erro "Extensões do PHP faltando: ${faltando[*]}. Instale-as e rode o comando de novo."
    ok "PHP $(php -r 'echo PHP_VERSION;') com as extensões obrigatórias"
}

COMPOSER="composer"
conferir_composer() { # aborta se não houver um Composer funcional em $COMPOSER
    $COMPOSER --version >/dev/null 2>&1 \
        || erro "Composer não encontrado ou sem funcionar. Instale-o (https://getcomposer.org/download) e rode o comando de novo."
    ok "Composer $($COMPOSER --version 2>/dev/null | awk '{print $3}')"
}

aplicar_permissoes() { # aplicar_permissoes MODO_ENV: storage e bootstrap/cache 755 (recursivo); .env 644 ou mais fechado
    local modo_env="${1:-644}"
    mkdir -p "$DESTINO"/storage/{app/public,logs,framework/{cache/data,sessions,views}} "$DESTINO/bootstrap/cache"
    chmod -R 755 "$DESTINO/storage" "$DESTINO/bootstrap/cache"
    if [ -f "$DESTINO/.env" ]; then chmod "$modo_env" "$DESTINO/.env"; fi
    ok "Permissões: storage e bootstrap/cache 755, .env $modo_env"
}

# ------------------------------------------------------------------ computador (localhost)

instalar_local() {
    MODO="local"
    DESTINO="$ORIGEM"
    [ "$(id -u)" -ne 0 ] || aviso "Rodando como root no modo --local: nada do sistema (Nginx, MariaDB, cron) será configurado; prefira rodar sem sudo."
    azul "Conferindo os pré-requisitos (PHP $PHP_VERSAO+, extensões e Composer)"
    conferir_php
    if ! command -v composer >/dev/null; then
        aviso "Composer não encontrado: baixando uma cópia só para esta pasta"
        (cd "$DESTINO" && php -r "copy('https://getcomposer.org/installer', 'composer-setup.php');" \
            && php composer-setup.php --quiet; rm -f composer-setup.php) || true
        COMPOSER="php $DESTINO/composer.phar"
    fi
    conferir_composer

    azul "Instalando as bibliotecas"
    export COMPOSER_MEMORY_LIMIT=-1 COMPOSER_NO_INTERACTION=1
    if (cd "$DESTINO" && $COMPOSER install --no-dev --prefer-dist --optimize-autoloader --no-interaction); then
        ok "Bibliotecas instaladas"
    elif [ -f "$DESTINO/vendor/autoload.php" ]; then
        aviso "Não deu para atualizar as bibliotecas (sem internet?). Seguindo com as que já estão instaladas."
    else
        erro "As bibliotecas não foram instaladas. Confira a internet e rode o comando de novo."
    fi
    [ -f "$DESTINO/vendor/autoload.php" ] || erro "vendor/autoload.php não existe: as bibliotecas não foram instaladas."

    azul "Preparando a configuração"
    if [ ! -f "$DESTINO/.env" ]; then
        [ -f "$DESTINO/.env.example" ] || erro "Arquivo .env.example não encontrado: a cópia do sistema está incompleta."
        cp "$DESTINO/.env.example" "$DESTINO/.env"
        ok "Arquivo .env criado a partir do .env.example"
    fi
    if ! grep -q '^APP_KEY=base64:' "$DESTINO/.env"; then
        (cd "$DESTINO" && php artisan key:generate --force --quiet) || erro "Não foi possível gerar a chave do sistema (APP_KEY)."
        grep -q '^APP_KEY=base64:' "$DESTINO/.env" || erro "O .env ficou sem APP_KEY: o servidor não será iniciado."
        ok "Chave do sistema gerada"
    fi
    aplicar_permissoes 644
    (cd "$DESTINO" && php artisan optimize:clear --quiet) || aviso "Não deu para limpar os caches (seguindo mesmo assim)"
    if [ -f "$DESTINO/storage/app/installed.json" ]; then
        ok "Sistema já instalado: o navegador vai abrir direto na tela de acesso"
    fi

    local porta="${PORTA:-8000}"
    while (echo >/dev/tcp/127.0.0.1/$porta) 2>/dev/null; do
        aviso "Porta $porta ocupada, tentando a $((porta + 1))"
        porta=$((porta + 1))
        [ "$porta" -lt 8100 ] || erro "Nenhuma porta livre entre 8000 e 8099. Feche outros servidores ou rode: PORTA=9000 bash instalar.sh --local"
    done
    azul "Pronto! Abrindo http://127.0.0.1:$porta"
    echo "  No instalador escolha SQLite (mais simples, sem configurar nada) ou informe o MySQL/MariaDB do computador."
    echo "  Para parar o sistema, aperte Ctrl+C. Para abrir de novo: bash instalar.sh --local"
    (sleep 2 && { command -v xdg-open >/dev/null && xdg-open "http://127.0.0.1:$porta" || open "http://127.0.0.1:$porta"; } >/dev/null 2>&1 || true) &
    trap - ERR
    set +e
    # Servidor embutido do PHP com o roteador server.php (limites de memória e tempo). Não usa "artisan serve":
    # ele congela o .env antigo no ambiente e reinicia o servidor quando o instalador grava o .env, derrubando a
    # instalação no meio. Com vários processos (PHP_CLI_SERVER_WORKERS) as páginas seguem abrindo enquanto a
    # instalação roda, e se o servidor cair por qualquer motivo ele é reiniciado sozinho: o instalador do
    # navegador pode ser repetido sem erro (ele refaz do zero o que ficou pela metade).
    export PHP_CLI_SERVER_WORKERS="${PHP_CLI_SERVER_WORKERS:-4}"
    trap 'printf "\n"; ok "Sistema parado. Para abrir de novo: bash instalar.sh --local"; exit 0' INT TERM
    cd "$DESTINO" || exit 1
    local quedas=0 inicio codigo
    while :; do
        inicio=$SECONDS
        php -S "127.0.0.1:$porta" -t public server.php
        codigo=$?
        [ $((SECONDS - inicio)) -gt 60 ] && quedas=0
        quedas=$((quedas + 1))
        if [ "$quedas" -ge 5 ]; then
            printf '\033[0;31m  ✗ O servidor caiu 5 vezes seguidas (código %s). Veja o motivo em storage/logs/laravel.log\033[0m\n' "$codigo" >&2
            exit 1
        fi
        aviso "O servidor parou (código $codigo). Reiniciando em 3 segundos; se a instalação estava rodando, abra http://127.0.0.1:$porta e clique em Instalar de novo."
        sleep 3
    done
}

# ------------------------------------------------------------------ hospedagem cPanel (Terminal)

uapi_json() { # uapi_json Modulo funcao chave=valor...: roda a UAPI e devolve "ok" ou a mensagem de erro
    local saida
    saida="$(uapi --output=json "$@" 2>&1)" || { printf '%s' "${saida:-falha ao rodar uapi}"; return 0; }
    php -r '$r = json_decode(stream_get_contents(STDIN), true);
        $res = $r["result"] ?? null;
        if (!is_array($res)) { echo "resposta inesperada da UAPI"; exit; }
        echo !empty($res["status"]) ? "ok" : implode(" ", (array) ($res["errors"] ?? ["erro sem detalhe"]));' <<<"$saida"
}

instalar_cpanel() {
    MODO="cpanel"
    DESTINO="$ORIGEM"
    [ "$(id -u)" -ne 0 ] || erro "No cPanel rode sem sudo, com o usuário da própria conta: bash instalar.sh --cpanel"
    cd "$DESTINO"

    azul "Conferindo o PHP"
    # O "php" do Terminal do cPanel pode ser mais antigo que o do site: procura o PHP 8.3+ do EasyApache.
    if ! php -r "exit(version_compare(PHP_VERSION, '$PHP_VERSAO.0', '>=') ? 0 : 1);" 2>/dev/null; then
        local candidato
        for candidato in /opt/cpanel/ea-php8{5,4,3}/root/usr/bin/php /usr/local/bin/ea-php8{5,4,3} /usr/bin/php8.{5,4,3}; do
            if [ -x "$candidato" ]; then
                mkdir -p "$HOME/.portal-bin" && ln -sf "$candidato" "$HOME/.portal-bin/php"
                PATH="$HOME/.portal-bin:$PATH"
                aviso "Usando o PHP em $candidato"
                break
            fi
        done
    fi
    conferir_php
    PHP_CAMINHO="$(command -v php)"
    [ "$PHP_CAMINHO" != "$HOME/.portal-bin/php" ] || PHP_CAMINHO="$(readlink -f "$PHP_CAMINHO")"

    if [ ! -f vendor/autoload.php ]; then
        command -v composer >/dev/null || erro "Falta a pasta vendor/ e o Composer não existe aqui. Envie o pacote pronto portal-de-noticias.zip (já vem com as bibliotecas)."
        COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --quiet \
            || erro "O Composer não conseguiu instalar as bibliotecas. Envie o pacote pronto portal-de-noticias.zip."
    fi
    ok "Bibliotecas presentes"

    azul "Dados da instalação"
    local sugestao=""
    if command -v uapi >/dev/null; then
        sugestao="$( (uapi --output=json DomainInfo list_domains 2>/dev/null || true) | php -r '$r = json_decode(stream_get_contents(STDIN), true); $d = $r["result"]["data"]["main_domain"] ?? ""; echo $d === "" ? "" : "https://".$d;')"
    fi
    perguntar DOMINIO "Endereço do portal (ex.: https://meuportal.com.br)" "$sugestao"
    [ -n "$DOMINIO" ] || erro "Informe o endereço do sistema."
    DOMINIO="${DOMINIO%/}"
    case "$DOMINIO" in http://* | https://*) ;; *) DOMINIO="https://$DOMINIO" ;; esac

    [ -f .env ] || cp .env.example .env
    grep -q '^APP_KEY=base64:' .env || php artisan key:generate --force --quiet || erro "Não foi possível gerar a chave do sistema (APP_KEY)."
    # APP_URL e o cookie seguro ficam para o instalador do navegador, que usa o endereço realmente aberto
    # (gravar https aqui antes do certificado existir faria o formulário falhar com o erro 419).
    definir_env APP_ENV production
    definir_env APP_DEBUG false

    azul "Banco de dados (UAPI do cPanel)"
    local senha_banco="" banco="" usuario="" prefixo resultado
    if [ -f storage/app/installed.json ]; then
        ok "Sistema já instalado: o banco não foi alterado"
    elif command -v uapi >/dev/null; then
        # O cPanel exige o prefixo da conta (ex.: conta_) no nome do banco e do usuário.
        prefixo="$( (uapi --output=json Mysql get_restrictions 2>/dev/null || true) | php -r '$r = json_decode(stream_get_contents(STDIN), true); echo $r["result"]["data"]["prefix"] ?? "";')"
        [ -n "$prefixo" ] || prefixo="$(id -un | cut -c1-8)_"
        banco="${prefixo}portal"
        usuario="${prefixo}portal"
        senha_banco="$(php -r 'echo bin2hex(random_bytes(12)), "Aa1!";')"
        resultado="$(uapi_json Mysql create_database name="$banco")"
        case "$resultado" in ok) ok "Banco $banco criado" ;; *exist*) ok "Banco $banco já existia (o instalador do navegador limpa tentativas anteriores)" ;; *) erro "A UAPI não criou o banco: $resultado" ;; esac
        resultado="$(uapi_json Mysql create_user name="$usuario" password="$senha_banco")"
        case "$resultado" in
            ok) ok "Usuário $usuario criado" ;;
            *exist*)
                resultado="$(uapi_json Mysql set_password user="$usuario" password="$senha_banco")"
                [ "$resultado" = ok ] || erro "A UAPI não trocou a senha do usuário $usuario: $resultado"
                ok "Usuário $usuario já existia: senha trocada" ;;
            *) erro "A UAPI não criou o usuário: $resultado (a senha pode ter sido recusada pela regra de força do cPanel)" ;;
        esac
        resultado="$(uapi_json Mysql set_privileges_on_database user="$usuario" database="$banco" privileges="ALL PRIVILEGES")"
        [ "$resultado" = ok ] || erro "A UAPI não deu os privilégios ao usuário: $resultado"
        ok "Usuário $usuario com todos os privilégios no banco $banco"
        definir_env DB_HOST localhost
        definir_env DB_PORT 3306
        definir_env DB_DATABASE "$banco"
        definir_env DB_USERNAME "$usuario"
        definir_env DB_PASSWORD "$senha_banco"
        php -r 'try { new PDO("mysql:host=localhost;dbname=".$argv[1], $argv[2], $argv[3], [PDO::ATTR_TIMEOUT => 5]); } catch (Throwable $e) { fwrite(STDERR, $e->getMessage()); exit(1); }' "$banco" "$usuario" "$senha_banco" \
            && ok "Conexão com o banco testada" || aviso "A conexão de teste falhou; o instalador do navegador mostra o motivo."
    else
        aviso "Comando uapi não encontrado: crie o banco e o usuário pelo painel (Assistente de banco de dados MySQL)."
    fi

    azul "Permissões, .htaccess e link das imagens"
    find "$DESTINO" -path "$DESTINO/vendor" -prune -o -type d -exec chmod 755 {} + 2>/dev/null || true
    find "$DESTINO" -path "$DESTINO/vendor" -prune -o -type f -not -name '*.sh' -not -name artisan -exec chmod 644 {} + 2>/dev/null || true
    aplicar_permissoes 640
    [ -f "$DESTINO/.htaccess" ] || erro "O arquivo .htaccess da raiz não está na pasta: extraia o portal-de-noticias.zip de novo (com os arquivos ocultos)."
    [ -f "$DESTINO/public/.htaccess" ] || erro "O arquivo public/.htaccess não está na pasta: extraia o portal-de-noticias.zip de novo."
    ok ".htaccess da raiz e de public/ presentes"
    mkdir -p public/uploads && chmod 755 public/uploads && ok "Pasta public/uploads pronta para as imagens"
    php artisan optimize:clear >/dev/null 2>&1 || true

    azul "Cron (tarefas agendadas)"
    local linha="* * * * * cd $DESTINO && $PHP_CAMINHO artisan schedule:run >> /dev/null 2>&1"
    if command -v crontab >/dev/null && { crontab -l 2>/dev/null | grep -v 'artisan schedule:run'; echo "$linha"; } | crontab - 2>/dev/null; then
        ok "Cron ligado: $linha"
    else
        aviso "Não deu para gravar o cron. Adicione em Trabalhos Cron (uma vez por minuto): $linha"
    fi

    azul "Certificado https (AutoSSL)"
    # o AutoSSL do cPanel emite e renova sozinho; aqui só pede uma conferência agora
    case "$(uapi_json SSL start_autossl_check 2>/dev/null)" in
        ok) ok "AutoSSL acionado: o https é emitido em alguns minutos e renovado sozinho pela hospedagem" ;;
        *) aviso "Não deu para acionar o AutoSSL pelo Terminal. No cPanel: SSL/TLS Status › Run AutoSSL (ele renova sozinho depois)." ;;
    esac

    azul "Pronto! Agora abra $DOMINIO no navegador"
    if [ -n "$senha_banco" ]; then
        umask 077
        printf 'Banco: %s\nUsuário: %s\nSenha: %s\nServidor: localhost\n' "$banco" "$usuario" "$senha_banco" >"$HOME/portal-credenciais.txt"
        cat <<TXT

  No passo "Banco de dados" do instalador use:
    Servidor: localhost    Porta: 3306
    Banco:    $banco
    Usuário:  $usuario
    Senha:    $senha_banco
  (guardado também em $HOME/portal-credenciais.txt, que só a sua conta lê)

TXT
    fi
}

# ------------------------------------------------------------------ VPS (Ubuntu)

conferir_vps() {
    [ "$(id -u)" -eq 0 ] || erro "Rode como administrador: sudo bash instalar.sh"
    [ -r /etc/os-release ] && . /etc/os-release
    [ "${ID:-}" = "ubuntu" ] || erro "A instalação automática da VPS é para Ubuntu 22.04 ou 24.04. No computador use: bash instalar.sh --local"
    case "${VERSION_ID:-}" in 22.04 | 24.04) ;; *) aviso "Ubuntu ${VERSION_ID:-?} não foi testado; seguindo mesmo assim." ;; esac
    if systemctl is-active --quiet apache2 2>/dev/null; then
        erro "O Apache está ligado e ocupa a porta 80. Este instalador usa o Nginx: desligue o Apache (sudo systemctl disable --now apache2) ou siga o guia manual com Apache em docs/instalacao/vps.md."
    fi
    local mem_mb
    mem_mb=$(awk '/MemTotal/ {printf "%d", $2/1024}' /proc/meminfo 2>/dev/null || echo 0)
    if [ "$mem_mb" -gt 0 ] && [ "$mem_mb" -lt 900 ]; then
        aviso "Servidor com ${mem_mb} MB de memória: o Composer pode faltar memória. Recomendado 1 GB ou mais (ou criar swap)."
    fi
}

instalar_pacotes() {
    somente_vps "instalar pacotes"
    azul "Instalando Nginx, PHP $PHP_VERSAO e MariaDB (alguns minutos)"
    export DEBIAN_FRONTEND=noninteractive
    apt-get update -qq
    apt-get install -y -qq software-properties-common ca-certificates curl unzip rsync cron >/dev/null
    if ! apt-cache show "php$PHP_VERSAO-fpm" >/dev/null 2>&1; then
        add-apt-repository -y ppa:ondrej/php >/dev/null
        apt-get update -qq
    fi
    apt-get install -y -qq nginx mariadb-server "php$PHP_VERSAO-fpm" "php$PHP_VERSAO-cli" "php$PHP_VERSAO-mysql" \
        "php$PHP_VERSAO-mbstring" "php$PHP_VERSAO-xml" "php$PHP_VERSAO-curl" "php$PHP_VERSAO-zip" \
        "php$PHP_VERSAO-gd" "php$PHP_VERSAO-intl" "php$PHP_VERSAO-bcmath" >/dev/null
    for servico in mariadb "php$PHP_VERSAO-fpm" cron; do
        ligar "$servico"
    done
    ok "Pacotes instalados"
    # Se já havia outro PHP (ex.: 8.1 do Ubuntu 22.04), "php" precisa apontar para o 8.3 recém-instalado.
    update-alternatives --set php "/usr/bin/php$PHP_VERSAO" >/dev/null 2>&1 || true
    conferir_php

    if ! command -v composer >/dev/null; then
        local esperado atual
        esperado="$(curl -fsSL https://composer.github.io/installer.sig)"
        curl -fsSL https://getcomposer.org/installer -o /tmp/composer-setup.php
        atual="$(php -r "echo hash_file('sha384', '/tmp/composer-setup.php');")"
        [ "$esperado" = "$atual" ] || erro "A assinatura do instalador do Composer não confere."
        php /tmp/composer-setup.php --quiet --install-dir=/usr/local/bin --filename=composer
        rm -f /tmp/composer-setup.php
    fi
    export COMPOSER_ALLOW_SUPERUSER=1
    conferir_composer

    sed -i -E 's/^;?(upload_max_filesize|post_max_size) = .*/\1 = 320M/; s/^;?memory_limit = .*/memory_limit = 512M/; s/^;?max_execution_time = .*/max_execution_time = 300/' "/etc/php/$PHP_VERSAO/fpm/php.ini"
    systemctl restart "php$PHP_VERSAO-fpm" 2>/dev/null || service "php$PHP_VERSAO-fpm" restart >/dev/null
}

copiar_arquivos() {
    somente_vps "copiar arquivos"
    azul "Copiando o sistema para $DESTINO"
    mkdir -p "$DESTINO"
    if [ "$ORIGEM" != "$DESTINO" ]; then
        rsync -a --delete --exclude .git --exclude node_modules --exclude vendor \
            --exclude .env --exclude storage/app --exclude storage/logs --exclude storage/framework --exclude public/uploads \
            "$ORIGEM/" "$DESTINO/"
        mkdir -p "$DESTINO"/storage/{app/public,logs,framework/{cache/data,sessions,views}}
    fi
    (cd "$DESTINO" && COMPOSER_ALLOW_SUPERUSER=1 COMPOSER_MEMORY_LIMIT=-1 composer install --no-dev --prefer-dist --optimize-autoloader --no-interaction --quiet) \
        || erro "O Composer não conseguiu instalar as bibliotecas. Confira a internet e a memória do servidor e rode o comando de novo."
    [ -f "$DESTINO/vendor/autoload.php" ] || erro "vendor/autoload.php não existe em $DESTINO: as bibliotecas não foram instaladas."
    mkdir -p "$DESTINO/public/uploads"
    chown -R www-data:www-data "$DESTINO/storage" "$DESTINO/bootstrap/cache" "$DESTINO/public/uploads"
    find "$DESTINO" -type d -not -perm -o+rx -exec chmod o+rx {} + 2>/dev/null || true
    find "$DESTINO/public" "$DESTINO/resources" -type f -not -perm -o+r -exec chmod o+r {} + 2>/dev/null || true
    ok "Arquivos e bibliotecas"
}

configurar_nginx() {
    somente_vps "configurar Nginx"
    local IPV6=""
    [ -s /proc/net/if_inet6 ] && IPV6="    listen [::]:80;"
    cat >/etc/nginx/sites-available/portal <<NGINX
server {
    listen 80;
$IPV6
    server_name $DOMINIO www.$DOMINIO;
    root $DESTINO/public;
    index index.php;
    client_max_body_size 320M;
    charset utf-8;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    gzip on;
    gzip_comp_level 5;
    gzip_min_length 1024;
    gzip_types text/plain text/css text/xml application/javascript application/json application/xml image/svg+xml;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    # CSS/JS levam ?v=<versão do arquivo>: o navegador guarda por 1 ano sem risco de cópia velha.
    location ~* \.(css|js|woff2|svg|png|jpe?g|webp|ico)$ {
        try_files \$uri /index.php?\$query_string;
        expires 30d;
        add_header Cache-Control "public";
        access_log off;
    }

    location ~ \.php$ {
        fastcgi_pass unix:/run/php/php$PHP_VERSAO-fpm.sock;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
        fastcgi_read_timeout 300;
    }

    # imagens enviadas: nunca executar scripts
    location ^~ /uploads/ {
        location ~ \.php\$ { deny all; }
        expires 30d;
        add_header Cache-Control "public";
        access_log off;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
NGINX
    ln -sf /etc/nginx/sites-available/portal /etc/nginx/sites-enabled/portal
    rm -f /etc/nginx/sites-enabled/default
    nginx -t >/dev/null 2>&1 || erro "A configuração do Nginx tem erro: rode nginx -t para ver."
    ligar nginx
    systemctl reload nginx 2>/dev/null || service nginx reload >/dev/null
    ok "Nginx apontando $DOMINIO para $DESTINO/public"

    if command -v ufw >/dev/null && ufw status | grep -q "Status: active"; then
        ufw allow OpenSSH >/dev/null
        ufw allow 'Nginx Full' >/dev/null
        ok "Firewall liberado para HTTP e HTTPS"
    fi
}

configurar_cron() {
    somente_vps "configurar cron"
    echo "* * * * * www-data cd $DESTINO && php artisan schedule:run >> /dev/null 2>&1" >/etc/cron.d/portal
    chmod 644 /etc/cron.d/portal
    ok "Cron (fila da newsletter, e-mails e limpeza do Urgente)"
}

configurar_ssl() {
    [ -n "$EMAIL_SSL" ] || { aviso "Sem e-mail para o certificado: o site fica em http por enquanto (depois: sudo bash instalar.sh --ssl)."; return; }
    azul "Gerando o certificado SSL (https) com Let's Encrypt"
    apt-get install -y -qq certbot python3-certbot-nginx >/dev/null
    local dominios=(-d "$DOMINIO")
    getent hosts "www.$DOMINIO" >/dev/null && dominios+=(-d "www.$DOMINIO")
    if certbot --nginx "${dominios[@]}" --cert-name "$DOMINIO" --non-interactive --agree-tos -m "$EMAIL_SSL" --redirect >/dev/null 2>&1; then
        PROTOCOLO="https"
        configurar_renovacao_ssl
        ok "https ativo"
    else
        aviso "Não deu para gerar o certificado agora. Confira se o domínio já aponta para este servidor e rode:"
        aviso "  sudo bash instalar.sh --ssl"
    fi
}

# Renovação automática do certificado (Let's Encrypt vale 90 dias; renova quando faltam 30):
#  - o agendador do certbot (systemd) e, por garantia, um cron duas vezes por dia;
#  - depois de renovar, o Nginx recarrega sozinho (gancho "deploy");
#  - o botão "Renovar agora" do painel (Monitoramento) deixa um pedido que o cron atende em até 5 minutos.
configurar_renovacao_ssl() {
    somente_vps "renovação do certificado"
    local dominio="${DOMINIO:-$(dominio_do_env)}" pedido="$DESTINO/storage/app/private/ssl-renovar" registro="$DESTINO/storage/logs/ssl.log"
    [ -n "$dominio" ] || { aviso "Domínio não encontrado no .env: renovação automática não configurada."; return; }
    mkdir -p /etc/letsencrypt/renewal-hooks/deploy "$DESTINO/storage/app/private" "$DESTINO/storage/logs"
    cat >/etc/letsencrypt/renewal-hooks/deploy/portal-recarregar-nginx.sh <<'SH'
#!/bin/sh
# Portal de Notícias: aplica o certificado novo sem derrubar o site
nginx -t >/dev/null 2>&1 && { systemctl reload nginx 2>/dev/null || service nginx reload; }
SH
    chmod 755 /etc/letsencrypt/renewal-hooks/deploy/portal-recarregar-nginx.sh
    command -v systemctl >/dev/null && systemctl enable --now certbot.timer >/dev/null 2>&1 || true
    cat >/etc/cron.d/portal-ssl <<CRON
# Portal de Notícias: renovação automática do certificado https (Let's Encrypt)
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
17 3,15 * * * root certbot renew --quiet >>$registro 2>&1; chown www-data:www-data $registro
*/5 * * * * root [ -f $pedido ] && rm -f $pedido && { echo "== \$(date '+\%d/\%m/\%Y \%H:\%M') renovação pedida pelo painel"; certbot renew --force-renewal --cert-name $dominio; } >>$registro 2>&1; chown www-data:www-data $registro 2>/dev/null
CRON
    chmod 644 /etc/cron.d/portal-ssl
    touch "$registro" && chown www-data:www-data "$registro"
    if certbot renew --dry-run --cert-name "$dominio" >/dev/null 2>&1; then
        ok "Renovação automática do certificado ligada e testada (certbot renew --dry-run)"
    else
        aviso "Renovação automática ligada, mas o teste (certbot renew --dry-run) falhou: confira o DNS e a porta 80."
    fi
}

dominio_do_env() { # domínio do APP_URL do .env (sem http/https e sem caminho)
    local url
    url=$(grep '^APP_URL=' "$DESTINO/.env" 2>/dev/null | cut -d= -f2- | tr -d '"')
    url="${url#http://}"; url="${url#https://}"
    printf '%s' "${url%%/*}"
}

instalar_ssl() { # sudo bash instalar.sh --ssl: emite (ou renova) o certificado de uma VPS já instalada
    conferir_vps
    [ -f "$DESTINO/.env" ] || erro "Não há instalação em $DESTINO. Para instalar: sudo bash instalar.sh"
    DOMINIO="${DOMINIO:-$(dominio_do_env)}"
    DOMINIO="${DOMINIO#www.}"
    [ -n "$DOMINIO" ] || erro "Não achei o domínio no APP_URL do .env."
    perguntar EMAIL_SSL "E-mail para o aviso do certificado" ""
    [ -n "$EMAIL_SSL" ] || erro "Informe um e-mail para o certificado."
    PROTOCOLO="http"
    configurar_ssl
    [ "$PROTOCOLO" = https ] || erro "O certificado não foi emitido."
    definir_env APP_URL "https://$DOMINIO"
    definir_env SESSION_SECURE_COOKIE true
    artisan config:clear >/dev/null
    artisan optimize >/dev/null || true
    ok "Site em https://$DOMINIO com renovação automática"
}

obter_codigo() { # baixa (ou atualiza) o sistema em $CODIGO quando o instalador não está dentro de uma cópia dele
    if [ -f "$ORIGEM/artisan" ] && [ "$ORIGEM" != "$CODIGO" ]; then return; fi
    azul "Baixando o sistema"
    command -v git >/dev/null || { apt-get update -qq && DEBIAN_FRONTEND=noninteractive apt-get install -y -qq git >/dev/null; }
    perguntar_senha GITHUB_TOKEN "Token de acesso do GitHub (Enter se o repositório for público)"
    local url="$REPOSITORIO"
    [ -n "${GITHUB_TOKEN:-}" ] && url="${REPOSITORIO/https:\/\//https://x-access-token:$GITHUB_TOKEN@}"
    if [ -d "$CODIGO/.git" ]; then
        git -C "$CODIGO" fetch -q --depth 1 "$url" main && git -C "$CODIGO" reset -q --hard FETCH_HEAD \
            || erro "Não deu para atualizar o sistema pelo GitHub. Confira o token e a internet."
    else
        rm -rf "$CODIGO"
        GIT_TERMINAL_PROMPT=0 git clone -q --depth 1 "$url" "$CODIGO" \
            || erro "Não deu para baixar o sistema. Repositório privado? Gere um token (docs/instalacao/antes-de-comecar.md) e rode de novo."
        git -C "$CODIGO" remote set-url origin "$REPOSITORIO" # o token não fica gravado no disco
    fi
    [ -f "$CODIGO/artisan" ] || erro "O download não trouxe o sistema completo ($CODIGO/artisan não existe)."
    ORIGEM="$CODIGO"
    ok "Sistema baixado em $CODIGO"
}

conferir_dns() { # avisa (sem parar) quando o domínio ainda não aponta para este servidor
    local ip_servidor ip_dominio
    ip_servidor="$(curl -fsS4 --max-time 8 https://api.ipify.org 2>/dev/null || hostname -I 2>/dev/null | awk '{print $1}' || true)"
    ip_dominio="$(getent ahostsv4 "$DOMINIO" 2>/dev/null | awk 'NR==1{print $1}' || true)"
    if [ -z "$ip_dominio" ]; then
        aviso "O domínio $DOMINIO ainda não aponta para nenhum IP. Crie no DNS um registro A para ${ip_servidor:-o IP deste servidor}."
        aviso "A instalação segue; o https fica para depois (veja o fim da instalação)."
    elif [ -n "$ip_servidor" ] && [ "$ip_dominio" != "$ip_servidor" ]; then
        aviso "O domínio $DOMINIO aponta para $ip_dominio, mas este servidor é $ip_servidor. Confira o registro A no DNS."
    else
        ok "Domínio $DOMINIO aponta para este servidor ($ip_servidor)"
    fi
}

configurar_administrador() { # cria o super admin com os dados informados e grava o nome do portal
    local script
    script="$(mktemp /tmp/portal-admin.XXXXXX.php)"
    cat >"$script" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$email = mb_strtolower(getenv('ADM_EMAIL'));
$user = App\Models\User::query()->where('email', $email)->first() ?? new App\Models\User();
$user->forceFill([
    'name' => getenv('ADM_NOME'),
    'slug' => Illuminate\Support\Str::slug(getenv('ADM_NOME')) ?: 'admin',
    'email' => $email,
    'password' => getenv('ADM_SENHA'),
    'role' => App\Enums\Role::SuperAdmin,
    'job_title' => 'Super admin',
    'is_active' => true,
])->save();
App\Support\Settings::set(['site.name' => getenv('ADM_PORTAL'), 'site.url' => getenv('ADM_URL')]);
PHP
    chmod 644 "$script"
    (cd "$DESTINO" && runuser -u www-data -- env ADM_NOME="$ADMIN_NOME" ADM_EMAIL="$ADMIN_EMAIL" ADM_SENHA="$ADMIN_SENHA" \
        ADM_PORTAL="$PORTAL" ADM_URL="$PROTOCOLO://$DOMINIO" php "$script") || { rm -f "$script"; erro "Não foi possível gravar o super admin."; }
    rm -f "$script"
    ok "Super admin $ADMIN_EMAIL"
}

instalar_vps() {
    conferir_vps
    local marcador="$DESTINO/storage/app/.instalando-vps"
    if [ -f "$DESTINO/storage/app/installed.json" ]; then
        erro "Já existe uma instalação em $DESTINO. Para atualizar: sudo bash instalar.sh --atualizar"
    elif [ -f "$marcador" ]; then
        aviso "Uma instalação anterior parou no meio: ela será refeita do zero (banco 'portal' incluído)."
    fi
    # Um .env sem installed.json é de uma instalação que não terminou: é refeito. O banco só é apagado se foi
    # este instalador que o criou (marcador acima); caso contrário a instalação para sem apagar nada.

    cat <<TXT

  Portal de Notícias · instalação na VPS
  ------------------------------------
  Antes de continuar, aponte o domínio para o IP deste servidor (registro A no DNS).

TXT
    perguntar DOMINIO "Domínio do portal (sem http, ex.: meuportal.com.br)" ""
    DOMINIO="${DOMINIO#http://}"; DOMINIO="${DOMINIO#https://}"; DOMINIO="${DOMINIO#www.}"; DOMINIO="${DOMINIO%%/*}"
    DOMINIO="$(printf '%s' "$DOMINIO" | tr 'A-Z' 'a-z')"
    [[ "$DOMINIO" =~ ^[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)+$ ]] || erro "Domínio inválido: '$DOMINIO'. Exemplo: meuportal.com.br"
    perguntar PORTAL "Nome do portal" "Portal de Notícias"
    PORTAL="${PORTAL//[\"\\\$\`]/}"
    perguntar ADMIN_NOME "Seu nome (super admin)" "Super admin"
    perguntar ADMIN_EMAIL "Seu e-mail de acesso ao sistema" ""
    [[ "$ADMIN_EMAIL" =~ ^[^@[:space:]]+@[^@[:space:]]+\.[^@[:space:]]+$ ]] || erro "E-mail inválido: '$ADMIN_EMAIL'."
    perguntar_senha ADMIN_SENHA "Senha de acesso (mínimo 8 caracteres; Enter gera uma)"
    if [ -z "$ADMIN_SENHA" ]; then ADMIN_SENHA="$(openssl rand -base64 12 | tr -d '/+=')"; SENHA_GERADA=1; fi
    [ ${#ADMIN_SENHA} -ge 8 ] || erro "A senha precisa ter pelo menos 8 caracteres."
    perguntar EMAIL_SSL "E-mail para o certificado https (Enter usa $ADMIN_EMAIL; digite - para pular)" "$ADMIN_EMAIL"
    [ "$EMAIL_SSL" = "-" ] && EMAIL_SSL=""
    perguntar DEMO "Carregar dados de demonstração? (s/N)" "n"
    PROTOCOLO="http"
    conferir_dns

    obter_codigo
    instalar_pacotes
    copiar_arquivos

    azul "Criando o banco de dados"
    local senha_banco tabelas
    senha_banco="$(openssl rand -hex 16)"
    mysql -e 'SELECT 1' >/dev/null 2>&1 || erro "Não foi possível entrar no MariaDB como root. Confira: sudo mysql -e 'SELECT 1'"
    tabelas=$(mysql -N -e "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='portal'" 2>/dev/null || echo 0)
    if [ "${tabelas:-0}" -gt 0 ]; then
        # Só apaga o banco se ele foi criado por uma execução anterior deste instalador que não terminou.
        [ -f "$marcador" ] || erro "O banco 'portal' já existe e tem $tabelas tabelas. Nada foi apagado. Para reinstalar do zero, apague-o antes (sudo mysql -e 'DROP DATABASE portal') ou use --atualizar."
        mysql -e 'DROP DATABASE portal'
        ok "Banco da tentativa anterior apagado"
    fi
    mkdir -p "$DESTINO/storage/app"
    date -Iseconds >"$marcador"
    # O usuário é criado para localhost (socket) e 127.0.0.1 (TCP): são contas diferentes no MariaDB/MySQL.
    # Usuários anônimos (''@localhost) têm prioridade e causam "Access denied" mesmo com a senha certa.
    mysql <<SQL
CREATE DATABASE IF NOT EXISTS portal CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
DROP USER IF EXISTS ''@'localhost';
DROP USER IF EXISTS ''@'$(hostname)';
CREATE USER IF NOT EXISTS 'portal'@'localhost' IDENTIFIED BY '$senha_banco';
CREATE USER IF NOT EXISTS 'portal'@'127.0.0.1' IDENTIFIED BY '$senha_banco';
ALTER USER 'portal'@'localhost' IDENTIFIED BY '$senha_banco';
ALTER USER 'portal'@'127.0.0.1' IDENTIFIED BY '$senha_banco';
GRANT ALL PRIVILEGES ON portal.* TO 'portal'@'localhost';
GRANT ALL PRIVILEGES ON portal.* TO 'portal'@'127.0.0.1';
FLUSH PRIVILEGES;
SQL
    mysql -h 127.0.0.1 -u portal -p"$senha_banco" -e 'SELECT 1' portal >/dev/null 2>&1 \
        || erro "O usuário portal foi criado mas não consegue entrar no banco por 127.0.0.1. Confira: sudo mysql -e \"SELECT user,host FROM mysql.user\""
    ok "Banco portal e usuário portal (conexão testada)"

    configurar_nginx
    configurar_ssl

    azul "Configurando o sistema"
    cp "$DESTINO/.env.example" "$DESTINO/.env"
    definir_env APP_NAME "\"$PORTAL\""
    definir_env APP_URL "$PROTOCOLO://$DOMINIO"
    [ "$PROTOCOLO" = https ] && definir_env SESSION_SECURE_COOKIE true
    definir_env APP_ENV production
    definir_env APP_DEBUG false
    definir_env DB_HOST 127.0.0.1
    definir_env DB_DATABASE portal
    definir_env DB_USERNAME portal
    definir_env DB_PASSWORD "$senha_banco"
    chown www-data:www-data "$DESTINO/.env"
    chmod 640 "$DESTINO/.env"
    artisan key:generate --force --quiet
    artisan config:clear >/dev/null
    artisan migrate --seed --force --no-interaction >/dev/null
    case "$DEMO" in [sS]*) artisan db:seed --class=DemoSeeder --force --no-interaction >/dev/null && ok "Dados de demonstração" ;; esac
    configurar_administrador
    printf '{"installed_at":"%s","by":"instalar.sh"}\n' "$(date -Iseconds)" >"$DESTINO/storage/app/installed.json"
    chown www-data:www-data "$DESTINO/storage/app/installed.json"
    rm -f "$marcador"
    artisan optimize >/dev/null
    ok "Tabelas, super admin, editorias e página inicial"
    aplicar_permissoes 640
    chown -R www-data:www-data "$DESTINO/storage" "$DESTINO/bootstrap/cache" "$DESTINO/public/uploads" "$DESTINO/.env"

    configurar_cron

    local credenciais=/root/portal-credenciais.txt
    umask 077
    cat >"$credenciais" <<TXT
Portal de Notícias - instalado em $(date '+%d/%m/%Y %H:%M')
Endereço do site:    $PROTOCOLO://$DOMINIO
Painel:              $PROTOCOLO://$DOMINIO/painel
Login:               $ADMIN_EMAIL
Senha:               $ADMIN_SENHA
Pasta:               $DESTINO
Banco:               portal / usuário portal / senha $senha_banco
TXT

    azul "Instalação concluída"
    cat <<TXT

  Site:     $PROTOCOLO://$DOMINIO
  Painel:   $PROTOCOLO://$DOMINIO/painel
  Login:    $ADMIN_EMAIL
  Senha:    ${SENHA_GERADA:+$ADMIN_SENHA  (gerada agora: anote)}${SENHA_GERADA:-a que você digitou}

  O login, a senha e os dados do banco foram guardados em $credenciais (só o root lê).
  Próximo passo: entre no painel e configure o e-mail em Configurações › Domínio e e-mail.

TXT
}

fazer_backup_banco() { # cópia do banco antes de atualizar (storage/app/private/backups)
    local pasta="$DESTINO/storage/app/private/backups" db user pass
    mkdir -p "$pasta"
    db=$(grep '^DB_DATABASE=' "$DESTINO/.env" | cut -d= -f2- | tr -d '"')
    user=$(grep '^DB_USERNAME=' "$DESTINO/.env" | cut -d= -f2- | tr -d '"')
    pass=$(grep '^DB_PASSWORD=' "$DESTINO/.env" | cut -d= -f2- | tr -d '"')
    if command -v mysqldump >/dev/null && mysqldump -h 127.0.0.1 -u "$user" -p"$pass" --single-transaction "$db" 2>/dev/null | gzip >"$pasta/banco-$(date +%Y%m%d-%H%M).sql.gz"; then
        ok "Backup do banco feito antes da atualização ($pasta)"
    else
        aviso "Backup automático não rodou (faça um backup manual se quiser)"
    fi
}

atualizar_vps() {
    conferir_vps
    [ -f "$DESTINO/.env" ] || erro "Não há instalação em $DESTINO. Para instalar: sudo bash instalar.sh"
    if [ -d "$CODIGO/.git" ] && { [ ! -f "$ORIGEM/artisan" ] || [ "$ORIGEM" = "$CODIGO" ]; }; then
        ORIGEM="$CODIGO"
        obter_codigo
    fi
    if [ ! -f "$ORIGEM/artisan" ] || [ "$ORIGEM" = "$DESTINO" ]; then
        # sem uma cópia nova do código: usa o atualizador do próprio sistema (versão publicada no GitHub,
        # só os arquivos que mudaram, com backup e "desfazer" no painel)
        (cd "$DESTINO" && php artisan list --raw 2>/dev/null | grep -q '^portal:atualizar') \
            || erro "Não achei os arquivos novos do sistema. Rode o instalar.sh de dentro da pasta da versão nova."
        azul "Atualizando o sistema em $DESTINO pela versão publicada"
        (cd "$DESTINO" && php artisan portal:atualizar --sim)
        [ -d "/etc/letsencrypt/live/$(dominio_do_env)" ] && [ ! -f /etc/cron.d/portal-ssl ] && configurar_renovacao_ssl
        aplicar_permissoes 640
        chown -R www-data:www-data "$DESTINO/storage" "$DESTINO/bootstrap/cache" "$DESTINO/public/uploads" "$DESTINO/.env"
        ok "Atualização concluída"
        return
    fi
    azul "Atualizando o sistema em $DESTINO"
    conferir_php
    export COMPOSER_ALLOW_SUPERUSER=1
    conferir_composer
    artisan down >/dev/null || true
    EM_MANUTENCAO=1
    fazer_backup_banco
    copiar_arquivos
    artisan migrate --force >/dev/null
    # Instalações antigas em https: cookie de sessão passa a sair só por https.
    grep -q '^APP_URL=https://' "$DESTINO/.env" && definir_env SESSION_SECURE_COOKIE true
    artisan optimize:clear >/dev/null
    artisan optimize >/dev/null
    aplicar_permissoes 640
    chown -R www-data:www-data "$DESTINO/storage" "$DESTINO/bootstrap/cache" "$DESTINO/public/uploads" "$DESTINO/.env"
    [ -d "/etc/letsencrypt/live/$(dominio_do_env)" ] && [ ! -f /etc/cron.d/portal-ssl ] && configurar_renovacao_ssl
    artisan up >/dev/null
    EM_MANUTENCAO=0
    ok "Atualização concluída"
}

case "${1:-}" in
    --local) instalar_local ;;
    --atualizar) atualizar_vps ;;
    --cpanel) instalar_cpanel ;;
    --ssl) instalar_ssl ;;
    "" | --vps)
        if [ "$(uname -s)" = "Linux" ] && [ "$(id -u)" -eq 0 ]; then instalar_vps
        else
            echo "Para a VPS rode como administrador: sudo bash instalar.sh"
            echo "Para testar no computador:          bash instalar.sh --local"
            exit 1
        fi ;;
    -h | --help) sed -n '2,29p' "$0" | sed 's/^# \{0,1\}//' ;;
    *) erro "Opção desconhecida: $1 (use --local, --cpanel, --atualizar, --ssl ou --help)" ;;
esac
