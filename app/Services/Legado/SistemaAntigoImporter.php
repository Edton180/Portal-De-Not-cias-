<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services\Legado;

use App\Enums\PostStatus;
use App\Enums\Role;
use App\Models\Ad;
use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\Importer;
use App\Services\MediaService;
use App\Support\CreditCleaner;
use App\Support\Embed;
use App\Support\HtmlSanitizer;
use App\Support\Settings;
use App\Support\UrlGuard;
use Closure;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Migra o sistema antigo (PHP próprio) (PHP próprio, tabelas noticias_table, categorias_noticias_table,
 * banners_links_table...) para este portal: editorias, notícias com fotos, créditos e vídeos, banners,
 * equipe e logos.
 *
 * As fotos vêm da pasta do site antigo no mesmo servidor (editor/midia/...), ou, se ela não existir mais,
 * são baixadas do endereço do site antigo. Pode ser rodado de novo: o que já foi importado é pulado.
 */
class SistemaAntigoImporter
{
    /**
     * Onde cada grupo de banners do site antigo entra neste portal, tirado das páginas antigas
     * (index.php, noticia-cuerpo-noticia.php, noticias/regiao/video-cuerpo.php). Ajustável depois em Anúncios.
     */
    public const BANNER_POSITIONS = [
        'DESTAQUE' => 'header_top',          // "Banner Superior": topo de todas as páginas
        'A' => 'home_after_headline',        // bloco depois das primeiras notícias
        'B' => 'home_between_sections',      // ao lado do A, no mesmo bloco
        'C' => 'sidebar_top',                // lateral das listas e da matéria
        'D' => 'sidebar_sticky',             // lateral da página inicial e das regiões
        'E' => 'home_between_sections',      // "Banner Intermedio", largura toda
        'G' => 'sidebar_top',                // lateral da página inicial (página secundária)
        'H' => 'footer_top',                 // "Banner 2 final", antes do rodapé
        'I' => 'list_inside',                // listas: bloco 3
        'J' => 'list_inside',                // listas: bloco 3
        'M' => 'sidebar_sticky',             // matéria: "2º banner lateral"
        'N' => 'article_after',              // matéria: banner depois do texto
        'F' => 'home_between_sections',      // não aparece em nenhuma página: entra desligado
        'K' => 'home_between_sections',      // idem
        'L' => 'home_between_sections',      // idem
        'HS_TOP' => 'header_top',            // página secundária do site antigo (não existe aqui): entra desligado
        'HS_BOTTOM' => 'footer_top',         // idem
    ];

    /** Grupos que o site antigo não mostrava nas páginas de notícias: entram desligados. */
    private const BANNERS_OFF = ['F', 'K', 'L', 'HS_TOP', 'HS_BOTTOM'];

    /** Formatos que o site antigo aceitava nos banners (mp4 = banner em vídeo). */
    private const BANNER_EXT = ['webp', 'gif', 'jpg', 'jpeg', 'png', 'mp4'];

    /** Palavras-chave que o site antigo usava como "sem chapéu". */
    private const NO_KICKER = [''];

    /** O chapéu que repete o nome do próprio site ("Meu Portal", "MEUPORTAL") não informa nada: fica sem chapéu. */
    private function ehNomeDoSite(string $kicker): bool
    {
        $norm = fn (string $t): string => preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($t))) ?? '';

        return $norm($kicker) !== '' && $norm($kicker) === $norm((string) setting('site.name'));
    }

    /** @var array<string, mixed> */
    private array $report = ['categorias' => 0, 'noticias' => 0, 'puladas' => 0, 'fotos' => 0, 'fotos_faltando' => 0, 'banners' => 0, 'usuarios' => 0, 'testes' => 0, 'erros' => []];

    /** @var array<int, int> id antigo da editoria => id novo */
    private array $categories = [];

    /** @var array<int, list<int>> id da notícia antiga => ids das editorias antigas */
    private array $links = [];

    /** @var array<int, string> */
    private array $regions = [];

    /** @var array<string, list<string>> número da notícia => arquivos na pasta antiga */
    private ?array $files = null;

    private ?Closure $log = null;

    /**
     * @param  array{pasta?: ?string, url?: ?string, autor?: ?int, status?: string, atualizar?: bool, sem_fotos?: bool, limite?: ?int, a_partir_de?: ?int}  $options
     */
    public function __construct(private readonly SqlDumpReader $sql, private readonly MediaService $media, private readonly array $options = []) {}

    public function onLog(Closure $log): self
    {
        $this->log = $log;

        return $this;
    }

    /** @return array<string, mixed> */
    public function report(): array
    {
        return $this->report;
    }

    // ------------------------------------------------------------------ editorias

    public function categories(): void
    {
        foreach ($this->sql->rows('categorias_noticias_table') as $row) {
            $name = trim(Str::ucfirst(Str::lower(trim((string) $row['nombre']))));
            $name = $this->fixName($name);
            if ($name === '') {
                continue;
            }
            $slug = Str::slug($name);
            $cat = Category::where('slug', $slug)->first();
            if (! $cat) {
                $cat = Category::create(['name' => $name, 'slug' => $slug, 'position' => (int) Category::max('position') + 1, 'is_active' => true, 'show_in_menu' => false]);
                $this->report['categorias']++;
            }
            $this->categories[(int) $row['id']] = $cat->id;
        }
        // guarda o mapa para redirecionar links antigos (noticias.php?id=N) e usa a faixa preta
        // embaixo da foto, como o "reprodução" do site antigo
        Settings::set(['legado.editorias' => $this->categories, 'site.etiqueta_posicao' => 'band']);
        foreach ($this->sql->rows('categorias_noticias_vinculos_table') as $row) {
            $this->links[(int) $row['id_noticia']][] = (int) $row['id_categoria'];
        }
        foreach ($this->sql->rows('regiao_table') as $row) {
            $name = trim((string) $row['nombre']);
            if ($name !== '' && strtoupper($name) !== 'SR') {
                $this->regions[(int) $row['id']] = $name;
            }
        }
    }

    // ------------------------------------------------------------------ equipe

    /** Só a equipe (perfil 1 no sistema antigo). Leitores cadastrados não são migrados. */
    public function users(): void
    {
        foreach ($this->sql->rows('usuarios') as $row) {
            $email = Str::lower(trim((string) $row['email']));
            if ((int) $row['role'] !== 1 || ! filter_var($email, FILTER_VALIDATE_EMAIL) || User::where('email', $email)->exists()) {
                continue;
            }
            $name = Str::limit(trim((string) $row['fullname']) ?: Str::before($email, '@'), 100, '');
            $slug = Str::slug($name) ?: 'equipe';
            while (User::where('slug', $slug)->exists()) {
                $slug = Str::slug($name).'-'.Str::lower(Str::random(3));
            }
            $user = new User([
                'name' => $name,
                'slug' => $slug,
                'email' => $email,
                'role' => Role::Editor,
                'is_active' => ! (bool) $row['blocked'],
            ]);
            $user->password = Str::random(40);
            $user->save();
            // as senhas do site antigo já são bcrypt: a equipe entra com a mesma senha
            // (gravada direto, sem a conversão do modelo; o Laravel refaz a criptografia no primeiro login)
            $hash = (string) $row['password'];
            if (preg_match('/^\$2[aby]\$\d{2}\$/', $hash)) {
                DB::table('users')->where('id', $user->id)->update(['password' => $hash]);
            }
            $this->report['usuarios']++;
        }
    }

    // ------------------------------------------------------------------ notícias

    public function posts(): void
    {
        if ($this->categories === []) {
            $this->categories();
        }
        $fallback = $this->categories[25] ?? Category::query()->value('id');
        $author = (int) ($this->options['autor'] ?? 0) ?: (int) User::where('role', Role::SuperAdmin)->value('id');
        $from = (int) ($this->options['a_partir_de'] ?? 0);
        $limit = (int) ($this->options['limite'] ?? 0);
        $done = 0;

        foreach ($this->sql->rows('noticias_table') as $row) {
            $id = (int) $row['id'];
            if ($id < $from) {
                continue;
            }
            if ($limit > 0 && $done >= $limit) {
                break;
            }
            $done++;
            try {
                $this->post($row, $fallback, $author);
            } catch (Throwable $e) {
                $this->report['erros'][] = '#'.$id.' '.Str::limit((string) $row['titulo'], 50).': '.Str::limit($e->getMessage(), 160);
            }
            if ($done % 100 === 0) {
                $this->say($done.' notícias lidas (última: #'.$id.')');
            }
        }
    }

    public function count(): int
    {
        $n = 0;
        foreach ($this->sql->rows('noticias_table') as $row) {
            $n++;
        }

        return $n;
    }

    /**
     * Importa até $limit notícias com número maior que $afterId (importação em etapas pelo painel).
     *
     * @return array{last_id: int, processed: int, finished: bool}
     */
    public function step(int $afterId, int $limit): array
    {
        if ($this->categories === []) {
            $this->categories();
        }
        $fallback = $this->categories[25] ?? Category::query()->value('id');
        $author = (int) ($this->options['autor'] ?? 0) ?: (int) User::where('role', Role::SuperAdmin)->value('id');
        $last = $afterId;
        $done = 0;
        foreach ($this->sql->rows('noticias_table') as $row) {
            $id = (int) $row['id'];
            if ($id <= $afterId) {
                continue;
            }
            if ($done >= $limit) {
                return ['last_id' => $last, 'processed' => $done, 'finished' => false];
            }
            try {
                $this->post($row, $fallback, $author);
            } catch (Throwable $e) {
                $this->report['erros'][] = '#'.$id.' '.Str::limit((string) $row['titulo'], 50).': '.Str::limit($e->getMessage(), 160);
            }
            $last = $id;
            $done++;
        }

        return ['last_id' => $last, 'processed' => $done, 'finished' => true];
    }

    /** @param array<string, mixed> $row */
    private function post(array $row, ?int $fallback, int $author): void
    {
        $id = (int) $row['id'];
        $title = trim(html_entity_decode((string) $row['titulo'], ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        if ($title === '') {
            $this->report['puladas']++;

            return;
        }
        if ((int) $row['activa'] !== 1 && self::isTestPost($title)) {
            // matérias de teste que a equipe criou e desativou no site antigo (Teste, Lorem ipsum...)
            $this->report['testes']++;

            return;
        }
        $slug = Str::slug(Str::limit(trim((string) $row['slug']) ?: $title, 190, '')) ?: 'noticia-'.$id;
        $legacy = 'antigo:'.$id;
        $existing = Post::withTrashed()->where('legacy_ref', $legacy)->first();
        if ($existing && ! ($this->options['atualizar'] ?? false)) {
            $this->report['puladas']++;

            return;
        }
        if (! $existing && Post::withTrashed()->where('slug', $slug)->exists()) {
            $slug = Str::limit($slug, 180, '').'-'.$id;
        }

        $cats = array_values(array_filter(array_map(fn ($c) => $this->categories[$c] ?? null, $this->links[$id] ?? [])));
        $categoryId = $cats[0] ?? $fallback;
        $tags = Category::whereIn('id', array_slice($cats, 1))->pluck('name')->all();
        $region = $this->regions[(int) $row['regiao']] ?? null;
        if ($region) {
            $tags[] = $region;
        }

        $published = $this->date((string) $row['fecha']) ?? now();
        if ((int) $row['isSchedule'] === 1 && ($when = $this->date((string) $row['scheduleDate']))) {
            $published = $when;
        }
        $status = (int) $row['activa'] === 1 ? PostStatus::from($this->options['status'] ?? 'published') : PostStatus::Archived;

        $files = $this->filesFor($id);
        $cover = null;
        $coverCredit = $this->credit((string) $row['legenda_pcipal']);
        if (! ($this->options['sem_fotos'] ?? false)) {
            $first = $files['pcipal'][0] ?? null;
            $cover = $first ? $this->store($first, $title, $coverCredit) : null;
        }

        $video = null;
        $main = trim((string) $row['midia_pcipal']);
        if ((int) $row['isVideo'] === 1 && $main !== '') {
            $video = $this->youtube($main);
        }

        if ($video && ! $cover && ! ($this->options['sem_fotos'] ?? false) && ($yt = Embed::youtubeId($video))) {
            // matéria de vídeo: a capa é a miniatura do YouTube, como no site antigo
            $cover = $this->download('https://img.youtube.com/vi/'.$yt.'/hqdefault.jpg', $title, $coverCredit);
        }
        $body = $this->body($row, $files, $title);
        $kicker = trim((string) $row['palabra_clave']);
        $kicker = in_array(Str::upper($kicker), self::NO_KICKER, true) || $this->ehNomeDoSite($kicker) ? null : Str::limit(Str::ucfirst(Str::lower($kicker)), 60, '');

        $post = $existing ?? new Post(['slug' => $slug]);
        $post->fill([
            'type' => $video ? 'video' : 'news',
            'status' => $status,
            'title' => Str::limit($title, 220, ''),
            'subtitle' => trim(strip_tags((string) $row['subtitulo'])) !== '' ? Str::limit(trim(html_entity_decode(strip_tags((string) $row['subtitulo']), ENT_QUOTES | ENT_HTML5, 'UTF-8')), 400, '') : null,
            'kicker' => $kicker,
            'body' => $body,
            'category_id' => $categoryId,
            'user_id' => $this->author((string) $row['autor'], $author),
            'location' => $region,
            'published_at' => $published,
            'video_url' => $video,
            'cover_credit' => $coverCredit,
            'cover_credit_position' => null,
            'reading_time' => Post::readingTime($body),
        ]);
        $post->legacy_ref = $legacy;
        if ($cover) {
            $post->cover_path = $cover;
        }
        $post->created_at = $post->created_at ?? $published;
        $post->timestamps = false;
        $post->updated_at = $published;
        $post->save();
        $post->tags()->sync(Tag::idsFromString(implode(',', array_unique($tags))));
        $existing ? $this->report['puladas']++ : $this->report['noticias']++;
    }

    /**
     * Monta o texto: o site antigo guardava até 6 blocos (texto, foto com legenda, YouTube, Instagram);
     * as matérias mais novas usam o campo "body" com o texto inteiro.
     *
     * @param  array<string, mixed>  $row
     * @param  array<string, list<string>>  $files
     */
    private function body(array $row, array $files, string $title): string
    {
        $html = '';
        $noPhotos = (bool) ($this->options['sem_fotos'] ?? false);
        // fotos extras da foto principal (matéria com várias imagens)
        if (! $noPhotos) {
            foreach (array_slice($files['pcipal'] ?? [], 1) as $file) {
                $html .= $this->figure($file, $title, $this->credit((string) $row['legenda_pcipal']));
            }
        }
        $body = trim((string) ($row['body'] ?? ''));
        if ($body !== '') {
            $html .= $this->rewriteImages($body, $title);
        }
        for ($i = 1; $i <= 6; $i++) {
            if ($i > 1 && ! $noPhotos) {
                foreach ($files[(string) $i] ?? [] as $file) {
                    $html .= $this->figure($file, $title, $this->credit((string) ($row['legenda_'.$i] ?? '')));
                }
            }
            if ($body === '') {
                $html .= $this->rewriteImages((string) ($row['texto_'.$i] ?? ''), $title);
            }
            // banner próprio da matéria (editor/midia/banner/noticias/{id}_banner_img_{i}.webp), com o link do bloco
            $link = trim((string) ($row['link_banner_'.$i] ?? ''));
            if (! $noPhotos && ! $this->youtube($link)) {
                $banner = $this->store('editor/midia/banner/noticias/'.$row['id'].'_banner_img_'.$i.'.webp', 'Publicidade', null, 'anuncios', true);
                if ($banner) {
                    $img = '<img src="'.e($this->bodyUrl($banner)).'" alt="Publicidade">';
                    $html .= '<figure>'.(preg_match('#^https?://#i', $link) ? '<a href="'.e($link).'" target="_blank" rel="sponsored noopener">'.$img.'</a>' : $img).'</figure>';
                }
            }
            foreach (['youtube_'.$i, 'link_banner_'.$i] as $field) {
                $value = trim((string) ($row[$field] ?? ''));
                if ($value !== '' && ($yt = $this->youtube($value))) {
                    $html .= $this->embed($yt);
                }
            }
            foreach (['instagram_'.$i, 'document_'.$i] as $field) {
                $url = $this->socialUrl((string) ($row[$field] ?? ''));
                if ($url) {
                    $html .= $this->embed($url);
                }
            }
        }
        if (! $noPhotos) {
            foreach ($files['outros'] ?? [] as $file) {
                $html .= $this->figure($file, $title, null);
            }
        }

        return HtmlSanitizer::clean($html);
    }

    /** Copia para o portal as imagens que estavam dentro do texto (editor/midia/... e imagens coladas). */
    private function rewriteImages(string $html, string $title): string
    {
        if ($html === '' || ! str_contains($html, '<img')) {
            return $html;
        }

        return (string) preg_replace_callback('/<img\b[^>]*\bsrc=(["\'])(.*?)\1[^>]*>/i', function ($m) use ($title) {
            if ($this->options['sem_fotos'] ?? false) {
                return '';
            }
            $src = html_entity_decode($m[2]);
            $path = null;
            if (str_starts_with($src, 'data:image/')) {
                $data = base64_decode((string) Str::after($src, ','), true);
                if ($data !== false) {
                    $path = $this->storeBytes($data, $title);
                }
            } else {
                $relative = ltrim((string) (parse_url($src, PHP_URL_PATH) ?? ''), '/');
                $path = $relative !== '' ? $this->store($relative, $title, null) : null;
            }

            return $path ? '<img src="'.e($this->bodyUrl($path)).'" alt="'.e($title).'">' : '';
        }, $html);
    }

    private function figure(string $file, string $title, ?string $credit): string
    {
        $path = $this->store($file, $title, $credit);
        if (! $path) {
            return '';
        }

        return '<figure'.($credit ? ' data-credito="'.e($credit).'"' : '').'><img src="'.e($this->bodyUrl($path)).'" alt="'.e($title).'"></figure>';
    }

    private function embed(string $url): string
    {
        return Embed::supports($url) ? '<figure class="embed" data-embed-url="'.e($url).'"></figure>' : '';
    }

    private function youtube(string $value): ?string
    {
        $value = trim($value);
        if (preg_match('/^[A-Za-z0-9_-]{11}$/', $value)) {
            return 'https://www.youtube.com/watch?v='.$value;
        }
        $id = Embed::youtubeId($value);

        return $id ? 'https://www.youtube.com/watch?v='.$id : null;
    }

    private function socialUrl(string $html): ?string
    {
        $html = str_replace(['[ampersan]', '&amp;'], '&', $html);
        if (preg_match('#https?://(?:www\.)?(?:instagram\.com|tiktok\.com|facebook\.com|fb\.watch|x\.com|twitter\.com)/[^\s"\'<>]+#i', $html, $m)) {
            $url = strtok($m[0], '?') ?: $m[0];

            return Embed::supports($url) ? $url : null;
        }

        return null;
    }

    // ------------------------------------------------------------------ banners

    public function banners(): void
    {
        foreach ($this->sql->rows('banners_links_table') as $row) {
            $name = strtoupper(trim((string) $row['nombre']));
            if (! preg_match('/^(.+)_(\d+)$/', $name, $m) || ! isset(self::BANNER_POSITIONS[$m[1]])) {
                continue;
            }
            $adName = 'Site antigo – '.$name;
            if (Ad::where('name', $adName)->exists()) {
                continue;
            }
            // o site antigo grava "A_1.webp" (letra maiúscula) e "destaque_1.webp" (minúscula): no Linux faz diferença
            $original = trim((string) $row['nombre']);
            $names = array_values(array_unique([$original, strtolower($original), strtoupper($original), $m[1] === $original ? $original : strtolower($m[1]).'_'.$m[2]]));
            $file = null;
            foreach ($names as $n) {
                foreach (self::BANNER_EXT as $ext) {
                    $path = $this->store('editor/midia/banner/'.$n.'.'.$ext, $adName, null, 'anuncios', true);
                    if ($path) {
                        $file = [$path, $ext];
                        break 2;
                    }
                }
            }
            if (! $file) {
                continue;
            }
            $link = trim((string) $row['link']);
            Ad::create([
                'name' => $adName,
                'position' => self::BANNER_POSITIONS[$m[1]],
                'type' => $file[1] === 'mp4' ? 'video' : 'image',
                'image_path' => $file[1] === 'mp4' ? null : $file[0],
                'video_path' => $file[1] === 'mp4' ? $file[0] : null,
                'alt' => 'Publicidade',
                'link_url' => preg_match('#^https?://#i', $link) ? $link : null,
                'new_tab' => true,
                'device' => 'all',
                'weight' => 1,
                'is_active' => ! in_array($m[1], self::BANNERS_OFF, true),
            ]);
            $this->report['banners']++;
        }
    }

    // ------------------------------------------------------------------ logos

    /** Logos do site antigo (img/hs-logo.png e img/hs-site.png) viram o logo e o ícone deste portal. */
    public function logos(): void
    {
        $values = [];
        if ($logo = $this->store('img/hs-site.png', 'Logo', null, 'marca')) {
            $values['site.logo'] = $logo;
            $values['site.logo_footer'] = $logo;
        }
        if ($icon = $this->store('img/hs-logo.png', 'Ícone', null, 'marca')) {
            $values['site.favicon'] = $icon;
            $values['site.marca_foto'] = $icon;
            // a conta da redação ("Redação Exemplo") assina com o ícone do portal
            User::whereRaw('lower(name) = ?', [Str::lower(trim((string) setting('site.name')))])->whereNull('avatar_path')->update(['avatar_path' => $icon]);
        }
        if ($values) {
            Settings::set($values);
        }
    }

    // ------------------------------------------------------------------ arquivos

    /**
     * O site antigo guardava cada foto duas vezes com o mesmo nome (o ".webp" e o original ".jpeg"/".png").
     * Sem isto cada arquivo virava uma foto: a capa saía repetida no começo do texto e a galeria saía em pares.
     * Fica um arquivo por nome-base, preferindo o .webp, depois jpg/jpeg, png, gif e avif.
     *
     * @param  list<string>  $names
     * @return list<string>
     */
    private function umaPorFoto(array $names): array
    {
        $ordem = ['webp' => 0, 'jpg' => 1, 'jpeg' => 1, 'png' => 2, 'gif' => 3, 'avif' => 4];
        $melhor = [];
        foreach ($names as $f) {
            $base = strtolower(pathinfo($f, PATHINFO_FILENAME));
            $peso = $ordem[strtolower(pathinfo($f, PATHINFO_EXTENSION))] ?? 9;
            if (! isset($melhor[$base]) || $peso < $melhor[$base][0]) {
                $melhor[$base] = [$peso, $f];
            }
        }

        return array_values(array_map(fn ($m) => $m[1], $melhor));
    }

    /** @return array<string, list<string>> 'pcipal', '2'...'6' e 'outros' => caminhos relativos */
    private function filesFor(int $id): array
    {
        $dir = $this->folder();
        if ($dir !== null) {
            if ($this->files === null) {
                $this->files = [];
                foreach ($dir->list('editor/midia') as $f) {
                    if (preg_match('/^(\d+)_/', $f, $m)) {
                        $this->files[$m[1]][] = $f;
                    }
                }
            }
            $names = $this->files[(string) $id] ?? [];
        } else {
            // sem a pasta antiga: tenta o padrão conhecido no site antigo (foto principal)
            $names = [$id.'_midia_pcipal_img_1.webp'];
        }
        natsort($names);
        $out = [];
        foreach ($this->umaPorFoto($names) as $f) {
            if (preg_match('/^\d+_midia_(pcipal|\d)_img_\d+\.\w+$/i', $f, $m)) {
                $out[strtolower($m[1])][] = 'editor/midia/'.$f;
            } elseif (preg_match('/\.(jpe?g|png|webp|gif|avif)$/i', $f)) {
                $out['outros'][] = 'editor/midia/'.$f;
            }
        }

        return $out;
    }

    /**
     * Endereço da foto dentro do texto. Sem o domínio (/uploads/...): a importação pode rodar no computador ou
     * num endereço de teste, e o texto precisa continuar certo quando o site for para o domínio de verdade.
     */
    private function bodyUrl(string $path): string
    {
        $url = (string) media_url($path, 'large');
        $rel = (string) parse_url($url, PHP_URL_PATH);

        return $rel !== '' ? $rel : $url;
    }

    /** A pasta do site antigo, ou o .zip dele baixado da hospedagem (procura public_html/ etc. sozinha). */
    private function folder(): ?PastaAntiga
    {
        if ($this->pasta === false) {
            $this->pasta = PastaAntiga::open($this->options['pasta'] ?? null, 'editor/midia');
        }

        return $this->pasta;
    }

    private PastaAntiga|false|null $pasta = false;

    /** Copia uma foto do site antigo para a biblioteca do portal. Devolve o caminho em uploads/. */
    private function store(string $relative, string $alt, ?string $credit, string $folder = '', bool $quiet = false): ?string
    {
        $relative = str_replace('\\', '/', ltrim($relative, '/'));
        if ($relative === '' || str_contains($relative, '..')) {
            return null;
        }
        $tmp = null;
        try {
            $local = $this->folder()?->local($relative, $copia);
            if ($copia) {
                $tmp = $local;
            }
            if (! $local) {
                $base = rtrim((string) ($this->options['url'] ?? ''), '/');
                if ($base === '') {
                    $quiet || $this->report['fotos_faltando']++;

                    return null;
                }
                $url = $base.'/'.implode('/', array_map('rawurlencode', explode('/', $relative)));
                $res = UrlGuard::http($url, 30)->get($url);
                if (! $res->successful() || strlen($res->body()) < 100) {
                    $quiet || $this->report['fotos_faltando']++;

                    return null;
                }
                $tmp = tempnam(sys_get_temp_dir(), 'hs');
                file_put_contents($tmp, $res->body());
                $local = $tmp;
            }
            $upload = new UploadedFile($local, basename($relative), null, null, true);
            $media = Str::lower(pathinfo($relative, PATHINFO_EXTENSION)) === 'mp4'
                ? $this->media->storeVideo($upload, null, Str::limit($alt, 250, ''), $credit, $folder ?: 'videos')
                : $this->media->store($upload, null, Str::limit($alt, 250, ''), $credit, $folder);
            $this->report['fotos']++;

            return $media->path;
        } catch (Throwable $e) {
            $quiet || $this->report['fotos_faltando']++;

            return null;
        } finally {
            if ($tmp) {
                @unlink($tmp);
            }
        }
    }

    private function download(string $url, string $alt, ?string $credit): ?string
    {
        try {
            $res = UrlGuard::http($url, 30)->get($url);
            if (! $res->successful() || strlen($res->body()) < 1000) {
                return null;
            }

            return $this->storeBytes($res->body(), $alt, $credit);
        } catch (Throwable) {
            return null;
        }
    }

    private function storeBytes(string $data, string $alt, ?string $credit = null): ?string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'hs');
        try {
            file_put_contents($tmp, $data);
            $media = $this->media->store(new UploadedFile($tmp, 'imagem.jpg', null, null, true), null, Str::limit($alt, 250, ''), $credit);
            $this->report['fotos']++;

            return $media->path;
        } catch (Throwable) {
            return null;
        } finally {
            @unlink($tmp);
        }
    }

    // ------------------------------------------------------------------ apoio

    /** Título de matéria de teste: "Teste", "Matéria teste", "Lorem ipsum", "Teste bugs"... */
    public static function isTestPost(string $title): bool
    {
        $t = Str::lower(Str::ascii(trim($title)));

        return (bool) preg_match('/^(materia |titulo materia |titulo )?(de )?teste\b|\blorem ipsum\b|\bdolor sit amet\b|\bneque porro\b|^teste bugs?$/', $t);
    }

    /** @var array<string, int> nome do autor no site antigo => usuário */
    private array $authors = [];

    /**
     * Cada assinatura do site antigo vira um usuário: primeiro procura a equipe já migrada (pelo nome
     * ou apelido, como "Fede" para Federico); se não existir, cria um Repórter com esse nome.
     * O e-mail fica provisório até um administrador cadastrar o verdadeiro em Usuários e acessos.
     */
    private function author(string $name, int $default): int
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        if ($name === '') {
            return $default;
        }
        $key = Str::lower(Str::ascii($name));
        if (isset($this->authors[$key])) {
            return $this->authors[$key];
        }
        $id = User::where('name', $name)->value('id')
            ?? User::whereRaw('lower(name) = ?', [Str::lower($name)])->value('id')
            ?? (mb_strlen($name) >= 3 ? User::where('name', 'like', $name.'%')->orderBy('id')->value('id') : null);
        if (! $id) {
            $id = Importer::createReporter($name)->id;
            $this->report['usuarios']++;
        }

        return $this->authors[$key] = (int) $id;
    }

    private function credit(string $text): ?string
    {
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');

        // só o nome do crédito: tira rótulos genéricos do site antigo ("Crédito:", "Imagem:")
        $text = (string) CreditCleaner::text($text);

        return $text === '' ? null : Str::limit(Str::ucfirst($text), 150, '');
    }

    private function date(string $value): ?Carbon
    {
        $value = trim($value);
        if ($value === '' || str_starts_with($value, '0000')) {
            return null;
        }
        try {
            return Carbon::parse($value, config('app.timezone'));
        } catch (Throwable) {
            return null;
        }
    }

    /** Corrige nomes de editoria que vieram sem acento ou com espaço sobrando no site antigo. */
    private function fixName(string $name): string
    {
        return match (Str::lower($name)) {
            'musica' => 'Música',
            'tbt' => 'TBT',
            'bbb 23' => 'BBB 23',
            default => $name,
        };
    }

    private function say(string $message): void
    {
        if ($this->log) {
            ($this->log)($message);
        }
    }
}
