@extends('admin.layouts.app')
@section('title', $ad->exists ? 'Editar anúncio' : 'Novo anúncio')
@section('subtitle', 'Escolha onde o anúncio aparece e de que tipo ele é. Os campos mudam conforme o tipo.')
@section('content')
<form method="post" action="{{ $ad->exists ? route('admin.ads.update', $ad) : route('admin.ads.store') }}" enctype="multipart/form-data">
    @csrf @if ($ad->exists) @method('PUT') @endif
    <div class="split">
        <div>
            <div class="card">
                <div class="row">
                    <div class="field"><label>Nome interno</label><input type="text" name="name" value="{{ old('name', $ad->name) }}" required maxlength="150" placeholder="Ex.: Loja X - topo - dezembro"></div>
                    <div class="field"><label>Anunciante</label><select name="advertiser_id"><option value="">Nenhum / próprio</option>@foreach ($advertisers as $a)<option value="{{ $a->id }}" @selected(old('advertiser_id', $ad->advertiser_id) == $a->id)>{{ $a->name }}</option>@endforeach</select><small><a href="{{ route('admin.advertisers.create') }}">cadastrar anunciante</a></small></div>
                </div>
                <div class="row">
                    <div class="field"><label>Posição no site</label>
                        <select name="position">@foreach (config('ads.positions') as $k => $p)<option value="{{ $k }}" @selected(old('position', $ad->position) === $k)>{{ $p['label'] }}</option>@endforeach</select>
                        <small>Tamanhos sugeridos: @foreach (config('ads.positions') as $k => $p)<span data-show-when="position:{{ $k }}">{{ $p['sizes'] }}</span>@endforeach</small>
                    </div>
                    <div class="field"><label>Tipo</label><select name="type">@foreach (config('ads.types') as $k => $l)@if ($k !== 'html' || auth()->user()->hasPermission('system.manage') || $ad->type === 'html')<option value="{{ $k }}" @selected(old('type', $ad->type) === $k)>{{ $l }}</option>@endif @endforeach</select></div>
                </div>
            </div>

            <div class="card" data-show-when="type:image">
                <h2>Pré-visualização</h2>
                <p class="help">Mostra como o banner vai aparecer no computador e no celular, já no tamanho padrão do AdSense. Ao escolher uma imagem, a prévia muda na hora. Se o tamanho não agradou, troque a imagem por uma de outra proporção.</p>
                <div class="ad-prev" data-ad-prev data-ligado="{{ (bool) setting('ads.padrao_adsense', true) ? 1 : 0 }}"
                     data-tamanhos="{{ json_encode(collect(\App\Support\AdSizes::PADRAO)->map(fn ($t, $n) => ['nome' => $n, 'l' => $t[0], 'a' => $t[1]])->values()) }}"
                     data-src="{{ $ad->image_path ? media_url($ad->image_path, 'original') : '' }}"
                     data-src-cel="{{ $ad->image_mobile_path ? media_url($ad->image_mobile_path, 'original') : '' }}">
                    <div class="ad-prev-quadro"><strong>Computador</strong><div class="ad-prev-tela ad-prev-pc"><img alt="" hidden></div><p class="ad-prev-info" data-prev-info="pc">Escolha uma imagem para ver a prévia.</p></div>
                    <div class="ad-prev-quadro"><strong>Celular</strong><div class="ad-prev-tela ad-prev-cel"><img alt="" hidden></div><p class="ad-prev-info" data-prev-info="cel">Escolha uma imagem para ver a prévia.</p></div>
                </div>
            </div>

            <div class="card" data-show-when="type:image">
                <h2>Banner próprio</h2>
                <div class="row" style="margin-top:12px">
                    <div class="field"><label>Imagem (computador)</label>
                        @if ($ad->image_path)<img src="{{ media_url($ad->image_path, 'original') }}" alt="" style="max-height:120px;border-radius:6px;margin-bottom:6px">@endif
                        <input type="file" name="image" accept="image/*"><small>JPG, PNG, WebP ou GIF animado.</small></div>
                    <div class="field"><label>Imagem para celular (opcional)</label>
                        @if ($ad->image_mobile_path)<img src="{{ media_url($ad->image_mobile_path, 'original') }}" alt="" style="max-height:120px;border-radius:6px;margin-bottom:6px"><label class="check"><input type="checkbox" name="remove_image_mobile" value="1"> remover</label>@endif
                        <input type="file" name="image_mobile" accept="image/*"><small>Usada em telas até 640 px.</small></div>
                </div>
                <div class="row">
                    <div class="field"><label>Link de destino</label><input type="url" name="link_url" value="{{ old('link_url', $ad->link_url) }}" placeholder="https://site-do-anunciante.com.br"><small>Os cliques são contados.</small></div>
                    <div class="field"><label>Texto alternativo</label><input type="text" name="alt" value="{{ old('alt', $ad->alt) }}"></div>
                </div>
                <label class="check"><input type="checkbox" name="new_tab" value="1" @checked(old('new_tab', $ad->new_tab))> Abrir em outra aba</label>
            </div>

            <div class="card" data-show-when="type:video">
                <h2>Vídeo do anunciante</h2>
                <div class="row" style="margin-top:10px">
                    <div class="field"><label>Arquivo de vídeo</label>
                        @if ($ad->video_path)<video src="{{ media_url($ad->video_path, 'original') }}" muted loop autoplay playsinline style="max-height:160px;max-width:100%;border-radius:6px;margin-bottom:6px;background:#000"></video>@endif
                        <input type="file" name="video" accept="video/mp4,video/webm,video/quicktime,.mp4,.webm,.mov"><small>MP4 (recomendado), WebM ou MOV, até {{ config('portal.video_max_mb') }} MB. Em pé ou deitado. Toca sozinho, sem som e em repetição — a regra dos navegadores para vídeo automático. Dica: até 30 segundos e menos de 10 MB carrega rápido no celular.</small></div>
                    <div class="field"><label>Link de destino</label><input type="url" name="link_url" value="{{ old('link_url', $ad->link_url) }}" placeholder="https://site-do-anunciante.com.br"><small>Os cliques são contados.</small>
                        <label class="check" style="margin-top:8px"><input type="checkbox" name="new_tab" value="1" @checked(old('new_tab', $ad->new_tab))> Abrir em outra aba</label></div>
                </div>
                <div class="field"><label>Descrição (para leitores de tela)</label><input type="text" name="alt" value="{{ old('alt', $ad->alt) }}"></div>
            </div>

            <div class="card" data-show-when="type:adsense">
                <h2>Google AdSense</h2>
                @if (! setting('ads.adsense_client'))<div class="alert warn" style="margin-top:10px">Informe antes o ID de editor (ca-pub-...) em <a href="{{ route('admin.settings.edit', 'anuncios') }}">Configurações › Anúncios</a>.</div>@endif
                <p class="help">No AdSense, crie um bloco de anúncios em Anúncios › Por bloco de anúncios. Cole abaixo o código inteiro que o Google mostrar (começa com <code>&lt;ins class="adsbygoogle"</code>) e o sistema separa o ID do bloco, o formato e o tamanho. Ou preencha os campos à mão.</p>
                <div class="field"><label>Código do bloco (opcional)</label><textarea name="adsense_code" rows="3" placeholder='&lt;ins class="adsbygoogle" style="display:block" data-ad-client="ca-pub-..." data-ad-slot="1234567890" data-ad-format="auto"&gt;&lt;/ins&gt;'>{{ old('adsense_code') }}</textarea><small>Não precisa colar o <code>&lt;script&gt;</code>: ele já vai no site.</small></div>
                <div class="row" style="margin-top:10px">
                    <div class="field"><label>ID do bloco (data-ad-slot)</label><input type="text" name="adsense_slot" value="{{ old('adsense_slot', $ad->adsense_slot) }}" placeholder="1234567890"></div>
                    <div class="field"><label>Formato</label><select name="adsense_format">@foreach (config('ads.adsense_formats') as $k => $l)<option value="{{ $k }}" @selected(old('adsense_format', $ad->adsense_format) === $k)>{{ $l }}</option>@endforeach</select></div>
                </div>
                <div class="field" data-show-when="adsense_format:infeed"><label>Chave de layout (data-ad-layout-key)</label><input type="text" name="adsense_layout_key" value="{{ old('adsense_layout_key', $ad->adsense_layout_key) }}" placeholder="-fb+5w+4e-db+86"><small>Só para o formato in-feed. O Google mostra essa chave no código do bloco.</small></div>
            </div>

            <div class="card" data-show-when="type:auto">
                <h2>Anúncios automáticos do Google (Auto ads)</h2>
                @if (! setting('ads.adsense_client'))<div class="alert warn" style="margin-top:10px">Informe antes o ID de editor (ca-pub-...) em <a href="{{ route('admin.settings.edit', 'anuncios') }}">Configurações › Anúncios</a>.</div>@endif
                <p class="help">Não tem lugar nem tamanho: o sistema coloca o código do AdSense no topo das páginas e o Google escolhe onde e quanto mostrar (formatos in-page, overlay etc., conforme configurado no AdSense). Use "Aparelhos" ao lado para ligar só no celular ou só no computador. Para tirar de uma parte do site (início, notícias, listas), use Configurações › Anúncios.</p>
            </div>

            <div class="card" data-show-when="type:admanager">
                <h2>Google Ad Manager (GPT)</h2>
                <p class="help">O script do Google Publisher Tag é carregado sozinho quando houver um bloco do Ad Manager na página.</p>
                <div class="row" style="margin-top:10px">
                    <div class="field"><label>Caminho do bloco</label><input type="text" name="gam_unit" value="{{ old('gam_unit', $ad->gam_unit) }}" placeholder="/1234567/portal_topo"></div>
                    <div class="field"><label>Tamanhos</label><input type="text" name="gam_sizes" value="{{ old('gam_sizes', $ad->gam_sizes) }}" placeholder="728x90, 970x90, fluid"></div>
                </div>
            </div>

            <div class="card" data-show-when="type:html">
                <h2>Código da rede de anúncios</h2>
                <p class="help">Cole o código exatamente como a rede entregou (Taboola, Outbrain, MGID, Prebid, Amazon, Mercado Livre afiliados, banner em HTML...). Ele roda no site sem alterações. Só o super administrador cadastra este tipo, porque o código roda em todas as páginas.</p>
                <div class="field" style="margin-top:10px"><textarea class="code" name="html" rows="10">{{ old('html', $ad->html) }}</textarea></div>
            </div>
        </div>

        <div class="sticky-actions">
            <div class="card">
                <h2>Quando e para quem</h2>
                <div class="row" style="margin-top:12px">
                    <div class="field"><label>Início</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $ad->starts_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i')) }}"></div>
                    <div class="field"><label>Fim</label><input type="datetime-local" name="ends_at" value="{{ old('ends_at', $ad->ends_at?->timezone(config('app.timezone'))->format('Y-m-d\TH:i')) }}"></div>
                </div>
                <div class="field"><label>Aparelhos</label><select name="device">@foreach (config('ads.devices') as $k => $l)<option value="{{ $k }}" @selected(old('device', $ad->device) === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="field"><label>Só nas editorias (opcional)</label>
                    <select name="category_ids[]" multiple size="5">@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(in_array($c->id, old('category_ids', $ad->category_ids ?? [])))>{{ $c->name }}</option>@endforeach</select>
                    <small>Nada marcado = todas. Segure Ctrl para marcar várias.</small>
                </div>
                <div class="field"><label>Só nestas matérias (opcional)</label>
                    <textarea name="post_list" rows="2" placeholder="Cole os links das matérias ou os números, separados por vírgula">{{ old('post_list', implode(', ', $ad->post_ids ?? [])) }}</textarea>
                    <small>Para patrocínio de uma matéria específica. Em branco = todas.</small>
                </div>
                <label class="check"><input type="checkbox" name="only_home" value="1" @checked(old('only_home', $ad->only_home))> Só na página inicial</label>
                <div class="row">
                    <div class="field"><label>Peso no rodízio</label><input type="number" name="weight" min="1" max="100" value="{{ old('weight', $ad->weight ?? 1) }}"><small>Peso 3 aparece 3x mais que peso 1.</small></div>
                    <div class="field"><label>Largura × altura</label><div style="display:flex;gap:4px"><input type="number" name="width" value="{{ old('width', $ad->width) }}" placeholder="728"><input type="number" name="height" value="{{ old('height', $ad->height) }}" placeholder="90"></div><small>Reserva o espaço (evita pulos na página).</small></div>
                </div>
                <div class="row">
                    <div class="field"><label>Limite de impressões</label><input type="number" name="max_impressions" value="{{ old('max_impressions', $ad->max_impressions) }}" placeholder="sem limite"></div>
                    <div class="field"><label>Limite de cliques</label><input type="number" name="max_clicks" value="{{ old('max_clicks', $ad->max_clicks) }}" placeholder="sem limite"></div>
                </div>
                <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $ad->is_active))> Ativo</label>
                <button class="btn" type="submit" style="width:100%;justify-content:center">Salvar anúncio</button>
                @if ($ad->exists)
                    <p class="small muted" style="margin:10px 0 0">{{ number_br($ad->impressions) }} impressões · {{ number_br($ad->clicks) }} cliques · CTR {{ number_br($ad->ctr(), 2) }}% · <a href="{{ route('admin.ads.report', ['anuncio' => $ad->id]) }}">relatório</a></p>
                    <p><button class="link link-danger" type="submit" form="del-ad" data-confirm-click="Excluir este anúncio e as estatísticas dele?">Excluir anúncio</button></p>
                @endif
            </div>
        </div>
    </div>
</form>
@if ($ad->exists)<form id="del-ad" method="post" action="{{ route('admin.ads.destroy', $ad) }}">@csrf @method('DELETE')</form>@endif
@endsection
