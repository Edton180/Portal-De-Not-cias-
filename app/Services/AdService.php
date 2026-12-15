<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Models\Ad;
use App\Support\AdSizes;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Escolhe e monta os anúncios de cada posição.
 *
 * - Carrega uma vez por página todos os anúncios no ar e filtra por posição, aparelho, editoria e
 *   página inicial.
 * - Sorteia pelo peso quando há mais de um anúncio na mesma posição (rodízio).
 * - Conta impressões e cliques (por dia, para os relatórios), sem contar robôs.
 * - Com "pedir consentimento" ligado, os scripts das redes só rodam depois que o leitor aceita os
 *   cookies de publicidade (LGPD).
 */
final class AdService
{
    /** @var Collection<int, Ad>|null */
    private ?Collection $running = null;

    /** @var array<string, bool> redes usadas na página (para carregar o script de cada uma só uma vez) */
    private array $networks = [];

    /** @var array<int, true> */
    private array $shown = [];

    private bool $disabledForPage = false;

    public function disableForPage(bool $disabled = true): void
    {
        $this->disabledForPage = $disabled;
    }

    public function enabled(): bool
    {
        if ($this->disabledForPage || ! (bool) setting('ads.enabled', true)) {
            return false;
        }
        if ((bool) setting('ads.hide_for_logged', false) && auth()->check()) {
            return false;
        }

        return true;
    }

    /**
     * Regras do Google: anúncios do AdSense/Ad Manager não podem ficar em janelas sobre o site (interstitial) nem em
     * faixa fixa que cobre o texto. Nessas posições só entram banners próprios, sem código do Google.
     */
    public function posicaoPermite(Ad $ad): bool
    {
        if (! in_array($ad->position, ['popup', 'mobile_sticky'], true)) {
            return true;
        }

        return ! in_array($ad->type, ['adsense', 'admanager', 'auto'], true)
            && ! preg_match('/adsbygoogle|googlesyndication|googletag|doubleclick/i', (string) $ad->html);
    }

    /** @param array{category_id?: int|null, home?: bool} $context */
    public function pick(string $position, array $context = []): ?Ad
    {
        if (! $this->enabled()) {
            return null;
        }
        $mobile = is_mobile_request();
        $candidates = $this->running()->filter(function (Ad $ad) use ($position, $context, $mobile): bool {
            if ($ad->position !== $position || (empty($context['repeat']) && isset($this->shown[$ad->id]))) {
                return false;
            }
            if (! $this->posicaoPermite($ad)) {
                return false;
            }
            if ($ad->device === 'mobile' && ! $mobile) {
                return false;
            }
            if ($ad->device === 'desktop' && $mobile) {
                return false;
            }
            if ($ad->only_home && empty($context['home'])) {
                return false;
            }
            $posts = array_map('intval', (array) $ad->post_ids);
            if ($posts !== [] && ! in_array((int) ($context['post_id'] ?? 0), $posts, true)) {
                return false;
            }
            $cats = array_map('intval', (array) $ad->category_ids);
            if ($cats !== [] && ! in_array((int) ($context['category_id'] ?? 0), $cats, true)) {
                return false;
            }

            return true;
        })->values();

        if ($candidates->isEmpty()) {
            return null;
        }
        // dentro da matéria o mesmo bloco pode repetir, mas só depois que todos os outros anúncios da posição já apareceram
        if (! empty($context['repeat'])) {
            $novos = $candidates->reject(fn (Ad $a) => isset($this->shown[$a->id]))->values();
            $candidates = $novos->isNotEmpty() ? $novos : $candidates;
        }

        $total = (int) $candidates->sum(fn (Ad $a) => max(1, $a->weight));
        $roll = random_int(1, max(1, $total));
        foreach ($candidates as $ad) {
            $roll -= max(1, $ad->weight);
            if ($roll <= 0) {
                return $ad;
            }
        }

        return $candidates->first();
    }

    /** Modo da posição (Anúncios › Posições): rotate, carousel ou stack. */
    public function mode(string $position): string
    {
        $mode = (string) data_get(setting('ads.positions', []), $position.'.mode', 'rotate');

        return array_key_exists($mode, config('ads.modes')) ? $mode : 'rotate';
    }

    public function interval(string $position): int
    {
        return max(2, min(60, (int) data_get(setting('ads.positions', []), $position.'.interval', 6)));
    }

    /** @param array{category_id?: int|null, home?: bool} $context */
    public function render(string $position, array $context = []): string
    {
        $mode = $this->mode($position);
        if ($mode !== 'rotate') {
            return $this->renderMany($position, $context, $mode);
        }
        $ad = $this->pick($position, $context);
        if ($ad === null) {
            return '';
        }
        $inner = $this->markup($ad);
        if ($inner === '') {
            return '';
        }
        $this->shown[$ad->id] = true;
        $this->countImpression($ad);

        $style = $ad->height ? ' style="--ad-h:'.(int) $ad->height.'px"' : '';

        return '<div class="ad ad--'.e($position).' ad--'.e($ad->type).'" data-ad="'.$ad->id.'"'.$style.'>'
            .'<div class="ad-body">'.$inner.'</div></div>';
    }

    /**
     * Carrossel (sem limite de anúncios, passando sozinho) ou todos empilhados.
     *
     * @param  array{category_id?: int|null, home?: bool}  $context
     */
    private function renderMany(string $position, array $context, string $mode): string
    {
        $slides = [];
        unset($context['repeat']); // carrossel/empilhado: cada anúncio entra uma vez só
        while (($ad = $this->pick($position, $context)) !== null) {
            $this->shown[$ad->id] = true;
            $inner = $this->markup($ad);
            if ($inner !== '') {
                $this->countImpression($ad);
                $slides[] = '<div class="ad-slide" data-ad="'.$ad->id.'">'.$inner.'</div>';
            }
        }
        if ($slides === []) {
            return '';
        }
        $labelHtml = '';
        if ($mode === 'stack' || count($slides) === 1) {
            return '<div class="ad ad--'.e($position).' ad--stack">'.$labelHtml.'<div class="ad-body">'.implode('', $slides).'</div></div>';
        }
        $dots = '';
        foreach ($slides as $i => $_) {
            $dots .= '<button type="button" aria-label="Anúncio '.($i + 1).'"'.($i === 0 ? ' class="on"' : '').'></button>';
        }

        return '<div class="ad ad--'.e($position).' ad--carousel" data-ad-carousel data-interval="'.$this->interval($position).'">'
            .$labelHtml.'<div class="ad-body"><div class="ad-track">'.implode('', $slides).'</div>'
            .'<div class="ad-dots">'.$dots.'</div></div></div>';
    }

    /** Atributo que limita o banner ao tamanho padrão do AdSense mais parecido (sem esticar imagem pequena). */
    private function tamanhoPadrao(Ad $ad): string
    {
        if (! (bool) setting('ads.padrao_adsense', true)) {
            return '';
        }
        $w = (int) $ad->width;
        $h = (int) $ad->height;
        if (($w < 1 || $h < 1) && $ad->image_path && ! preg_match('#^https?://#i', (string) $ad->image_path)) {
            // banner antigo sem medida gravada: lê do arquivo
            $arq = public_path('uploads/'.ltrim((string) $ad->image_path, '/'));
            $info = is_file($arq) ? @getimagesize($arq) : false;
            [$w, $h] = $info ? [(int) $info[0], (int) $info[1]] : [0, 0];
        }
        if ($w < 1 || $h < 1) {
            return '';
        }
        $t = AdSizes::maisParecido($w, $h);

        return ' style="width:100%;max-width:'.$t['largura'].'px;height:auto" data-ad-size="'.$t['largura'].'x'.$t['altura'].'"';
    }

    public function markup(Ad $ad): string
    {
        $client = trim((string) setting('ads.adsense_client'));

        switch ($ad->type) {
            case 'image':
                if (! $ad->image_path) {
                    return '';
                }
                $img = '<picture>'
                    .($ad->image_mobile_path ? '<source media="(max-width: 640px)" srcset="'.e(media_url($ad->image_mobile_path, 'original')).'">' : '')
                    .'<img src="'.e(media_url($ad->image_path, 'original')).'" alt="'.e($ad->alt ?: $ad->name).'"'.$this->tamanhoPadrao($ad)
                    .($ad->width ? ' width="'.(int) $ad->width.'"' : '').($ad->height ? ' height="'.(int) $ad->height.'"' : '')
                    .((bool) setting('ads.lazy', true) ? ' loading="lazy"' : '').'></picture>';
                if (! $ad->link_url) {
                    return $img;
                }

                return '<a href="'.e(route('ads.click', $ad)).'" rel="sponsored noopener"'.($ad->new_tab ? ' target="_blank"' : '').'>'.$img.'</a>';

            case 'video':
                if (! $ad->video_path) {
                    return '';
                }
                // toca sozinho, sem som e em repetição (regra dos navegadores para vídeo automático)
                $video = '<video src="'.e(media_url($ad->video_path, 'original')).'"'
                    .($ad->image_path ? ' poster="'.e(media_url($ad->image_path, 'large')).'"' : '')
                    .' muted autoplay loop playsinline preload="metadata" aria-label="'.e($ad->alt ?: $ad->name).'"'
                    .($ad->width ? ' width="'.(int) $ad->width.'"' : '').($ad->height ? ' height="'.(int) $ad->height.'"' : '').'></video>';
                if (! $ad->link_url) {
                    return '<span class="ad-video">'.$video.'</span>';
                }

                return '<a class="ad-video" href="'.e(route('ads.click', $ad)).'" rel="sponsored noopener"'.($ad->new_tab ? ' target="_blank"' : '').'>'.$video.'</a>';

            case 'adsense':
                if ($client === '' || ! $ad->adsense_slot) {
                    return '';
                }
                $this->networks['adsense'] = true;
                $format = $ad->adsense_format ?: 'auto';
                $key = preg_replace('/[^\w\-]/', '', (string) $ad->adsense_layout_key);
                if ($format === 'fluid') {
                    $attrs = 'style="display:block;text-align:center" data-ad-layout="in-article" data-ad-format="fluid"';
                } elseif ($format === 'infeed' && $key !== '') {
                    $attrs = 'style="display:block" data-ad-format="fluid" data-ad-layout-key="'.e($key).'"';
                } elseif ($format === 'autorelaxed') {
                    $attrs = 'style="display:block" data-ad-format="autorelaxed"';
                } elseif ($format === 'fixed' && (int) $ad->width > 0 && (int) $ad->height > 0) {
                    $attrs = 'style="display:inline-block;width:'.(int) $ad->width.'px;height:'.(int) $ad->height.'px"';
                } else {
                    $attrs = 'style="display:block" data-ad-format="'.e(in_array($format, ['auto', 'rectangle', 'horizontal', 'vertical'], true) ? $format : 'auto').'" data-full-width-responsive="true"';
                }

                return '<ins class="adsbygoogle" '.$attrs.' data-ad-client="'.e($client).'" data-ad-slot="'.e($ad->adsense_slot).'"></ins>'
                    .$this->script('(adsbygoogle=window.adsbygoogle||[]).push({});');

            case 'admanager':
                if (! $ad->gam_unit) {
                    return '';
                }
                $this->networks['admanager'] = true;
                $sizes = $this->gamSizes((string) $ad->gam_sizes, $ad);
                $id = 'gpt-ad-'.$ad->id;
                $js = 'window.googletag=window.googletag||{cmd:[]};googletag.cmd.push(function(){'
                    .'var s=googletag.defineSlot('.json_encode($ad->gam_unit).','.json_encode($sizes).','.json_encode($id).');'
                    .'if(s){s.addService(googletag.pubads());}googletag.pubads().collapseEmptyDivs();googletag.enableServices();googletag.display('.json_encode($id).');});';

                return '<div id="'.$id.'" class="gpt-slot"></div>'.$this->script($js);

            case 'auto':
                // anúncios automáticos não ocupam um lugar fixo: o script vai no <head> (headScripts)
                return '';

            case 'html':
                return $this->gate((string) $ad->html);
        }

        return '';
    }

    private bool $headScript = false;

    /** Os anúncios automáticos do Google estão valendo nesta página? (configuração, anúncio do tipo "auto", aparelho e página) */
    public function autoAtivo(): bool
    {
        return $this->autoParaPagina(request()->routeIs('home') ? 'home' : (request()->routeIs('post.show') ? 'post' : 'list'));
    }

    /** @param 'home'|'post'|'list' $pagina */
    public function autoParaPagina(string $pagina): bool
    {
        $client = trim((string) setting('ads.adsense_client'));
        if ($client === '' || ! $this->enabled()) {
            return false;
        }
        if ((bool) setting('ads.auto_off_'.$pagina, false)) {
            return false;
        }
        if ((bool) setting('ads.adsense_auto', false)) {
            return true;
        }
        $mobile = is_mobile_request();

        return $this->running()->contains(fn (Ad $a) => $a->type === 'auto'
            && ($a->device === 'all' || ($a->device === 'mobile') === $mobile)
            && (! $a->only_home || $pagina === 'home'));
    }

    /**
     * Painel: o que aparece em cada matéria. Para cada lugar da página da notícia, quantos anúncios estão no ar,
     * mais se os automáticos do Google valem nas notícias e quantas matérias têm os anúncios desligados.
     *
     * @return array{auto: bool, posicoes: list<array{chave: string, rotulo: string, qtd: int}>, manuais: int, sem_anuncio: bool, desligadas: int, dentro: string}
     */
    public function coberturaDasMaterias(): array
    {
        $chaves = ['article_top', 'article_carousel', 'article_before', 'article_inside', 'article_after', 'article_related', 'sidebar_top', 'sidebar_sticky', 'sidebar_bottom'];
        $rodando = $this->running();
        $posicoes = [];
        $manuais = 0;
        foreach ($chaves as $chave) {
            $qtd = $rodando->where('position', $chave)->count();
            $manuais += $qtd;
            $posicoes[] = ['chave' => $chave, 'rotulo' => (string) data_get(config('ads.positions'), $chave.'.label', $chave), 'qtd' => $qtd];
        }
        $auto = $this->autoParaPagina('post');
        try {
            $desligadas = \App\Models\Post::query()->published()->where('hide_ads', true)->count();
        } catch (Throwable) {
            $desligadas = 0;
        }
        $lista = array_values(array_unique(array_filter(array_map('intval', preg_split('/[\s,;]+/', (string) setting('ads.inside_list', '')) ?: []), fn ($n) => $n > 0)));
        $a = max(1, (int) setting('ads.inside_paragraph', 3));
        $r = (int) setting('ads.inside_repeat', 0);
        $dentro = $lista !== []
            ? 'depois dos parágrafos '.implode(', ', $lista)
            : ($r > 0 ? 'depois do parágrafo '.$a.' e a cada '.$r.' parágrafos' : 'só depois do parágrafo '.$a);

        return ['auto' => $auto, 'posicoes' => $posicoes, 'manuais' => $manuais, 'sem_anuncio' => ! $auto && $manuais === 0, 'desligadas' => $desligadas, 'dentro' => $dentro];
    }

    /**
     * Vai dentro do <head>: a etiqueta que o Google usa para confirmar o site (google-adsense-account) e o código do
     * AdSense, que a verificação do site e os anúncios automáticos exigem no topo das páginas.
     */
    public function headScripts(): string
    {
        $client = trim((string) setting('ads.adsense_client'));
        if ($client === '') {
            return '';
        }
        // páginas sem conteúdo editorial: nem o código automático do Google entra, só a meta de verificação do site
        if ($this->disabledForPage) {
            return '<meta name="google-adsense-account" content="'.e($client).'">'."\n";
        }
        $out = '<meta name="google-adsense-account" content="'.e($client).'">'."\n";
        if ($this->autoAtivo() || (bool) setting('ads.adsense_head', false)) {
            $this->headScript = true;
            $out .= $this->gate('<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='.e($client).'" crossorigin="anonymous"></script>')."\n";
        }

        return $out;
    }

    /** Scripts globais das redes usadas na página. Vai no fim do <body>. */
    public function footerScripts(): string
    {
        $out = '';
        $client = trim((string) setting('ads.adsense_client'));
        if ($client !== '' && ! $this->headScript && $this->enabled() && ! empty($this->networks['adsense'])) {
            $out .= $this->gate('<script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='.e($client).'" crossorigin="anonymous"></script>');
        }
        if (! empty($this->networks['admanager'])) {
            $out .= $this->gate('<script async src="https://securepubads.g.doubleclick.net/tag/js/gpt.js" crossorigin="anonymous"></script>');
        }

        return $out;
    }

    public function needsConsent(): bool
    {
        return (bool) setting('ads.require_consent', false);
    }

    /** Com consentimento obrigatório, troca <script> por <script type="text/plain" data-consent="ads">. */
    public function gate(string $html): string
    {
        if (! $this->needsConsent()) {
            return $html;
        }

        return (string) preg_replace_callback('#<script\b([^>]*)>#i', function (array $m): string {
            $attrs = (string) preg_replace('#\stype\s*=\s*("[^"]*"|\'[^\']*\'|\S+)#i', '', $m[1]);

            return '<script type="text/plain" data-consent="ads"'.$attrs.'>';
        }, $html);
    }

    private function script(string $js): string
    {
        return $this->gate('<script>'.$js.'</script>');
    }

    /** "300x250, 336x280" → [[300,250],[336,280]]; "fluid" também é aceito. */
    private function gamSizes(string $sizes, Ad $ad): array
    {
        $out = [];
        foreach (preg_split('/[\s,;]+/', strtolower($sizes)) ?: [] as $s) {
            if ($s === 'fluid') {
                $out[] = 'fluid';
            } elseif (preg_match('/^(\d{2,4})x(\d{2,4})$/', $s, $m)) {
                $out[] = [(int) $m[1], (int) $m[2]];
            }
        }
        if ($out === [] && $ad->width && $ad->height) {
            $out[] = [(int) $ad->width, (int) $ad->height];
        }

        return $out ?: [[300, 250]];
    }

    /** @return Collection<int, Ad> */
    private function running(): Collection
    {
        if ($this->running === null) {
            try {
                $this->running = Ad::query()->running()->get();
            } catch (Throwable) {
                $this->running = collect();
            }
        }

        return $this->running;
    }

    private function countImpression(Ad $ad): void
    {
        if (is_bot_request() || auth()->check()) {
            return;
        }
        $this->bump($ad, 'impressions');
    }

    public function countClick(Ad $ad): void
    {
        if (is_bot_request() || auth()->check()) {
            return;
        }
        $this->bump($ad, 'clicks');
    }

    private function bump(Ad $ad, string $column): void
    {
        try {
            Ad::whereKey($ad->id)->increment($column);
            DB::table('ad_stats_daily')->upsert(
                [['ad_id' => $ad->id, 'day' => now()->toDateString(), 'impressions' => $column === 'impressions' ? 1 : 0, 'clicks' => $column === 'clicks' ? 1 : 0]],
                ['ad_id', 'day'],
                [$column => DB::raw($column.' + 1')],
            );
        } catch (Throwable $e) {
            report($e);
        }
    }
}
