<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Support\Settings;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Atualização do sistema pelo painel, a partir das versões publicadas no GitHub (Releases).
 *
 * Como funciona, em ordem:
 *  1. Confere a última versão publicada e baixa o pacote (portal-de-noticias.zip, já com as bibliotecas).
 *  2. Abre o pacote numa pasta temporária e confere se é mesmo o Portal de Notícias e se o PHP do servidor
 *     atende a nova versão.
 *  3. Compara arquivo por arquivo (pela impressão digital SHA-1) e separa só o que mudou: arquivos novos,
 *     alterados e removidos na nova versão. O resto não é tocado.
 *  4. Faz backup do banco e uma cópia dos arquivos que vão ser trocados (para desfazer).
 *  5. Coloca o site em manutenção, grava os arquivos, roda as migrações do banco (só as novas, que só
 *     acrescentam), limpa os caches e volta o site ao ar.
 *  6. Se qualquer passo falhar, devolve os arquivos e o banco como estavam e volta o site ao ar.
 *
 * Nunca são tocados: .env, storage/ (backups, registros, sessões), public/uploads/ (fotos e vídeos),
 * o banco SQLite e os arquivos de configuração do servidor alterados pela hospedagem (.htaccess, .user.ini).
 */
final class UpdateService
{
    public const PACKAGE = 'portal-de-noticias.zip';

    public const MANIFEST = 'portal-manifest.json';

    /** Pastas e arquivos que a atualização nunca sobrescreve nem apaga. */
    private const PROTECTED = [
        '#^\.env($|\.)#', '#^storage/#', '#^public/uploads/#', '#^public/storage($|/)#', '#^bootstrap/cache/#',
        '#^database/.*\.sqlite#', '#^public/hot$#', '#^\.git/#', '#^node_modules/#',
    ];

    /** Só de desenvolvimento: não vão para o servidor quando a atualização vem do código do GitHub. */
    private const DEV_ONLY = '#^(tests/|\.github/|node_modules/|docs/screenshots/|phpunit\.xml|pint\.json|PROPOSTA-COMERCIAL\.md$|docs/Proposta-Comercial|docs/ferramentas/(gerar-proposta-pdf\.py|publicar-versao\.sh)$|\.styleci\.yml$)#';

    /** Arquivos que a hospedagem costuma mexer: se foram alterados no servidor, ficam como estão. */
    private const KEEP_IF_CHANGED = ['.htaccess', 'public/.htaccess', '.user.ini', 'public/.user.ini', 'php.ini', 'public/php.ini', 'public/robots.txt'];

    public function directory(): string
    {
        $dir = storage_path('app/private/updates');
        if (! is_dir($dir)) {
            @mkdir($dir, 0750, true);
            @file_put_contents($dir.'/.htaccess', "Require all denied\nDeny from all\n");
        }

        return $dir;
    }

    public function currentVersion(): string
    {
        return (string) config('portal.version');
    }

    public function repository(): string
    {
        return trim((string) (setting('update.repo') ?: config('portal.update_repo')), '/ ');
    }

    private function token(): ?string
    {
        $raw = (string) setting('update.token', '');
        if ($raw === '') {
            return config('portal.update_token') ?: null;
        }
        try {
            return decrypt($raw);
        } catch (Throwable) {
            return null;
        }
    }

    /** Origem: auto (release; sem release, o código da branch principal), release ou branch. */
    public function channel(): string
    {
        $c = (string) setting('update.channel', 'auto');

        return in_array($c, ['auto', 'release', 'branch'], true) ? $c : 'auto';
    }

    /**
     * Consulta a última versão no GitHub. Funciona com repositório público (sem token) e privado (com token).
     *
     * Duas origens: a release publicada (pacote pronto com as bibliotecas) ou, quando não há release, o
     * código da branch principal (a versão vem do config/portal.php de lá; as bibliotecas do servidor são
     * mantidas, desde que a versão nova não as tenha trocado).
     *
     * @return array<string, mixed>
     */
    public function check(bool $force = false): array
    {
        $key = 'update.check.'.md5($this->repository().'|'.$this->channel().'|'.($this->token() ? 't' : ''));
        if (! $force && is_array($cached = Cache::get($key))) {
            $cached['available'] = $cached['latest'] && ($cached['asset'] || $cached['source'] === 'branch') && version_compare($cached['latest'], $this->currentVersion(), '>');
            $cached['current'] = $this->currentVersion();

            return $cached;
        }
        $out = ['current' => $this->currentVersion(), 'latest' => null, 'available' => false, 'notes' => '', 'published_at' => null,
            'asset' => null, 'url' => null, 'error' => null, 'checked_at' => now()->toIso8601String(), 'source' => null, 'branch' => null,
            'visibility' => null];
        if ($this->repository() === '') {
            $out['error'] = 'Repositório de atualizações não configurado.';

            return $out;
        }
        try {
            // 1. o repositório existe e está acessível? (público: sem token; privado: só com token)
            $repo = $this->github()->get($this->api());
            $semCota = $this->cotaEstourada($repo);
            if ($semCota && $this->channel() !== 'release') {
                // a cota da API (60 consultas/hora por IP, sem token) acabou: a versão da branch ainda se lê pelo endereço
                // "raw", que não conta nela. Só a release (que precisa da API) fica de fora até a cota voltar.
                $repo = null;
            }
            if ($repo === null) {
                $out['visibility'] = 'não conferido (cota da API do GitHub esgotada)';
                $branch = trim((string) setting('update.branch', '')) ?: 'main';
            } elseif ($repo->status() === 404) {
                throw new RuntimeException($this->token()
                    ? 'O token cadastrado não tem acesso a '.$this->repository().' (confira se é do repositório certo e tem permissão de leitura do conteúdo).'
                    : 'Repositório '.$this->repository().' não encontrado. Se ele for privado, cadastre o token de acesso abaixo.');
            }
            if ($repo !== null && in_array($repo->status(), [401, 403], true)) {
                throw new RuntimeException($this->cotaEstourada($repo)
                    ? 'Limite de consultas do GitHub atingido para este servidor. Tente de novo em uma hora (ou cadastre um token).'
                    : 'O GitHub recusou o acesso (token inválido, vencido ou sem permissão de leitura do repositório).');
            }
            if ($repo !== null && ! $repo->successful()) {
                throw new RuntimeException('O GitHub respondeu com erro '.$repo->status().'.');
            }
            if ($repo !== null) {
                $out['visibility'] = $repo->json('private') ? 'privado' : 'público';
                $branch = trim((string) setting('update.branch', '')) ?: (string) ($repo->json('default_branch') ?: 'main');
            }

            // 2. release publicada (pacote pronto)
            if ($repo !== null && $this->channel() !== 'branch') {
                $rel = $this->github()->get($this->api('/releases/latest'));
                if ($rel->successful()) {
                    $release = $rel->json();
                    $out['source'] = 'release';
                    $out['latest'] = ltrim((string) ($release['tag_name'] ?? ''), 'vV');
                    $out['notes'] = Str::limit((string) ($release['body'] ?? ''), 8000);
                    $out['published_at'] = $release['published_at'] ?? null;
                    $out['url'] = $release['html_url'] ?? null;
                    foreach ((array) ($release['assets'] ?? []) as $a) {
                        if (($a['name'] ?? '') === self::PACKAGE) {
                            $out['asset'] = ['id' => (int) $a['id'], 'size' => (int) $a['size'], 'digest' => isset($a['digest']) ? (string) $a['digest'] : null];
                        }
                    }
                    if (! $out['asset'] && $this->channel() === 'release') {
                        $out['error'] = 'A versão '.$out['latest'].' não tem o pacote '.self::PACKAGE.' anexado.';
                    }
                } elseif ($this->channel() === 'release') {
                    throw new RuntimeException('Nenhuma versão (release) publicada ainda em '.$this->repository().'.');
                }
            }

            // 3. código da branch principal: é usado sem release, ou quando ele tem versão mais nova que a release
            // publicada (a release antiga não pode esconder uma atualização já enviada à branch)
            if ($this->channel() !== 'release') {
                $config = $this->repoFile('config/portal.php', $branch);
                $branchVersion = ($config !== null && preg_match("/'version'\s*=>\s*'([^']+)'/", $config, $m)) ? $m[1] : null;
                if ($branchVersion === null && ($this->channel() === 'branch' || ! $out['asset'])) {
                    throw new RuntimeException('Não foi possível ler a versão em config/portal.php da branch '.$branch.'.');
                }
                if ($branchVersion !== null && (! $out['asset'] || version_compare($branchVersion, (string) $out['latest'], '>'))) {
                    $out['source'] = 'branch';
                    $out['branch'] = $branch;
                    $out['latest'] = $branchVersion;
                    $out['url'] = 'https://github.com/'.$this->repository().'/tree/'.$branch;
                    $out['asset'] = null;
                    $out['error'] = null;
                    if (($changelog = $this->repoFile('CHANGELOG.md', $branch)) !== null) {
                        $out['notes'] = Str::limit($this->changelogSection($changelog, $branchVersion), 8000);
                    }
                    $commit = $repo === null ? null : $this->github()->get($this->api('/commits/'.rawurlencode($branch)));
                    $out['published_at'] = $commit?->successful() ? $commit->json('commit.committer.date') : null;
                }
            }
            $out['available'] = $out['latest'] && ($out['asset'] || $out['source'] === 'branch') && version_compare((string) $out['latest'], $this->currentVersion(), '>');
        } catch (ConnectionException) {
            $out['error'] = 'Não foi possível falar com o GitHub (servidor sem internet ou acesso bloqueado pela hospedagem). Tente mais tarde ou use "Atualizar com um pacote".';
        } catch (Throwable $e) {
            $out['error'] = Str::limit($e->getMessage(), 300);
        }
        Cache::put($key, $out, now()->addMinutes($out['error'] ? 5 : 30));
        Settings::set(['update.last_check' => $out['checked_at'], 'update.latest' => $out['latest'] ?? '']);

        return $out;
    }

    /** O GitHub devolve 403 ou 429 com "rate limit" quando a cota de consultas da API acaba. */
    private function cotaEstourada(Response $res): bool
    {
        return in_array($res->status(), [403, 429], true) && str_contains(strtolower((string) $res->body()), 'rate limit');
    }

    /** Baixa a versão nova (pacote da release ou código da branch) e devolve o caminho do .zip. */
    public function downloadLatest(array $check): string
    {
        if (($check['source'] ?? null) === 'branch') {
            return $this->downloadBranch((string) $check['branch'], (string) $check['latest']);
        }
        if (empty($check['asset'])) {
            throw new RuntimeException('A versão publicada não tem o pacote para baixar.');
        }

        try {
            return $this->download($check['asset'], (string) $check['latest']);
        } catch (RuntimeException $e) {
            // Algumas hospedagens (ou redes) não conseguem baixar o arquivo anexado da release, que vem de outro
            // endereço do GitHub, mas conseguem o código da mesma versão. Então tenta o código da tag antes de desistir.
            try {
                $file = $this->downloadBranch('v'.ltrim((string) $check['latest'], 'v'), (string) $check['latest'], 'tags');
                Log::warning('Atualizador: pacote da release não baixou ('.$e->getMessage().'); usado o código da tag.');

                return $file;
            } catch (\Throwable) {
                throw $e;
            }
        }
    }

    /** Código da branch (zip gerado pelo GitHub; repositório privado precisa do token). */
    public function downloadBranch(string $branch, string $version, string $tipo = 'heads'): string
    {
        sem_limite_de_tempo(0);
        $file = $this->directory().'/portal-'.preg_replace('/[^0-9A-Za-z.\-]/', '', $version).'-codigo.zip';
        // codeload.github.com não conta na cota da API; a API (zipball) fica de reserva
        $refPath = implode('/', array_map('rawurlencode', explode('/', $branch)));
        $res = null;
        $conexao = null;
        foreach (['https://codeload.github.com/'.$this->repository().'/zip/refs/'.($tipo === 'tags' ? 'tags' : 'heads').'/'.$refPath, $this->api('/zipball/'.rawurlencode($branch))] as $url) {
            try {
                $res = $this->github(300, false)->sink($file)->get($url);
            } catch (ConnectionException $e) {
                $conexao = $e->getMessage();

                continue;
            }
            if ($res->successful() && is_file($file) && filesize($file) >= 1024) {
                break;
            }
        }
        if (! $res || ! $res->successful() || ! is_file($file) || filesize($file) < 1024) {
            @unlink($file);
            if (! $res) {
                throw new RuntimeException('A conexão com o GitHub falhou ou ficou parada ('.Str::limit((string) ($conexao ?? 'sem resposta'), 160).'). Confira a internet, o antivírus/firewall e tente de novo; se persistir, baixe o pacote da página de versões e envie em "Enviar pacote do computador".');
            }
            throw new RuntimeException('Não foi possível baixar o código da branch '.$branch.' (erro '.$res->status().').');
        }

        return $file;
    }

    /**
     * Conteúdo de um arquivo do repositório numa branch. Tenta o endereço "raw" do GitHub, que não conta na
     * cota da API (60 consultas por hora por IP); se ele não responder (rede que bloqueia o raw), usa a API
     * "contents". Repositório privado: o token vai nos dois.
     */
    private function repoFile(string $path, string $ref): ?string
    {
        $refPath = implode('/', array_map('rawurlencode', explode('/', $ref)));
        $raw = $this->github(20, false);
        try {
            $res = $raw->get('https://raw.githubusercontent.com/'.$this->repository().'/'.$refPath.'/'.$path);
            if ($res->successful()) {
                return $res->body();
            }
        } catch (ConnectionException) {
            // sem acesso ao endereço raw: segue pela API
        }

        $res = $this->github()->get($this->api('/contents/'.$path), ['ref' => $ref]);
        if (! $res->successful()) {
            return null;
        }
        $json = $res->json();
        if (is_array($json) && isset($json['content'])) {
            return base64_decode(str_replace(["\n", "\r"], '', (string) $json['content'])) ?: null;
        }

        return null;
    }

    private function api(string $path = ''): string
    {
        return 'https://api.github.com/repos/'.$this->repository().$path;
    }

    private function changelogSection(string $md, string $version): string
    {
        $out = [];
        $on = false;
        foreach (preg_split('/\R/', $md) ?: [] as $line) {
            if (str_starts_with($line, '## ')) {
                if ($on) {
                    break;
                }
                $on = str_starts_with($line, '## '.$version);

                continue;
            }
            if ($on) {
                $out[] = $line;
            }
        }

        return trim(implode("\n", $out));
    }

    /** Impressão digital SHA-256 do pacote consultada agora no GitHub (a guardada no cache pode ser de um pacote antigo). */
    private function digestAtual(array $asset): string
    {
        try {
            $res = $this->github(30)->get($this->api('/releases/assets/'.$asset['id']));
            $digest = $res->successful() ? (string) ($res->json('digest') ?? '') : (string) ($asset['digest'] ?? '');
        } catch (\Throwable) {
            $digest = (string) ($asset['digest'] ?? '');
        }

        return str_starts_with($digest, 'sha256:') ? strtolower(substr($digest, 7)) : '';
    }

    /**
     * Baixa o pacote da versão publicada e devolve o caminho do .zip.
     * Confere tamanho e SHA-256; se o download vier incompleto ou alterado (comum em hospedagem compartilhada),
     * tenta de novo até 3 vezes, sem compressão, e só então avisa quanto chegou.
     */
    public function download(array $asset, string $version): string
    {
        sem_limite_de_tempo(0);
        $file = $this->directory().'/portal-'.preg_replace('/[^0-9A-Za-z.\-]/', '', $version).'.zip';
        $esperado = $this->digestAtual($asset);
        $tamanho = (int) ($asset['size'] ?? 0);
        $ultimo = 'sem resposta';
        for ($tentativa = 1; $tentativa <= 3; $tentativa++) {
            @unlink($file);
            try {
                $res = $this->github(600)->withHeaders(['Accept' => 'application/octet-stream', 'Accept-Encoding' => 'identity'])
                    ->withOptions(['decode_content' => false])
                    ->sink($file)
                    ->get($this->api('/releases/assets/'.$asset['id']));
            } catch (\Throwable $e) {
                $ultimo = 'falha de conexão ('.$e->getMessage().')';
                continue;
            }
            if (! $res->successful() || ! is_file($file) || filesize($file) < 1024) {
                $ultimo = 'erro '.$res->status();
                continue;
            }
            $baixado = (int) filesize($file);
            if ($tamanho > 0 && $baixado !== $tamanho) {
                $ultimo = 'chegaram '.$baixado.' de '.$tamanho.' bytes';
                if ($baixado < 8192) {
                    // resposta pequena = quase sempre uma página de erro no lugar do pacote: mostra o começo dela
                    $ini = trim((string) preg_replace('/\s+/', ' ', strip_tags((string) @file_get_contents($file, false, null, 0, 400))));
                    $ultimo .= ' (resposta '.$res->status().': '.Str::limit(preg_replace('/[^\x20-\x7E]/', '', $ini) ?? '', 140).')';
                }
                continue;
            }
            if ($esperado !== '' && ! hash_equals($esperado, (string) hash_file('sha256', $file))) {
                $ultimo = 'o conteúdo chegou alterado (SHA-256 diferente, '.$baixado.' bytes)';
                continue;
            }

            return $file;
        }
        @unlink($file);
        Cache::forget('update.check.'.md5($this->repository()));

        throw new RuntimeException('Não foi possível baixar o pacote inteiro depois de 3 tentativas: '.$ultimo.'. Baixe o zip da release no GitHub e envie em "Enviar pacote" nesta mesma página.');
    }

    /**
     * Abre o pacote e monta o plano: o que muda, o que entra, o que sai e as migrações novas.
     *
     * @return array{dir: string, version: string, changed: list<string>, added: list<string>, removed: list<string>, kept: list<string>, migrations: list<string>, php: ?string}
     */
    public function prepare(string $zipPath): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('A extensão zip do PHP não está ativa neste servidor.');
        }
        $dir = $this->directory().'/pacote-'.Str::lower(Str::random(8));
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('O arquivo não é um .zip válido.');
        }
        // confere cada caminho antes de extrair (nada fora da pasta, nada de links)
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = str_replace('\\', '/', (string) $zip->getNameIndex($i));
            if (str_contains($name, '../') || str_starts_with($name, '/') || preg_match('#^[A-Za-z]:#', $name)) {
                $zip->close();
                throw new RuntimeException('O pacote tem caminhos inválidos e foi recusado.');
            }
        }
        @mkdir($dir, 0750, true);
        if (! $zip->extractTo($dir)) {
            $zip->close();
            throw new RuntimeException('Não foi possível abrir o pacote (espaço em disco?).');
        }
        $zip->close();
        // pacotes gerados com uma pasta raiz (portal-de-noticias/...) também servem
        $entries = array_values(array_diff(scandir($dir) ?: [], ['.', '..']));
        if (count($entries) === 1 && is_dir($dir.'/'.$entries[0]) && is_file($dir.'/'.$entries[0].'/artisan')) {
            $dir .= '/'.$entries[0];
        }

        return $this->planFromDirectory($dir);
    }

    /**
     * Plano a partir de um pacote já aberto.
     *
     * @return array{dir: string, version: string, changed: list<string>, added: list<string>, removed: list<string>, kept: list<string>, migrations: list<string>, php: ?string}
     */
    public function planFromDirectory(string $dir): array
    {
        if (! is_file($dir.'/artisan') || ! is_file($dir.'/config/portal.php') || ! is_file($dir.'/app/Providers/AppServiceProvider.php')) {
            throw new RuntimeException('Este pacote não é do Portal de Notícias. Use o '.self::PACKAGE.' da página de versões ou o código do repositório oficial.');
        }
        // código direto do GitHub (sem a pasta vendor): as bibliotecas do servidor continuam valendo,
        // desde que a versão nova não tenha trocado bibliotecas (composer.lock igual)
        $sourceOnly = ! is_file($dir.'/vendor/autoload.php');
        if ($sourceOnly && is_file($dir.'/composer.lock') && is_file(base_path('composer.lock'))
            && $this->lockPackages($dir.'/composer.lock') !== $this->lockPackages(base_path('composer.lock'))) {
            throw new RuntimeException('Esta versão trocou bibliotecas do sistema (composer.lock). Atualize com o pacote pronto ('.self::PACKAGE.', da release) ou, na VPS, rode "composer install --no-dev" depois.');
        }
        if (! preg_match("/'version'\\s*=>\\s*'([^']+)'/", (string) file_get_contents($dir.'/config/portal.php'), $m)) {
            throw new RuntimeException('Não foi possível ler a versão do pacote.');
        }
        $version = $m[1];
        $composer = json_decode((string) @file_get_contents($dir.'/composer.json'), true);
        $php = is_array($composer) ? (string) ($composer['require']['php'] ?? '') : '';
        if ($php !== '' && preg_match('/(\d+\.\d+(\.\d+)?)/', $php, $pm) && version_compare(PHP_VERSION, $pm[1], '<')) {
            throw new RuntimeException("A versão {$version} precisa do PHP {$pm[1]} ou mais novo (este servidor tem ".PHP_VERSION.'). Atualize o PHP no painel da hospedagem antes.');
        }

        $new = $this->manifestOf($dir);
        if ($sourceOnly) {
            // o que só serve no desenvolvimento não vai para o servidor (o mesmo que o empacotador tira)
            $new = array_filter($new, fn ($p) => ! preg_match(self::DEV_ONLY, (string) $p), ARRAY_FILTER_USE_KEY);
        }
        $old = $this->installedManifest();
        $changed = $added = $kept = $removed = [];
        foreach ($new as $path => $hash) {
            if ($this->isProtected($path)) {
                continue;
            }
            $target = base_path($path);
            if (! is_file($target)) {
                $added[] = $path;
            } elseif (sha1_file($target) !== $hash) {
                if (in_array($path, self::KEEP_IF_CHANGED, true) && (! isset($old[$path]) || $old[$path] !== sha1_file($target))) {
                    $kept[] = $path;

                    continue;
                }
                $changed[] = $path;
            }
        }
        // removidos na nova versão: só os que vieram no pacote anterior e não foram alterados no servidor
        foreach ($old as $path => $hash) {
            if (! isset($new[$path]) && ! $this->isProtected($path) && ! ($sourceOnly && (str_starts_with($path, 'vendor/') || preg_match(self::DEV_ONLY, $path)))
                && is_file(base_path($path)) && sha1_file(base_path($path)) === $hash) {
                $removed[] = $path;
            }
        }
        $ran = Schema::hasTable('migrations') ? DB::table('migrations')->pluck('migration')->all() : [];
        $migrations = [];
        foreach (glob($dir.'/database/migrations/*.php') ?: [] as $f) {
            if (! in_array(basename($f, '.php'), $ran, true)) {
                $migrations[] = basename($f, '.php');
            }
        }
        sort($changed);
        sort($added);
        sort($removed);

        $source_only = $sourceOnly;

        return compact('dir', 'version', 'changed', 'added', 'removed', 'kept', 'migrations', 'php', 'source_only');
    }

    /** Pacotes e versões de um composer.lock (ignora o hash do arquivo). */
    private function lockPackages(string $file): string
    {
        $lock = json_decode((string) @file_get_contents($file), true);
        $list = [];
        foreach ((array) ($lock['packages'] ?? []) as $p) {
            $list[] = ($p['name'] ?? '').'@'.($p['version'] ?? '');
        }
        sort($list);

        return implode(',', $list);
    }

    /**
     * Aplica o plano. Em caso de falha, desfaz tudo e lança o erro.
     *
     * @param  array<string, mixed>  $plan
     * @return array<string, mixed> resumo
     */
    public function apply(array $plan, ?callable $log = null): array
    {
        $log ??= fn (string $m) => null;
        $lock = Cache::lock('portal-atualizacao', 1800);
        if (! $lock->get()) {
            throw new RuntimeException('Já existe uma atualização em andamento.');
        }
        sem_limite_de_tempo(0);
        @ignore_user_abort(true);
        aumentar_memoria('1024M');
        $from = $this->currentVersion();
        $to = (string) $plan['version'];
        $stamp = now()->format('Y-m-d_His');
        $codeBackup = $this->directory()."/codigo-antes-de-{$to}-{$stamp}.zip";
        $dbBackup = null;
        $wentDown = false;
        $written = [];
        $batch = 0;
        try {
            // 1. cópias de segurança
            $log('Fazendo backup do banco de dados...');
            if (class_exists(ZipArchive::class)) {
                $dbBackup = app(BackupService::class)->create('banco', ['note' => "Antes de atualizar de {$from} para {$to}"]);
            }
            $log('Guardando cópia dos arquivos que vão mudar...');
            $createdFiles = $plan['added'];
            if (! is_file(base_path(self::MANIFEST))) {
                $createdFiles[] = self::MANIFEST;
            }
            $this->backupCode($codeBackup, array_merge($plan['changed'], $plan['removed']), $createdFiles, $from, $to, $dbBackup);

            // 2. manutenção
            $log('Colocando o site em manutenção...');
            try {
                Artisan::call('down', ['--retry' => 60, '--refresh' => 30]);
                // Se o processo morrer aqui (limite da hospedagem), o agendador tira o site da manutenção depois de 30 min.
                $wentDown = true;
            } catch (Throwable) {
            }

            // 3. arquivos (cada um é gravado ao lado e trocado de uma vez)
            $log('Gravando '.(count($plan['changed']) + count($plan['added'])).' arquivo(s)...');
            foreach (array_merge($plan['changed'], $plan['added']) as $path) {
                $this->put($plan['dir'].'/'.$path, base_path($path));
                $written[] = $path;
            }
            foreach ($plan['removed'] as $path) {
                @unlink(base_path($path));
            }
            $this->writeManifest($plan);
            $this->clearCompiled();

            // 4. banco de dados
            if ($plan['migrations']) {
                $log('Atualizando o banco de dados ('.count($plan['migrations']).' migração(ões))...');
                $this->migrate(['migrate', '--force', '--no-interaction']);
                // guarda o lote das migrações para o "desfazer" poder voltar o banco também
                $batch = (int) DB::table('migrations')->whereIn('migration', $plan['migrations'])->max('batch');
                $this->updateMeta($codeBackup, ['batch' => $batch ?: null]);
            }

            // 5. caches
            $log('Limpando caches...');
            $this->clearCompiled();
            try {
                Artisan::call('optimize:clear');
            } catch (Throwable) {
            }
        } catch (Throwable $e) {
            $log('Falhou: '.$e->getMessage().' — desfazendo...');
            if ($batch > 0) {
                try {
                    $this->migrate(['migrate:rollback', '--batch='.$batch, '--force', '--no-interaction']);
                } catch (Throwable) {
                }
            }
            $this->rollbackCode($codeBackup);
            @unlink($codeBackup); // a cópia só serve para desfazer atualizações que deram certo
            if ($dbBackup && $plan['migrations']) {
                try {
                    $svc = app(BackupService::class);
                    $svc->restore($svc->path($dbBackup), ['safety' => false]);
                } catch (Throwable) {
                }
            }
            $this->clearCompiled();
            if ($wentDown) {
                Artisan::call('up');
            }
            $lock->release();
            $this->history($from, $to, false, $e->getMessage());
            throw new RuntimeException('A atualização não foi aplicada e o sistema voltou a como estava. Motivo: '.$e->getMessage(), 0, $e);
        }
        if ($wentDown) {
            Artisan::call('up');
        }
        $this->cleanup($plan['dir']);
        $lock->release();
        Settings::set(['update.last_backup' => basename($codeBackup), 'update.latest' => $to]);
        Cache::forget('update.check.'.md5($this->repository()));
        $this->history($from, $to, true, count($plan['changed']).' alterado(s), '.count($plan['added']).' novo(s), '.count($plan['removed']).' removido(s)');
        $log("Pronto: versão {$to} instalada.");

        return [
            'from' => $from, 'to' => $to, 'changed' => count($plan['changed']), 'added' => count($plan['added']),
            'removed' => count($plan['removed']), 'kept' => $plan['kept'], 'migrations' => count($plan['migrations']),
            'code_backup' => basename($codeBackup), 'db_backup' => $dbBackup,
        ];
    }

    /** Desfaz a última atualização: devolve os arquivos e o banco de antes. */
    public function undo(string $file): array
    {
        $path = $this->directory().'/'.basename($file);
        if (! preg_match('/^codigo-antes-de-[\w.\-]+\.zip$/', basename($file)) || ! is_file($path)) {
            throw new RuntimeException('Cópia da atualização não encontrada.');
        }
        $zip = new ZipArchive;
        $zip->open($path);
        $meta = json_decode((string) $zip->getFromName('_atualizacao.json'), true) ?: [];
        $zip->close();
        try {
            Artisan::call('down', ['--retry' => 60]);
        } catch (Throwable) {
        }
        try {
            // desfaz as mudanças de estrutura do banco enquanto o código novo ainda está no lugar
            if (! empty($meta['batch'])) {
                try {
                    $this->migrate(['migrate:rollback', '--batch='.(int) $meta['batch'], '--force', '--no-interaction']);
                } catch (Throwable) {
                }
            }
            $this->rollbackCode($path);
            if (! empty($meta['db_backup'])) {
                $svc = app(BackupService::class);
                $svc->restore($svc->path((string) $meta['db_backup']), ['safety' => true]);
            }
            $this->clearCompiled();
            try {
                Artisan::call('optimize:clear');
            } catch (Throwable) {
            }
        } finally {
            Artisan::call('up');
        }
        $this->history((string) ($meta['to'] ?? '?'), (string) ($meta['from'] ?? '?'), true, 'Atualização desfeita');

        return $meta;
    }

    /** @return list<array{file: string, from: string, to: string, created_at: string, size: int}> */
    public function rollbacks(): array
    {
        $out = [];
        foreach (glob($this->directory().'/codigo-antes-de-*.zip') ?: [] as $f) {
            $zip = new ZipArchive;
            if ($zip->open($f) !== true) {
                continue;
            }
            $meta = json_decode((string) $zip->getFromName('_atualizacao.json'), true) ?: [];
            $zip->close();
            $out[] = ['file' => basename($f), 'from' => (string) ($meta['from'] ?? '?'), 'to' => (string) ($meta['to'] ?? '?'), 'created_at' => (string) ($meta['created_at'] ?? ''), 'size' => (int) filesize($f)];
        }
        usort($out, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        return $out;
    }

    /** @return list<array<string, mixed>> */
    public function historyList(): array
    {
        return array_values((array) setting('update.history', []));
    }

    /** Impressão digital de todos os arquivos de uma pasta (usa o manifesto do pacote quando existe). @return array<string, string> */
    public function manifestOf(string $dir): array
    {
        $file = $dir.'/'.self::MANIFEST;
        if (is_file($file) && is_array($m = json_decode((string) file_get_contents($file), true)) && isset($m['files'])) {
            return (array) $m['files'];
        }
        $out = [];
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($dir) + 1));
                if ($rel !== self::MANIFEST) {
                    $out[$rel] = (string) sha1_file($f->getPathname());
                }
            }
        }
        ksort($out);

        return $out;
    }

    /** @return array<string, string> */
    public function installedManifest(): array
    {
        $file = base_path(self::MANIFEST);
        $m = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($m) && isset($m['files']) ? (array) $m['files'] : [];
    }

    public function isProtected(string $path): bool
    {
        foreach (self::PROTECTED as $re) {
            if (preg_match($re, $path)) {
                return true;
            }
        }

        return false;
    }

    /** Apaga pacotes baixados e pastas temporárias antigas (mantém as cópias para desfazer). */
    public function cleanup(?string $dir = null): void
    {
        foreach (glob($this->directory().'/pacote-*', GLOB_ONLYDIR) ?: [] as $d) {
            if ($dir === null || str_starts_with($dir, $d)) {
                $this->rmdir($d);
            }
        }
        foreach (glob($this->directory().'/portal-*.zip') ?: [] as $z) {
            @unlink($z);
        }
        // guarda só as 3 últimas cópias de código
        foreach (array_slice($this->rollbacks(), 3) as $r) {
            @unlink($this->directory().'/'.$r['file']);
        }
    }

    // ------------------------------------------------------------------ internos

    private function github(int $timeout = 20, bool $api = true): PendingRequest
    {
        $req = Http::timeout($timeout)->connectTimeout(10)->withHeaders(array_filter([
            'Accept' => $api ? 'application/vnd.github+json' : null,
            'X-GitHub-Api-Version' => $api ? '2022-11-28' : null,
            'User-Agent' => 'PortalDeNoticias-Atualizador/'.$this->currentVersion(),
        ]));

        // Aborta se a conexão ficar parada (em vez de esperar minutos "carregando") e prefere IPv4,
        // que evita travas em redes e computadores com IPv6 mal configurado.
        $curl = [];
        if (defined('CURLOPT_LOW_SPEED_LIMIT') && defined('CURLOPT_LOW_SPEED_TIME')) {
            $curl[CURLOPT_LOW_SPEED_LIMIT] = 1024;
            $curl[CURLOPT_LOW_SPEED_TIME] = 30;
        }
        $opcoes = ['force_ip_resolve' => 'v4'];
        if ($curl !== []) {
            $opcoes['curl'] = $curl;
        }
        $req = $req->withOptions($opcoes);

        return ($t = $this->token()) ? $req->withToken($t) : $req;
    }

    /** @param list<string> $overwrite @param list<string> $added */
    private function backupCode(string $file, array $overwrite, array $added, string $from, string $to, ?string $dbBackup): void
    {
        $zip = new ZipArchive;
        if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Não foi possível gravar a cópia de segurança em '.$this->directory().'.');
        }
        foreach ($overwrite as $path) {
            if (is_file(base_path($path))) {
                $zip->addFile(base_path($path), 'arquivos/'.$path);
            }
        }
        if (is_file(base_path(self::MANIFEST))) {
            $zip->addFile(base_path(self::MANIFEST), 'arquivos/'.self::MANIFEST);
        }
        $zip->addFromString('_atualizacao.json', json_encode([
            'from' => $from, 'to' => $to, 'created_at' => now()->toIso8601String(), 'added' => $added, 'db_backup' => $dbBackup,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        if (! $zip->close()) {
            throw new RuntimeException('Falha ao gravar a cópia de segurança (espaço em disco?).');
        }
    }

    private function rollbackCode(string $file): void
    {
        $zip = new ZipArchive;
        if (! is_file($file) || $zip->open($file) !== true) {
            return;
        }
        $meta = json_decode((string) $zip->getFromName('_atualizacao.json'), true) ?: [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = (string) $zip->getNameIndex($i);
            if (! str_starts_with($name, 'arquivos/') || str_ends_with($name, '/') || str_contains($name, '..')) {
                continue;
            }
            $rel = substr($name, 9);
            $target = base_path($rel);
            @mkdir(dirname($target), 0755, true);
            $tmp = $target.'.restaurando';
            file_put_contents($tmp, (string) $zip->getFromIndex($i));
            @rename($tmp, $target);
        }
        $zip->close();
        // arquivos que a atualização criou saem
        foreach ((array) ($meta['added'] ?? []) as $rel) {
            if (! $this->isProtected((string) $rel) && ! str_contains((string) $rel, '..')) {
                @unlink(base_path((string) $rel));
            }
        }
    }

    private function put(string $from, string $to): void
    {
        $dir = dirname($to);
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException('Sem permissão para criar a pasta '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $dir).'.');
        }
        $tmp = $to.'.novo-'.Str::lower(Str::random(4));
        if (! @copy($from, $tmp)) {
            throw new RuntimeException('Sem permissão para gravar '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $to).'. Confira as permissões das pastas do sistema.');
        }
        @chmod($tmp, 0644);
        if (! @rename($tmp, $to)) {
            @unlink($tmp);
            throw new RuntimeException('Não foi possível substituir '.str_replace(base_path().DIRECTORY_SEPARATOR, '', $to).'.');
        }
    }

    /**
     * Manifesto da versão instalada (usado na próxima atualização para saber o que saiu).
     *
     * @param  array<string, mixed>  $plan
     */
    private function writeManifest(array $plan): void
    {
        if (is_file($plan['dir'].'/'.self::MANIFEST)) {
            @copy($plan['dir'].'/'.self::MANIFEST, base_path(self::MANIFEST));

            return;
        }
        // código do GitHub: o manifesto antigo (com as bibliotecas) + os arquivos desta versão
        $files = $this->installedManifest();
        foreach ($plan['removed'] as $p) {
            unset($files[$p]);
        }
        foreach (array_merge($plan['changed'], $plan['added']) as $p) {
            $files[$p] = (string) sha1_file(base_path($p));
        }
        ksort($files);
        @file_put_contents(base_path(self::MANIFEST), json_encode(['app' => 'portal-de-noticias', 'version' => $plan['version'], 'created_at' => now()->toIso8601String(), 'files' => $files], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /** @param array<string, mixed> $values */
    private function updateMeta(string $file, array $values): void
    {
        $zip = new ZipArchive;
        if ($zip->open($file) !== true) {
            return;
        }
        $meta = json_decode((string) $zip->getFromName('_atualizacao.json'), true) ?: [];
        $zip->addFromString('_atualizacao.json', json_encode(array_merge($meta, $values), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        $zip->close();
    }

    /**
     * Roda um comando do banco num processo novo (com o código novo); se o servidor não deixa, roda aqui mesmo.
     *
     * @param  list<string>  $args
     */
    private function migrate(array $args): void
    {
        $php = $this->phpCli();
        if ($php && function_exists('proc_open')) {
            $p = @proc_open(array_merge([$php, base_path('artisan')], $args), [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, base_path());
            if (is_resource($p)) {
                $out = stream_get_contents($pipes[1]).stream_get_contents($pipes[2]);
                if (proc_close($p) !== 0) {
                    throw new RuntimeException('Erro ao atualizar o banco: '.Str::limit(trim((string) $out), 400));
                }

                return;
            }
        }
        $params = ['--force' => true];
        foreach (array_slice($args, 1) as $a) {
            if (str_starts_with($a, '--batch=')) {
                $params['--batch'] = (int) substr($a, 8);
            }
        }
        if (Artisan::call($args[0], $params) !== 0) {
            throw new RuntimeException('Erro ao atualizar o banco: '.Str::limit(Artisan::output(), 400));
        }
    }

    private function phpCli(): ?string
    {
        $candidates = [];
        if (PHP_SAPI === 'cli') {
            $candidates[] = PHP_BINARY;
        }
        $candidates[] = PHP_BINDIR.'/php';
        $candidates[] = PHP_BINDIR.'/php'.PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION;
        $candidates[] = '/usr/local/bin/php';
        $candidates[] = '/usr/bin/php';
        foreach ($candidates as $c) {
            if ($c && @is_executable($c) && ! str_contains(basename($c), 'fpm')) {
                return $c;
            }
        }

        return null;
    }

    private function clearCompiled(): void
    {
        foreach (['config.php', 'routes-v7.php', 'events.php', 'packages.php', 'services.php'] as $f) {
            @unlink(base_path('bootstrap/cache/'.$f));
        }
        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    private function history(string $from, string $to, bool $ok, string $detail): void
    {
        $list = $this->historyList();
        array_unshift($list, ['from' => $from, 'to' => $to, 'ok' => $ok, 'detail' => Str::limit($detail, 300), 'at' => now()->toIso8601String(), 'user' => auth()->user()?->name ?? 'linha de comando']);
        try {
            Settings::set(['update.history' => array_slice($list, 0, 30)]);
        } catch (Throwable) {
        }
    }

    private function rmdir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dir, \FilesystemIterator::SKIP_DOTS), \RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) {
            $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname());
        }
        @rmdir($dir);
    }
}
