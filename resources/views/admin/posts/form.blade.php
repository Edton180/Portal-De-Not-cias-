@extends('admin.layouts.app')
@section('title', $post->exists ? 'Editar notícia' : ($post->type->value === 'live' ? 'Nova cobertura ao vivo' : 'Escrever notícia'))
@section('subtitle')
    @if ($post->exists)
        @include('admin.partials.status', ['post' => $post]) · #{{ $post->id }} · por {{ $post->author?->name ?? '—' }} · {{ number_br($post->views) }} leituras
    @else
        Preencha o título, a editoria e o texto. O resto é opcional.
    @endif
@endsection
@section('actions')
    @if ($post->exists)
        <a class="btn btn-ghost" href="{{ route('admin.posts.preview', $post) }}" target="_blank" rel="noopener" data-preview-link>{{ $post->isVisible() ? 'Ver no site ↗' : 'Pré-visualizar ↗' }}</a>
        <button type="button" class="btn btn-ghost" data-live-preview data-url="{{ route('admin.posts.preview.live.existing', $post) }}">Pré-visualizar ao vivo</button>
        <button type="button" class="btn btn-ghost" data-copy="{{ route('post.short', $post->id) }}">Copiar link</button>
        <form method="post" action="{{ route('admin.posts.duplicate', $post) }}">@csrf<button class="btn btn-ghost" type="submit">Duplicar</button></form>
    @else
        <button type="button" class="btn btn-ghost" data-live-preview data-url="{{ route('admin.posts.preview.live') }}">Pré-visualizar ao vivo</button>
    @endif
@endsection
@section('content')
<datalist id="creditos-prontos">@foreach (\App\Support\CreditTag::presets() as $c)<option value="{{ $c }}">@endforeach</datalist>
<form id="post-form" method="post" action="{{ $post->exists ? route('admin.posts.update', $post) : route('admin.posts.store') }}" enctype="multipart/form-data">
    @csrf
    @if ($post->exists) @method('PUT') @endif
    <div class="split">
        <div>
            <div class="card">
                <div class="row">
                    <div class="field"><label>Chapéu <small style="display:inline">(texto curto acima do título)</small></label><input type="text" name="kicker" maxlength="60" value="{{ old('kicker', $post->kicker) }}" placeholder="Ex.: Eleições 2026"></div>
                    <div class="field"><label>Tipo</label>
                        <select name="type">@foreach (\App\Enums\PostType::options() as $k => $l)<option value="{{ $k }}" @selected(old('type', $post->type->value) === $k)>{{ $l }}</option>@endforeach</select>
                    </div>
                </div>
                <div class="field"><label for="title">Título</label><input id="title" class="input-title" type="text" name="title" value="{{ old('title', $post->title) }}" required maxlength="220" data-count="110" placeholder="Título da notícia"></div>
                <div class="field"><label>Linha fina <small style="display:inline">(subtítulo)</small></label><textarea name="subtitle" rows="2" maxlength="400" data-count="200" placeholder="Resumo que aparece abaixo do título">{{ old('subtitle', $post->subtitle) }}</textarea></div>
                <div class="row" style="background:var(--surface-2,#f4f6f8);border-radius:8px;padding:10px 10px 0;margin-bottom:10px">
                    <div class="field"><label>Fonte da linha fina</label><select name="sub_font_family"><option value="">Padrão do site</option>@foreach (config('themes.fonts') as $k => $f)<option value="{{ $k }}" @selected(old('sub_font_family', $post->sub_font_family) === $k)>{{ $f['label'] }}</option>@endforeach</select></div>
                    <div class="field"><label>Tamanho da linha fina</label><select name="sub_font_size"><option value="">Padrão do site</option>@foreach ([16, 17, 18, 19, 20, 22, 24, 26, 28, 30] as $n)<option value="{{ $n }}" @selected((int) old('sub_font_size', $post->sub_font_size) === $n)>{{ $n }} px</option>@endforeach</select></div>
                </div>
                <div class="row" style="background:var(--surface-2,#f4f6f8);border-radius:8px;padding:10px 10px 0;margin-bottom:10px">
                    <div class="field"><label>Fonte do texto desta matéria (Aa)</label><select name="font_family" data-editor-font><option value="">Padrão do site</option>@foreach (config('themes.fonts') as $k => $f)<option value="{{ $k }}" @selected(old('font_family', $post->font_family) === $k)>{{ $f['label'] }}</option>@endforeach</select></div>
                    <div class="field"><label>Tamanho do texto desta matéria</label><select name="font_size" data-editor-size><option value="">Padrão do site</option>@foreach ([15, 16, 17, 18, 19, 20, 21, 22, 24, 26] as $n)<option value="{{ $n }}" @selected((int) old('font_size', $post->font_size) === $n)>{{ $n }} px</option>@endforeach</select></div>
                </div>
                <div class="field"><label>Texto</label><textarea name="body" data-editor data-fonts='@json(collect(config('themes.fonts'))->map(fn ($f) => $f['stack'])->all())' data-font-default="{{ setting('typo.post_font') ?: setting('typo.editor_font') }}" data-size-default="{{ (int) setting('typo.post_size') }}" data-etiq-op="{{ (int) setting('site.etiqueta_opacidade', 100) }}" data-etiq-top="{{ (int) setting('site.etiqueta_texto_opacidade', 100) }}" data-credit-presets='@json(\App\Support\CreditTag::presets())' data-credit-positions='@json(\Illuminate\Support\Arr::except(\App\Support\CreditTag::POSITIONS, ["below"]))' placeholder="Escreva a notícia. Use T2 para intertítulos. Clique numa foto para pôr ou editar o crédito.">{{ old('body', $post->body) }}</textarea></div>

            </div>

            @if ($post->exists && $post->type->value === 'live')
                <div class="card" id="ao-vivo">
                    <div class="card-h"><h2>● Atualizações ao vivo</h2><span class="muted small">Aparecem no topo da matéria; a página do leitor se atualiza sozinha.</span></div>
                    <p class="help">Publique pelo formulário abaixo (ele fica fora do formulário da notícia).</p>
                </div>
            @endif

            <details class="more" @if ($errors->hasAny(['seo_title', 'seo_description', 'source_url'])) open @endif>
                <summary>SEO, fonte e resumo</summary>
                <div class="field" style="margin-top:12px"><label>Título para o Google <small style="display:inline">(opcional)</small></label><input type="text" name="seo_title" maxlength="120" data-count="60" value="{{ old('seo_title', $post->seo_title) }}"></div>
                <div class="field"><label>Descrição para o Google e redes sociais</label><textarea name="seo_description" rows="2" maxlength="300" data-count="160">{{ old('seo_description', $post->seo_description) }}</textarea></div>
                <div class="field"><label>Resumo para listas e newsletter</label><textarea name="excerpt" rows="2" maxlength="600">{{ old('excerpt', $post->excerpt) }}</textarea></div>
                <div class="row">
                    <div class="field"><label>Fonte (nome)</label><input type="text" name="source_name" value="{{ old('source_name', $post->source_name) }}" placeholder="Ex.: Agência de notícias do estado"></div>
                    <div class="field"><label>Fonte (link)</label><input type="url" name="source_url" value="{{ old('source_url', $post->source_url) }}"></div>
                </div>
                <div class="field"><label>Endereço da notícia</label><input type="text" name="slug" value="{{ old('slug', $post->slug) }}" data-slug-from="#title" pattern="[a-z0-9\-]+"><small>Deixe em branco para gerar pelo título. Mudar o endereço de uma notícia publicada não quebra links antigos pelo link curto.</small></div>
            </details>

            @if ($post->exists && $post->revisions->isNotEmpty())
                <details class="more">
                    <summary>Versões anteriores ({{ $post->revisions->count() }})</summary>
                    <p class="help">Cada gravação guarda a versão anterior do título e do texto.</p>
                    <div class="table-wrap" style="margin-top:8px"><table class="t">
                        @foreach ($post->revisions as $rev)
                            <tr><td>{{ $rev->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td><td>{{ $rev->user?->name }}</td><td class="title">{{ \Illuminate\Support\Str::limit($rev->title, 70) }}<small>{{ str_word_count(strip_tags((string) $rev->body)) }} palavras</small></td>
                                <td class="actions"><button class="btn btn-xs btn-ghost" type="submit" form="restore-{{ $rev->id }}" data-confirm-click="Restaurar esta versão? O texto atual vira uma versão guardada.">Restaurar</button></td></tr>
                        @endforeach
                    </table></div>
                </details>
            @endif
        </div>

        <div class="sticky-actions">
            <div class="card">
                <h2>Publicação</h2>
                @if ($canPublish)
                    <div class="field" style="margin-top:12px"><label>Data e hora de publicação</label>
                        <input type="datetime-local" name="published_at" value="{{ old('published_at', $post->published_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i')) }}">
                        <small>Em branco = agora. Data passada = matéria antiga (para migrar o arquivo). Data futura = agendada (entra no ar sozinha).</small>
                    </div>
                    @if ($post->exists && $post->published_at)
                        <div class="field" style="border-top:1px solid var(--bd);padding-top:10px"><label>"Atualizado em"</label>
                            <input type="hidden" name="show_updated" value="0"><label class="check"><input type="checkbox" name="show_updated" value="1" @checked(old('show_updated', $post->show_updated))> Mostrar ao leitor que a matéria foi atualizada</label>
                            <select name="modified_mode">
                                <option value="now" @selected(old('modified_mode') === 'now' || ! old('modified_mode'))>Ao salvar, registrar a atualização agora</option>
                                <option value="keep" @selected(old('modified_mode') === 'keep')>Manter a data de atualização atual{{ $post->modified_at ? ' ('.$post->modified_at->timezone(config('app.timezone'))->format('d/m/Y H:i').')' : ' (nenhuma)' }}</option>
                                <option value="custom" @selected(old('modified_mode') === 'custom')>Usar uma data específica</option>
                            </select>
                            <input type="datetime-local" name="modified_at" data-show-when="modified_mode:custom" style="margin-top:6px" value="{{ old('modified_at', $post->modified_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i')) }}">
                            <small>Desmarque para corrigir uma matéria sem aparecer "Atualizado" (o Google recebe só a data de publicação).</small>
                        </div>
                    @else
                        <input type="hidden" name="show_updated" value="1">
                    @endif
                    <div class="field"><label>Autor</label><select name="user_id">@foreach ($authors as $a)<option value="{{ $a->id }}" @selected(old('user_id', $post->user_id ?? auth()->id()) == $a->id)>{{ $a->name }}</option>@endforeach</select></div>
                @endif
                <div style="display:flex;flex-direction:column;gap:8px">
                    @if ($canPublish)
                        <button class="btn btn-ok" type="submit" name="action" value="publish">{{ $post->isVisible() ? 'Atualizar publicação' : 'Publicar / agendar' }}</button>
                    @else
                        <button class="btn" type="submit" name="action" value="review">Enviar para revisão</button>
                    @endif
                    <button class="btn btn-ghost" type="submit" name="action" value="draft">{{ $post->isVisible() ? 'Tirar do ar (rascunho)' : 'Salvar rascunho' }}</button>
                    <button class="btn btn-ghost" type="submit" name="action" value="draft" data-save-preview>Salvar rascunho e pré-visualizar</button>
                    @if ($canPublish && $post->exists && $post->status->value !== 'archived')
                        <button class="btn btn-ghost" type="submit" name="action" value="archive">Arquivar</button>
                    @endif
                </div>
            </div>

            <div class="card">
                <h2>Editoria e assuntos</h2>
                <div class="field" style="margin-top:12px"><label>Editoria</label>
                    <select name="category_id" required>
                        <option value="">Escolha...</option>
                        @foreach ($categories as $c)
                            <option value="{{ $c->id }}" @selected(old('category_id', $post->category_id) == $c->id)>{{ $c->name }}</option>
                            @foreach ($c->children as $ch)<option value="{{ $ch->id }}" @selected(old('category_id', $post->category_id) == $ch->id)>&nbsp;&nbsp;— {{ $ch->name }}</option>@endforeach
                        @endforeach
                    </select>
                </div>
                <div class="field"><label>Tags</label><input type="text" name="tags" value="{{ old('tags', $post->exists ? $post->tags->pluck('name')->implode(', ') : '') }}" placeholder="eleições, cidade, saúde"><small>Separe por vírgula. Tags novas são criadas sozinhas.</small></div>
                <div class="field"><label>Local</label><input type="text" name="location" value="{{ old('location', $post->location) }}" placeholder="Ex.: Centro, Cidade (UF)"></div>
            </div>

            <div class="card">
                <h2>Imagem de capa</h2>
                <div class="cover-box" style="margin-top:10px">
                    <img id="cover-preview" src="{{ $post->coverUrl('medium') }}" alt="" class="{{ $post->cover_path ? '' : 'hidden' }}">
                    <input type="hidden" name="cover_path" value="">
                    <div style="display:flex;gap:6px;justify-content:center;flex-wrap:wrap">
                        <label class="btn btn-sm btn-ghost" style="margin:0">Enviar imagem<input type="file" name="cover" accept="image/*" data-preview="#cover-preview" hidden></label>
                        <button type="button" class="btn btn-sm btn-ghost" data-pick-cover>Escolher da biblioteca</button>
                    </div>
                    @if ($post->cover_path)<label class="check" style="justify-content:center;margin-top:8px"><input type="checkbox" name="remove_cover" value="1"> Remover capa</label>@endif
                    <small class="hint">Qualquer foto serve: deitada, em pé ou quadrada, de qualquer tamanho e formato (JPG, PNG, WebP, HEIC do iPhone...). Ela aparece inteira, sem cortes, e é otimizada sozinha.</small>
                </div>
                <div class="field" style="margin-top:10px"><label>Legenda</label><input type="text" name="cover_caption" maxlength="300" value="{{ old('cover_caption', $post->cover_caption) }}"></div>
                <div class="field"><label>Crédito da foto</label><input type="text" name="cover_credit" maxlength="150" list="creditos-prontos" value="{{ old('cover_credit', $post->cover_credit) }}" placeholder="Ex.: João Silva / Portal"><small>Escreva do jeito que quiser, por exemplo: "Foto: Agência Brasil" ou "Divulgação".</small></div>
                <div class="field"><label>Onde aparece o crédito</label>
                    @php($pos = (string) old('cover_credit_position', $post->cover_credit_position ? \App\Support\CreditTag::normalize($post->cover_credit_position) : ''))
                    <select name="cover_credit_position"><option value="" @selected($pos === '')>Padrão do site ({{ \App\Support\CreditTag::POSITIONS[\App\Support\CreditTag::default()] }})</option>@foreach (\App\Support\CreditTag::POSITIONS as $code => $rotulo)<option value="{{ $code }}" @selected($pos === $code)>{{ $rotulo }}</option>@endforeach</select>
                    <small>O crédito aparece numa etiqueta em cima da foto, só com o texto que você escrever.</small>
                </div>
                <div class="field">
                    @php($custom = (bool) old('cover_credit_custom', $post->cover_credit_bg || $post->cover_credit_color))
                    <label class="check"><input type="checkbox" name="cover_credit_custom" value="1" @checked($custom) data-credit-custom> Usar cores próprias nesta etiqueta</label>
                    <div style="display:flex;gap:14px;margin-top:6px;flex-wrap:wrap">
                        <label style="margin:0">Cor da etiqueta <input type="color" name="cover_credit_bg" value="{{ old('cover_credit_bg', $post->cover_credit_bg ?: setting('site.etiqueta_fundo', '#000000')) }}"></label>
                        <label style="margin:0">Cor da letra <input type="color" name="cover_credit_color" value="{{ old('cover_credit_color', $post->cover_credit_color ?: setting('site.etiqueta_texto', '#ffffff')) }}"></label>
                        <label style="margin:0">Visibilidade da cor da etiqueta: <output data-range-out>{{ (int) old('cover_credit_opacity', $post->cover_credit_opacity ?? setting('site.etiqueta_opacidade', 100)) }}</output>% <input type="range" min="0" max="100" step="5" name="cover_credit_opacity" value="{{ (int) old('cover_credit_opacity', $post->cover_credit_opacity ?? setting('site.etiqueta_opacidade', 100)) }}" data-range></label>
                        <label style="margin:0">Visibilidade da letra: <output data-range-out>{{ (int) old('cover_credit_text_opacity', $post->cover_credit_text_opacity ?? setting('site.etiqueta_texto_opacidade', 100)) }}</output>% <input type="range" min="0" max="100" step="5" name="cover_credit_text_opacity" value="{{ (int) old('cover_credit_text_opacity', $post->cover_credit_text_opacity ?? setting('site.etiqueta_texto_opacidade', 100)) }}" data-range></label>
                    </div>
                    <small>Sem marcar, vale a cor padrão do site (Configurações › Logo e ícone).</small>
                </div>
                <div class="field"><label>Vídeo principal (no lugar da capa)</label><input type="url" name="video_url" value="{{ old('video_url', $post->video_url) }}" placeholder="Link do YouTube, TikTok, Instagram, Facebook..."><small>Sem foto de capa, a imagem do vídeo vira a capa (YouTube, TikTok e Vimeo).</small></div>
                <div class="field"><label>Ao clicar no vídeo</label>
                    <label class="check" style="margin:0"><input type="radio" name="video_link_out" value="0" @checked(! old('video_link_out', $post->video_link_out))> Tocar aqui no site</label>
                    <label class="check" style="margin:0"><input type="radio" name="video_link_out" value="1" @checked(old('video_link_out', $post->video_link_out))> Abrir na rede social <small>Mostra só a imagem com o botão de play; o clique leva ao vídeo no Instagram, TikTok, YouTube ou Facebook.</small></label>
                </div>
            </div>

            <div class="card">
                <h2>Destaque e opções</h2>
                <div style="margin-top:10px">
                    @if ($canPublish)
                        <label class="check"><input type="checkbox" name="is_headline" value="1" @checked(old('is_headline', $post->is_headline))> Manchete <small>Aparece nas manchetes da página inicial.</small></label>
                        <label class="check"><input type="checkbox" name="is_featured" value="1" @checked(old('is_featured', $post->is_featured))> Destaque <small>Entra no bloco "Destaques".</small></label>
                        <label class="check"><input type="checkbox" name="is_breaking" value="1" @checked(old('is_breaking', $post->isBreakingNow()))> Urgente <small>Faixa "Urgente" no topo de todas as páginas.</small></label>
                        <div class="field" data-show-when="is_breaking:1" style="margin-left:24px"><label>Por quantas horas?</label><input type="number" name="breaking_hours" min="0" max="720" value="{{ old('breaking_hours', 6) }}"><small>0 = até tirar manualmente.</small></div>
                        <label class="check"><input type="checkbox" name="is_sponsored" value="1" @checked(old('is_sponsored', $post->is_sponsored))> Conteúdo patrocinado</label>
                        <div class="field" data-show-when="is_sponsored:1" style="margin-left:24px"><label>Patrocinador</label><input type="text" name="sponsor_name" value="{{ old('sponsor_name', $post->sponsor_name) }}"></div>
                        <div class="field"><label>Card desta matéria na home</label>
                            <select name="card_estilo">
                                <option value="">Padrão do site ({{ setting('ui.card_estilo', 'sobre') === 'separado' ? 'foto em cima e título embaixo' : 'título sobre a foto' }})</option>
                                <option value="sobre" @selected(old('card_estilo', $post->card_estilo) === 'sobre')>Título sobre a foto</option>
                                <option value="separado" @selected(old('card_estilo', $post->card_estilo) === 'separado')>Foto em cima e título embaixo, separados</option>
                            </select></div>
                        <label class="check"><input type="checkbox" name="hide_ads" value="1" @checked(old('hide_ads', $post->hide_ads))> Sem anúncios nesta matéria <small>Para notas de falecimento, tragédias ou patrocinados.</small></label>
                    @endif
                    <label class="check"><input type="checkbox" name="allow_comments" value="1" @checked(old('allow_comments', $post->allow_comments ?? true))> Permitir comentários</label>
                </div>
            </div>
            @if ($post->exists && auth()->user()->can('delete', $post))
                <p style="text-align:center"><button class="link link-danger" type="submit" form="delete-post" data-confirm-click="Enviar esta notícia para a lixeira?">Enviar para a lixeira</button></p>
            @endif
        </div>
    </div>
</form>

@if ($post->exists)
    <form id="delete-post" method="post" action="{{ route('admin.posts.destroy', $post) }}">@csrf @method('DELETE')</form>
    @foreach ($post->revisions as $rev)
        <form id="restore-{{ $rev->id }}" method="post" action="{{ route('admin.posts.revisions.restore', [$post, $rev]) }}">@csrf</form>
    @endforeach
    @if ($post->type->value === 'live')
        <div class="card">
            <h2>Publicar atualização ao vivo</h2>
            <form method="post" action="{{ route('admin.posts.live.store', $post) }}" enctype="multipart/form-data" style="margin-top:12px">
                @csrf
                <div class="row"><div class="field"><label>Título (opcional)</label><input type="text" name="title" maxlength="200"></div><div class="field"><label>Foto (opcional)</label><input type="file" name="image" accept="image/*"></div></div>
                <div class="field"><label>Texto</label><textarea name="body" rows="3" required maxlength="5000" placeholder="O que acabou de acontecer?"></textarea></div>
                <label class="check"><input type="checkbox" name="is_pinned" value="1"> Fixar no topo</label>
                <button class="btn" type="submit">Publicar atualização</button>
            </form>
            @foreach ($post->liveUpdates as $u)
                <div class="live-adm">
                    <time>{{ $u->created_at->timezone(config('app.timezone'))->format('H\hi') }}</time>
                    <div class="grow">@if ($u->is_pinned)<span class="flag flag-gold">Fixado</span>@endif<strong>{{ $u->title }}</strong> {{ $u->body }} <small class="muted">— {{ $u->user?->name }}</small></div>
                    <form method="post" action="{{ route('admin.live.pin', $u) }}">@csrf<button class="btn btn-xs btn-ghost">{{ $u->is_pinned ? 'Desafixar' : 'Fixar' }}</button></form>
                    <form method="post" action="{{ route('admin.live.destroy', $u) }}" data-confirm="Remover esta atualização?">@csrf @method('DELETE')<button class="btn btn-xs btn-danger">Remover</button></form>
                </div>
            @endforeach
        </div>
    @endif
@endif
@include('admin.partials.media-modal')
<div class="modal" data-live-preview-modal hidden>
    <div class="modal-box" style="max-width:1100px;width:96vw">
        <div class="modal-head"><strong>Pré-visualização ao vivo</strong><span class="muted small">Não salva nada — feche e continue escrevendo.</span><button type="button" class="modal-close" data-live-preview-close aria-label="Fechar">×</button></div>
        <div class="modal-body">
            <p class="muted small" data-live-preview-status>Digite para atualizar a prévia…</p>
            <iframe data-live-preview-frame title="Pré-visualização da matéria" style="width:100%;height:70vh;border:1px solid var(--bd);border-radius:8px;background:#fff"></iframe>
        </div>
    </div>
</div>
@endsection

