# Instalar no computador (localhost)

Para conhecer o sistema, testar temas e treinar a equipe antes de colocar no ar.

[← Voltar para o início](README.md) · Leia antes: [Antes de começar](antes-de-comecar.md)

No computador o portal fica em `http://127.0.0.1:8000` e só você abre. O jeito mais fácil é usar o
**SQLite** (um arquivo só, sem instalar MySQL).

## Windows

**1. Instalar o PHP 8.3 ou mais novo**

Opção simples: instale o [Laragon](https://laragon.org) (traz PHP, MySQL e Composer) ou o
[XAMPP](https://www.apachefriends.org) com PHP 8.3+. Confira no Prompt de Comando: `php -v`.

No `php.ini`, tire o `;` da frente de: `extension=gd`, `extension=zip`, `extension=fileinfo`,
`extension=pdo_sqlite`, `extension=sqlite3`, `extension=pdo_mysql`, `extension=mbstring`,
`extension=curl`, `extension=openssl`.

**2. Baixar e extrair**

Extraia o `portal-de-noticias.zip` em `C:\portal`. Confira se existe `C:\portal\artisan`.

**3. Rodar**

Dê dois cliques em `C:\portal\instalar-windows.bat`. Ele confere o PHP, instala as bibliotecas (se faltar a
pasta `vendor`) e abre o navegador no instalador.

**4. No instalador**

- Banco de dados: marque **SQLite**.
- Marque **dados de demonstração** para ver o portal cheio de notícias e anúncios de exemplo.

## Linux ou macOS

```bash
# Ubuntu/Debian
sudo apt install php8.3-cli php8.3-sqlite3 php8.3-mbstring php8.3-xml php8.3-gd php8.3-zip php8.3-curl php8.3-mysql unzip git
# macOS (Homebrew)
brew install php composer

git clone https://github.com/Edton180/Portal-De-Not-cias-.git portal
cd portal
bash instalar.sh --local
```

O navegador abre o instalador. Escolha SQLite e, se quiser, os dados de demonstração. Para ligar de novo
outro dia: `cd portal && bash instalar.sh --local`.

## Sem o instalador (linha de comando)

```bash
composer install
cp .env.example .env
php artisan key:generate
sed -i 's/^DB_CONNECTION=.*/DB_CONNECTION=sqlite/; s#^DB_DATABASE=.*#DB_DATABASE='"$PWD"'/database/database.sqlite#' .env
touch database/database.sqlite
php artisan migrate --seed
php artisan db:seed --class=DemoSeeder      # opcional: notícias e anúncios de exemplo
php artisan tinker --execute="App\Models\User::create(['name'=>'Admin','slug'=>'admin','email'=>'admin@admin.com','password'=>'admin12345','role'=>App\Enums\Role::SuperAdmin]);"
echo '{"installed_at":"manual"}' > storage/app/installed.json
php -S 127.0.0.1:8000 -t public server.php
```

Entre em <http://127.0.0.1:8000/entrar> com `admin@admin.com` / `admin12345`.

## Dicas

- **E-mail no computador:** deixe "Não enviar (log)"; as mensagens ficam em `storage/logs`.
- **Ver como celular:** no Chrome, F12 › ícone de celular.
- **Voltar ao zero:** apague `database/database.sqlite`, `storage/app/installed.json` e a pasta
  `public/uploads/*`, e rode de novo.

## Problemas comuns

| Sintoma | Solução |
|---|---|
| "php não é reconhecido" | O PHP não está no PATH. No Laragon, use o terminal do próprio Laragon. |
| "could not find driver" | Falta `extension=pdo_sqlite` (ou `pdo_mysql`) no `php.ini`. |
| Imagens não são reduzidas | Falta `extension=gd` no `php.ini`. |
| Porta 8000 ocupada | `PORTA=9000 bash instalar.sh --local`. |

## Atualizar para uma nova versão

No Terminal, dentro da pasta do portal (no Windows, pelo Terminal do Laragon):

```bash
php artisan portal:atualizar --verificar   # só confere
php artisan portal:atualizar               # mostra o que muda e pergunta antes de trocar
```

Ou pelo painel, em **Administração › Atualizações**. O guia completo está em [atualizacoes.md](../atualizacoes.md).

### Android (Termux)

No Termux não há `sudo` nem cron. Entre na pasta do portal (no caso de quem instalou em `~/portal`) e rode:

```bash
cd ~/portal
php artisan portal:atualizar --verificar   # só confere
php artisan portal:atualizar               # mostra o que muda e pergunta antes de trocar
```

Se aparecer `Could not open input file: artisan`, a pasta está errada: o comando precisa rodar onde está o arquivo `artisan`.

