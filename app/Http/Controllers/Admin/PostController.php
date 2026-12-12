<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Admin;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Post;
use App\Models\PostRevision;
use App\Models\Tag;
use App\Models\User;
use App\Services\AdService;
use App\Services\ContentRenderer;
use App\Services\EmbedThumbnails;
use App\Services\MediaService;
use App\Services\NewsFeed;
use App\Support\CreditTag;
use App\Support\Embed;
use App\Support\HtmlSanitizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Notícias. Fluxo da redação: o repórter escreve (rascunho) e envia para revisão; o editor revisa,
 * publica na hora ou agenda. Cada gravação guarda uma revisão do texto, que pode ser restaurada.
 */
class PostController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $q = Post::query()->with(['category', 'author'])->withCount(['comments as pending_comments' => fn ($c) => $c->where('status', 'pending')]);

        if (! $user->hasPermission('posts.edit_all')) {
            $q->where('user_id', $user->id);
        }
        if ($term = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('title', 'like', "%{$term}%")->orWhere('kicker', 'like', "%{$term}%")->orWhere('id', (int) $term));
        }
        $status = (string) $request->query('status');
        if ($status === 'scheduled') {
            $q->where('status', PostStatus::Published->value)->where('published_at', '>', now());
        } elseif ($status === 'trash') {
            $q->onlyTrashed();
        } elseif ($status !== '' && PostStatus::tryFrom($status)) {
            $q->where('status', $status);
        }
        if ($cat = (int) $request->query('categoria')) {
            $q->where('category_id', $cat);
        }
        if ($type = PostType::tryFrom((string) $request->query('tipo'))) {
            $q->where('type', $type->value);
        }
        if ($source = (int) $request->query('fonte')) {
            $q->where('import_source_id', $source);
        }
        if ($author = (int) $request->query('autor')) {
            $q->where('user_id', $author);
        }
        if ($request->query('destaque') === 'manchete') {
            $q->where('is_headline', true);
        }

        $base = fn () => $user->hasPermission('posts.edit_all') ? Post::query() : Post::where('user_id', $user->id);

        return view('admin.posts.index', [
            'posts' => $q->orderByRaw('COALESCE(published_at, updated_at) DESC')->paginate(25)->withQueryString(),
            'categories' => Category::orderBy('name')->get(['id', 'name', 'parent_id']),
            'authors' => User::orderBy('name')->get(['id', 'name']),
            'counts' => [
                '' => $base()->count(),
                'published' => $base()->published()->count(),
                'scheduled' => $base()->where('status', 'published')->where('published_at', '>', now())->count(),
                'review' => $base()->where('status', 'review')->count(),
                'draft' => $base()->where('status', 'draft')->count(),
                'archived' => $base()->where('status', 'archived')->count(),
                'trash' => $base()->onlyTrashed()->count(),
            ],
        ]);
    }

    public function create(Request $request): View
    {
        $post = new Post([
            'type' => PostType::tryFrom((string) $request->query('tipo'))?->value ?? ($request->user()->role->value === 'columnist' ? 'opinion' : 'news'),
            'status' => PostStatus::Draft->value,
            'allow_comments' => true,
        ]);

        return $this->form($post);
    }

    public function store(Request $request, MediaService $media): RedirectResponse
    {
        $post = new Post(['user_id' => $request->user()->id]);

        return $this->save($request, $post, $media);
    }

    public function edit(Post $post): View
    {
        $this->authorize('update', $post);

        return $this->form($post->load(['tags', 'revisions.user', 'liveUpdates.user']));
    }

    public function update(Request $request, Post $post, MediaService $media): RedirectResponse
    {
        $this->authorize('update', $post);

        return $this->save($request, $post, $media);
    }

    /**
     * Prévia salva (Passo A): entrada própria do painel, que só redireciona
     * para a página pública da matéria. O acesso continua sendo decidido
     * em Site\PostController@find() (logado + PostPolicy@update, senão 404).
     */
    public function preview(Post $post): RedirectResponse
    {
        $this->authorize('update', $post);

        return redirect()->to($post->url());
    }

    /**
     * Prévia ao vivo (Passo B): renderiza a matéria com os dados do formulário,
     * sem salvar nada. Usa a mesma view do site (site.post) e o mesmo
     * ContentRenderer da página pública, com anúncios desligados e sem contar
     * leitura. Nunca grava no banco, não cria revisão nem log de atividade.
     */
    public function renderPreview(Request $request, AdService $ads, ContentRenderer $renderer, NewsFeed $feed): Response
    {
        $user = $request->user();
        // A rota de matéria nova não tem {post}: não deixar o container injetar um Post vazio.
        $post = $request->route('post');
        if ($post !== null && ! $post instanceof Post) {
            $post = Post::findOrFail($post);
        }
        if ($post) {
            $this->authorize('update', $post);
        } else {
            abort_unless($user->hasPermission('posts.create'), 403);
        }

        $data = $this->previewData($request);
        $preview = $this->buildPreviewPost($request, $post, $data);

        $ads->disableForPage();

        $html = view('site.post', [
            'post' => $preview,
            'body' => $renderer->render($preview, null),
            'related' => collect(),
            'comments' => collect(),
            'liveUpdates' => collect(),
            'mostRead' => $feed->mostRead(5),
            'isPreview' => true,
        ])->render();

        return response($html)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Validação da prévia ao vivo: os mesmos limites do save(), mas sem
     * exigir título, editoria ou ação — quem está digitando ainda não
     * terminou de preencher. O corpo passa pela mesma sanitização.
     */
    private function previewData(Request $request): array
    {
        return $request->validate([
            'type' => ['nullable', Rule::enum(PostType::class)],
            'title' => ['nullable', 'string', 'max:220'],
            'subtitle' => ['nullable', 'string', 'max:400'],
            'kicker' => ['nullable', 'string', 'max:60'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9\-]+$/'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'body' => ['nullable', 'string', 'max:2000000'],
            'excerpt' => ['nullable', 'string', 'max:600'],
            'tags' => ['nullable', 'string', 'max:500'],
            'cover_path' => ['nullable', 'string', 'max:255'],
            'remove_cover' => ['nullable', 'boolean'],
            'cover_caption' => ['nullable', 'string', 'max:300'],
            'cover_credit' => ['nullable', 'string', 'max:150'],
            'cover_credit_position' => ['nullable', 'in:'.implode(',', array_keys(CreditTag::POSITIONS)).',left,right'],
            'cover_credit_bg' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cover_credit_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cover_credit_custom' => ['nullable', 'boolean'],
            'cover_credit_opacity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'cover_credit_text_opacity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'card_estilo' => ['nullable', 'in:sobre,separado'],
            'font_family' => ['nullable', 'in:'.implode(',', array_keys(config('themes.fonts')))],
            'font_size' => ['nullable', 'integer', 'min:14', 'max:28'],
            'sub_font_family' => ['nullable', 'in:'.implode(',', array_keys(config('themes.fonts')))],
            'sub_font_size' => ['nullable', 'integer', 'min:14', 'max:36'],
            'video_url' => ['nullable', 'string', 'max:255'],
            'video_link_out' => ['nullable', 'boolean'],
            'location' => ['nullable', 'string', 'max:120'],
            'source_name' => ['nullable', 'string', 'max:150'],
            'source_url' => ['nullable', 'string', 'max:1000'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'sponsor_name' => ['nullable', 'string', 'max:150'],
            'published_at' => ['nullable', 'date'],
            'breaking_hours' => ['nullable', 'integer', 'min:0', 'max:720'],
            'user_id' => ['nullable', 'exists:users,id'],
        ]);
    }

    /**
     * Monta a matéria da prévia sem persistir: parte do rascunho salvo
     * (quando existe) ou de uma matéria nova em branco, e aplica os dados
     * do formulário com a mesma sanitização do save().
     */
    private function buildPreviewPost(Request $request, ?Post $post, array $data): Post
    {
        $user = $request->user();
        $canPublish = $user->hasPermission('posts.publish');

        $preview = $post ? $post->replicate() : new Post([
            'type' => PostType::tryFrom((string) ($data['type'] ?? ''))?->value ?? ($user->role->value === 'columnist' ? 'opinion' : 'news'),
            'status' => PostStatus::Draft->value,
            'allow_comments' => true,
            'user_id' => $user->id,
        ]);
        if ($post) {
            $preview->id = $post->id; // só para montar links (voltar a editar); não é salvo
        }

        $body = app(EmbedThumbnails::class)->fill(HtmlSanitizer::clean($data['body'] ?? ''));
        $preview->fill([
            'type' => PostType::tryFrom((string) ($data['type'] ?? ''))?->value ?? $preview->type->value,
            'title' => trim((string) ($data['title'] ?? $preview->title ?? '')),
            'subtitle' => $data['subtitle'] ?? null,
            'kicker' => $data['kicker'] ?? null,
            'category_id' => $data['category_id'] ?? $preview->category_id,
            'body' => $body,
            'excerpt' => $data['excerpt'] ?? null,
            'cover_caption' => $data['cover_caption'] ?? null,
            'cover_credit' => $data['cover_credit'] ?? null,
            'cover_credit_position' => ! empty($data['cover_credit_position']) ? CreditTag::normalize($data['cover_credit_position'], CreditTag::default()) : null,
            'cover_credit_bg' => $request->boolean('cover_credit_custom') ? ($data['cover_credit_bg'] ?? null) : null,
            'cover_credit_color' => $request->boolean('cover_credit_custom') ? ($data['cover_credit_color'] ?? null) : null,
            'cover_credit_opacity' => $this->opacidadeDaEtiqueta($data['cover_credit_opacity'] ?? null, 'site.etiqueta_opacidade'),
            'cover_credit_text_opacity' => $this->opacidadeDaEtiqueta($data['cover_credit_text_opacity'] ?? null, 'site.etiqueta_texto_opacidade'),
            'font_family' => ($data['font_family'] ?? null) ?: null,
            'font_size' => ($data['font_size'] ?? null) ?: null,
            'sub_font_family' => ($data['sub_font_family'] ?? null) ?: null,
            'sub_font_size' => ($data['sub_font_size'] ?? null) ?: null,
            'video_url' => ($data['video_url'] ?? null) && Embed::supports($data['video_url']) ? $data['video_url'] : null,
            'video_link_out' => $request->boolean('video_link_out'),
            'location' => $data['location'] ?? null,
            'source_name' => $data['source_name'] ?? null,
            'source_url' => $data['source_url'] ?? null,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'allow_comments' => $request->boolean('allow_comments', true),
            'reading_time' => Post::readingTime($body),
        ]);
        $preview->slug = Post::uniqueSlug(($data['slug'] ?? null) ?: ($preview->title ?: 'notícia'), $post?->id);

        // destaque, urgente, patrocínio, anúncios e autor: só quem publica decide
        if ($canPublish) {
            $preview->fill([
                'is_headline' => $request->boolean('is_headline'),
                'is_featured' => $request->boolean('is_featured'),
                'is_breaking' => $request->boolean('is_breaking'),
                'is_sponsored' => $request->boolean('is_sponsored'),
                'sponsor_name' => $data['sponsor_name'] ?? null,
                'hide_ads' => $request->boolean('hide_ads'),
                'card_estilo' => $data['card_estilo'] ?? null,
            ]);
            $hours = (int) ($data['breaking_hours'] ?? 0);
            $preview->breaking_until = $preview->is_breaking && $hours > 0 ? now()->addHours($hours) : null;
            if (! empty($data['user_id'])) {
                $preview->user_id = (int) $data['user_id'];
            }
        }

        if ($request->boolean('remove_cover')) {
            $preview->cover_path = null;
        } elseif (! empty($data['cover_path']) && is_file(public_path('uploads/'.ltrim($data['cover_path'], '/'))) && ! str_contains($data['cover_path'], '..')) {
            $preview->cover_path = ltrim($data['cover_path'], '/');
        }
        // matéria de vídeo sem foto de capa: usa a imagem do vídeo
        if (! $preview->cover_path && $preview->video_url) {
            $preview->cover_path = app(EmbedThumbnails::class)->thumbFor($preview->video_url);
        }

        if (! empty($data['published_at'])) {
            $preview->published_at = Carbon::parse($data['published_at'], config('app.timezone'));
        } elseif (! $preview->published_at) {
            $preview->published_at = now();
        }
        $preview->show_updated = $request->boolean('show_updated', true);

        $preview->setRelation('category', $preview->category_id ? Category::find($preview->category_id) : null);
        $preview->setRelation('author', User::find($preview->user_id) ?? $user);
        $preview->setRelation('tags', collect(array_filter(array_map('trim', explode(',', (string) ($data['tags'] ?? '')))))
            ->map(fn (string $name) => new Tag(['name' => mb_substr($name, 0, 60), 'slug' => Str::slug($name)]))
            ->values());

        return $preview;
    }

    public function destroy(Request $request, Post $post): RedirectResponse
    {
        $this->authorize('delete', $post);
        $post->delete();
        ActivityLog::record('delete', 'Enviou para a lixeira: '.$post->title, $post);
        $this->flush();

        return redirect()->route('admin.posts.index')->with('success', 'Notícia enviada para a lixeira.');
    }

    public function duplicate(Post $post): RedirectResponse
    {
        $this->authorize('update', $post);
        $copy = $post->replicate(['views', 'slug', 'published_at']);
        $copy->title = $post->title.' (cópia)';
        $copy->slug = Post::uniqueSlug($copy->title);
        $copy->status = PostStatus::Draft;
        $copy->user_id = auth()->id();
        $copy->is_headline = $copy->is_breaking = false;
        $copy->save();
        $copy->tags()->sync($post->tags->pluck('id'));

        return redirect()->route('admin.posts.edit', $copy)->with('success', 'Cópia criada como rascunho.');
    }

    public function restoreRevision(Post $post, PostRevision $revision): RedirectResponse
    {
        $this->authorize('update', $post);
        abort_unless($revision->post_id === $post->id, 404);
        $this->snapshot($post);
        $post->update(['title' => $revision->title, 'subtitle' => $revision->subtitle, 'body' => $revision->body]);
        ActivityLog::record('update', 'Restaurou uma versão de: '.$post->title, $post);

        return back()->with('success', 'Versão de '.$revision->created_at->format('d/m/Y H:i').' restaurada.');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer'], 'action' => ['required', 'in:publish,draft,archive,delete,restore,force,headline,unheadline,unbreaking']]);
        $user = $request->user();
        $posts = Post::withTrashed()->whereIn('id', $data['ids'])->get();
        $done = 0;
        foreach ($posts as $post) {
            $needs = match ($data['action']) {
                'publish', 'archive', 'headline', 'unheadline', 'unbreaking' => $user->hasPermission('posts.publish'),
                'delete', 'restore', 'force' => $user->can('delete', $post),
                default => $user->can('update', $post),
            };
            if (! $needs) {
                continue;
            }
            match ($data['action']) {
                'publish' => $post->update(['status' => PostStatus::Published, 'published_at' => $post->published_at ?? now(), 'editor_id' => $user->id]),
                'draft' => $post->update(['status' => PostStatus::Draft]),
                'archive' => $post->update(['status' => PostStatus::Archived]),
                'delete' => $post->delete(),
                'restore' => $post->restore(),
                'force' => $user->hasPermission('posts.delete') ? $post->forceDelete() : null,
                'headline' => $post->update(['is_headline' => true]),
                'unheadline' => $post->update(['is_headline' => false]),
                'unbreaking' => $post->update(['is_breaking' => false]),
            };
            $done++;
        }
        ActivityLog::record('bulk', "Ação em lote ({$data['action']}) em {$done} notícia(s)");
        $this->flush();

        return back()->with('success', "{$done} notícia(s) atualizada(s).");
    }

    private function form(Post $post): View
    {
        return view('admin.posts.form', [
            'post' => $post,
            'categories' => Category::with('children')->whereNull('parent_id')->orderBy('position')->get(),
            'authors' => User::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'canPublish' => auth()->user()->hasPermission('posts.publish'),
        ]);
    }

    private function save(Request $request, Post $post, MediaService $media): RedirectResponse
    {
        $user = $request->user();
        $canPublish = $user->hasPermission('posts.publish');

        $data = $request->validate([
            'type' => ['required', Rule::enum(PostType::class)],
            'title' => ['required', 'string', 'max:220'],
            'subtitle' => ['nullable', 'string', 'max:400'],
            'kicker' => ['nullable', 'string', 'max:60'],
            'slug' => ['nullable', 'string', 'max:200', 'regex:/^[a-z0-9\-]+$/'],
            'category_id' => ['required', 'exists:categories,id'],
            'body' => ['nullable', 'string', 'max:2000000'],
            'excerpt' => ['nullable', 'string', 'max:600'],
            'tags' => ['nullable', 'string', 'max:500'],
            'cover' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
            'cover_path' => ['nullable', 'string', 'max:255'],
            'remove_cover' => ['nullable', 'boolean'],
            'cover_caption' => ['nullable', 'string', 'max:300'],
            'cover_credit' => ['nullable', 'string', 'max:150'],
            'cover_credit_position' => ['nullable', 'in:'.implode(',', array_keys(CreditTag::POSITIONS)).',left,right'],
            'cover_credit_bg' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cover_credit_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'cover_credit_custom' => ['nullable', 'boolean'],
            'cover_credit_opacity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'cover_credit_text_opacity' => ['nullable', 'integer', 'min:0', 'max:100'],
            'card_estilo' => ['nullable', 'in:sobre,separado'],
            'font_family' => ['nullable', 'in:'.implode(',', array_keys(config('themes.fonts')))],
            'font_size' => ['nullable', 'integer', 'min:14', 'max:28'],
            'sub_font_family' => ['nullable', 'in:'.implode(',', array_keys(config('themes.fonts')))],
            'sub_font_size' => ['nullable', 'integer', 'min:14', 'max:36'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'video_link_out' => ['nullable', 'boolean'],
            'location' => ['nullable', 'string', 'max:120'],
            'source_name' => ['nullable', 'string', 'max:150'],
            'source_url' => ['nullable', 'url', 'max:1000'],
            'seo_title' => ['nullable', 'string', 'max:120'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'sponsor_name' => ['nullable', 'string', 'max:150'],
            'published_at' => ['nullable', 'date'],
            'modified_mode' => ['nullable', 'in:now,keep,custom'],
            'modified_at' => ['nullable', 'required_if:modified_mode,custom', 'date'],
            'breaking_hours' => ['nullable', 'integer', 'min:0', 'max:720'],
            'user_id' => ['nullable', 'exists:users,id'],
            'action' => ['required', 'in:draft,review,publish,archive'],
        ], [], ['title' => 'título', 'category_id' => 'editoria', 'cover' => 'imagem de capa', 'video_url' => 'link do vídeo']);

        if ($data['video_url'] ?? null) {
            if (! Embed::supports($data['video_url'])) {
                return back()->withInput()->withErrors(['video_url' => 'Use um link do YouTube, Vimeo, TikTok, Instagram, Facebook ou X.']);
            }
        }

        $action = $data['action'];
        if (! $canPublish && in_array($action, ['publish', 'archive'], true)) {
            $action = 'review';
        }

        $isNew = ! $post->exists;
        if (! $isNew && ($post->isDirty() || $post->title !== $data['title'] || $post->body !== ($data['body'] ?? null))) {
            $this->snapshot($post);
        }

        $body = app(EmbedThumbnails::class)->fill(HtmlSanitizer::clean($data['body'] ?? ''));
        $post->fill([
            'type' => $data['type'],
            'title' => trim($data['title']),
            'subtitle' => $data['subtitle'] ?? null,
            'kicker' => $data['kicker'] ?? null,
            'category_id' => $data['category_id'],
            'body' => $body,
            'excerpt' => $data['excerpt'] ?? null,
            'cover_caption' => $data['cover_caption'] ?? null,
            'cover_credit' => $data['cover_credit'] ?? null,
            'cover_credit_position' => ! empty($data['cover_credit_position']) ? CreditTag::normalize($data['cover_credit_position'], CreditTag::default()) : null,
            'cover_credit_bg' => $request->boolean('cover_credit_custom') ? ($data['cover_credit_bg'] ?? null) : null,
            'cover_credit_color' => $request->boolean('cover_credit_custom') ? ($data['cover_credit_color'] ?? null) : null,
            'cover_credit_opacity' => $this->opacidadeDaEtiqueta($data['cover_credit_opacity'] ?? null, 'site.etiqueta_opacidade'),
            'cover_credit_text_opacity' => $this->opacidadeDaEtiqueta($data['cover_credit_text_opacity'] ?? null, 'site.etiqueta_texto_opacidade'),
            'font_family' => ($data['font_family'] ?? null) ?: null,
            'font_size' => ($data['font_size'] ?? null) ?: null,
            'sub_font_family' => ($data['sub_font_family'] ?? null) ?: null,
            'sub_font_size' => ($data['sub_font_size'] ?? null) ?: null,
            'video_url' => $data['video_url'] ?? null,
            'video_link_out' => $request->boolean('video_link_out'),
            'location' => $data['location'] ?? null,
            'source_name' => $data['source_name'] ?? null,
            'source_url' => $data['source_url'] ?? null,
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'allow_comments' => $request->boolean('allow_comments'),
            'reading_time' => Post::readingTime($body),
        ]);
        $post->slug = Post::uniqueSlug(($data['slug'] ?? null) ?: $data['title'], $post->id);

        // destaque, urgente, patrocínio, anúncios e autor: só quem publica decide
        if ($canPublish) {
            $post->fill([
                'is_headline' => $request->boolean('is_headline'),
                'is_featured' => $request->boolean('is_featured'),
                'is_breaking' => $request->boolean('is_breaking'),
                'is_sponsored' => $request->boolean('is_sponsored'),
                'sponsor_name' => $data['sponsor_name'] ?? null,
                'hide_ads' => $request->boolean('hide_ads'),
                'card_estilo' => $data['card_estilo'] ?? null,
            ]);
            $hours = (int) ($data['breaking_hours'] ?? 0);
            $post->breaking_until = $post->is_breaking && $hours > 0 ? now()->addHours($hours) : null;
            if (! empty($data['user_id'])) {
                $post->user_id = (int) $data['user_id'];
            }
        }

        if ($request->boolean('remove_cover')) {
            $post->cover_path = null;
        }
        if ($request->hasFile('cover')) {
            try {
                $post->cover_path = $media->store($request->file('cover'), $user, $data['title'], $data['cover_credit'] ?? null)->path;
            } catch (\RuntimeException $e) {
                return back()->withInput()->withErrors(['cover' => $e->getMessage()]);
            }
        } elseif (! empty($data['cover_path']) && is_file(public_path('uploads/'.ltrim($data['cover_path'], '/'))) && ! str_contains($data['cover_path'], '..')) {
            $post->cover_path = ltrim($data['cover_path'], '/');
        }

        // matéria de vídeo sem foto de capa: usa a imagem do vídeo (YouTube, TikTok, Vimeo)
        if (! $post->cover_path && $post->video_url) {
            $post->cover_path = app(EmbedThumbnails::class)->thumbFor($post->video_url);
        }

        $when = ! empty($data['published_at']) ? Carbon::parse($data['published_at'], config('app.timezone')) : null;
        switch ($action) {
            case 'publish':
                $post->status = PostStatus::Published;
                $post->published_at = $when ?? ($post->published_at && $post->getOriginal('status') === PostStatus::Published ? $post->published_at : now());
                $post->editor_id = $user->id;
                break;
            case 'archive':
                $post->status = PostStatus::Archived;
                break;
            case 'review':
                $post->status = PostStatus::Review;
                break;
            default:
                $post->status = PostStatus::Draft;
        }

        // "Atualizado em": mostrar ou não, e com qual data (útil ao migrar matérias antigas sem marcar edição)
        if ($canPublish || $isNew) {
            $post->show_updated = $request->boolean('show_updated', true);
            match ($data['modified_mode'] ?? ($isNew ? 'keep' : 'now')) {
                'custom' => $post->modified_at = Carbon::parse($data['modified_at'], config('app.timezone')),
                'now' => $post->modified_at = ($post->getOriginal('status') === PostStatus::Published && ! $isNew) ? now() : $post->modified_at,
                default => null,
            };
        }

        $post->save();
        $post->tags()->sync(Tag::idsFromString($data['tags'] ?? ''));

        $verb = match ($action) {
            'publish' => $post->isScheduled() ? 'Agendou' : ($isNew ? 'Publicou' : 'Atualizou'),
            'review' => 'Enviou para revisão',
            'archive' => 'Arquivou',
            default => 'Salvou rascunho de',
        };
        ActivityLog::record($action, $verb.': '.$post->title, $post);
        $this->flush();

        $message = match (true) {
            $action === 'publish' && $post->isScheduled() => 'Notícia agendada para '.$post->published_at->timezone(config('app.timezone'))->format('d/m/Y \à\s H:i').'.',
            $action === 'publish' => 'Notícia publicada.',
            $action === 'review' => 'Enviada para revisão. Um editor vai revisar e publicar.',
            $action === 'archive' => 'Notícia arquivada (saiu do site).',
            default => 'Rascunho salvo.',
        };

        return redirect()->route('admin.posts.edit', $post)->with('success', $message);
    }

    private function snapshot(Post $post): void
    {
        $original = $post->getOriginal();
        PostRevision::create([
            'post_id' => $post->id,
            'user_id' => auth()->id(),
            'title' => (string) ($original['title'] ?? $post->title),
            'subtitle' => $original['subtitle'] ?? $post->subtitle,
            'body' => $original['body'] ?? $post->body,
        ]);
        // guarda as 30 versões mais recentes
        $keep = PostRevision::where('post_id', $post->id)->latest('id')->limit(30)->pluck('id');
        PostRevision::where('post_id', $post->id)->whereNotIn('id', $keep)->delete();
    }

    private function flush(): void
    {
        foreach ([5, 6, 20] as $n) {
            foreach ([1, 3, 7, 15, 30] as $d) {
                Cache::forget("most_read.$d.$n");
            }
        }
    }

    /** Só guarda a visibilidade da etiqueta quando é diferente do padrão do site (assim mudar o padrão vale para quem não escolheu). */
    private function opacidadeDaEtiqueta(mixed $valor, string $chave): ?int
    {
        if ($valor === null || $valor === '' || (int) $valor === (int) setting($chave, 100)) {
            return null;
        }

        return max(0, min(100, (int) $valor));
    }
}
