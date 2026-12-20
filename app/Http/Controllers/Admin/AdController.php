<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Ad;
use App\Models\Advertiser;
use App\Models\Category;
use App\Models\Post;
use App\Services\MediaService;
use App\Support\Settings;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Anúncios: banners próprios, Google AdSense, Google Ad Manager e código de qualquer outra rede,
 * em 18 posições, com rodízio por peso ou carrossel, agendamento, segmentação e relatórios.
 */
class AdController extends Controller
{
    public function index(Request $request): View
    {
        $q = Ad::with('advertiser')->orderBy('position')->orderByDesc('is_active')->orderBy('name');
        if ($pos = (string) $request->query('posicao')) {
            $q->where('position', $pos);
        }
        if ($adv = (int) $request->query('anunciante')) {
            $q->where('advertiser_id', $adv);
        }

        return view('admin.ads.index', [
            'ads' => $q->get(),
            'advertisers' => Advertiser::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function create(Request $request): View
    {
        return $this->form(new Ad(['type' => $request->query('tipo', 'image'), 'position' => $request->query('posicao', 'sidebar_top'), 'device' => 'all', 'weight' => 1, 'is_active' => true, 'new_tab' => true]));
    }

    public function store(Request $request, MediaService $media): RedirectResponse
    {
        $ad = new Ad;
        $this->save($request, $ad, $media);
        ActivityLog::record('create', 'Criou o anúncio '.$ad->name, $ad);

        return redirect()->route('admin.ads.index')->with('success', 'Anúncio criado.');
    }

    public function edit(Ad $ad): View
    {
        return $this->form($ad);
    }

    public function update(Request $request, Ad $ad, MediaService $media): RedirectResponse
    {
        $this->save($request, $ad, $media);

        return redirect()->route('admin.ads.index')->with('success', 'Anúncio atualizado.');
    }

    public function destroy(Ad $ad): RedirectResponse
    {
        $ad->delete();
        ActivityLog::record('delete', 'Excluiu o anúncio '.$ad->name);

        return redirect()->route('admin.ads.index')->with('success', 'Anúncio excluído.');
    }

    public function toggle(Ad $ad): RedirectResponse
    {
        $ad->update(['is_active' => ! $ad->is_active]);

        return back()->with('success', $ad->is_active ? 'Anúncio ligado.' : 'Anúncio pausado.');
    }

    public function duplicate(Ad $ad): RedirectResponse
    {
        $copy = $ad->replicate(['impressions', 'clicks']);
        $copy->name = $ad->name.' (cópia)';
        $copy->is_active = false;
        $copy->save();

        return redirect()->route('admin.ads.edit', $copy)->with('success', 'Cópia criada (pausada).');
    }

    public function positions(): View
    {
        $counts = Ad::running()->selectRaw('position, COUNT(*) as n')->groupBy('position')->pluck('n', 'position');

        return view('admin.ads.positions', ['counts' => $counts, 'config' => (array) setting('ads.positions', [])]);
    }

    public function savePositions(Request $request): RedirectResponse
    {
        $out = [];
        foreach (array_keys(config('ads.positions')) as $pos) {
            $mode = (string) $request->input("positions.$pos.mode", 'rotate');
            $out[$pos] = [
                'mode' => array_key_exists($mode, config('ads.modes')) ? $mode : 'rotate',
                'interval' => max(2, min(60, (int) $request->input("positions.$pos.interval", 6))),
            ];
        }
        Settings::set(['ads.positions' => $out]);

        return back()->with('success', 'Modos das posições salvos.');
    }

    public function report(Request $request): View
    {
        [$from, $to] = $this->period($request);
        $rows = $this->reportRows($request, $from, $to);
        $daily = DB::table('ad_stats_daily')->whereBetween('day', [$from->toDateString(), $to->toDateString()])
            ->when($request->query('anuncio'), fn ($q, $id) => $q->where('ad_id', (int) $id))
            ->when($request->query('anunciante'), fn ($q, $id) => $q->whereIn('ad_id', Ad::where('advertiser_id', (int) $id)->pluck('id')))
            ->groupBy('day')->selectRaw('day, SUM(impressions) as i, SUM(clicks) as c')->orderBy('day')->get()->keyBy('day');

        return view('admin.ads.report', [
            'rows' => $rows, 'daily' => $daily, 'from' => $from, 'to' => $to,
            'advertisers' => Advertiser::orderBy('name')->get(['id', 'name']),
            'ads' => Ad::orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function reportCsv(Request $request): StreamedResponse
    {
        [$from, $to] = $this->period($request);
        $rows = $this->reportRows($request, $from, $to);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Anúncio', 'Anunciante', 'Posição', 'Tipo', 'Impressões', 'Cliques', 'CTR (%)'], ';');
            foreach ($rows as $r) {
                fputcsv($out, [$r->name, $r->advertiser, $r->position, $r->type, $r->impressions, $r->clicks, number_format($r->ctr, 2, ',', '')], ';');
            }
            fclose($out);
        }, 'relatorio-anuncios-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Relatório em PDF para enviar ao anunciante. */
    public function reportPdf(Request $request): Response
    {
        [$from, $to] = $this->period($request);
        $html = view('admin.ads.report-pdf', [
            'rows' => $this->reportRows($request, $from, $to),
            'from' => $from, 'to' => $to,
            'advertiser' => $request->query('anunciante') ? Advertiser::find((int) $request->query('anunciante')) : null,
        ])->render();

        $options = new Options;
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $pdf = new Dompdf($options);
        $pdf->loadHtml($html, 'UTF-8');
        $pdf->setPaper('A4');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="relatorio-anuncios.pdf"',
        ]);
    }

    private function form(Ad $ad): View
    {
        return view('admin.ads.form', [
            'ad' => $ad,
            'advertisers' => Advertiser::orderBy('name')->get(['id', 'name']),
            'categories' => Category::orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function save(Request $request, Ad $ad, MediaService $media): void
    {
        $this->lerCodigoDoGoogle($request);
        if ($request->input('type') === 'auto') {
            $request->merge(['position' => 'auto_google']);
        }
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'advertiser_id' => ['nullable', 'exists:advertisers,id'],
            'position' => ['required', Rule::in(array_keys(config('ads.positions')))],
            'type' => ['required', Rule::in(array_keys(config('ads.types'))), function (string $attr, mixed $value, \Closure $fail) use ($request): void {
                // Código HTML roda em todas as páginas: só o super admin cadastra.
                if ($value === 'html' && ! $request->user()->hasPermission('system.manage')) {
                    $fail('Só o super administrador cadastra anúncio com código HTML.');
                }
            }],
            'image' => [Rule::requiredIf(fn () => $request->input('type') === 'image' && ! $ad->image_path), 'nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
            'image_mobile' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
            'video' => [Rule::requiredIf(fn () => $request->input('type') === 'video' && ! $ad->video_path), 'nullable', 'file', MediaService::VIDEO_RULE, 'max:'.((int) config('portal.video_max_mb') * 1024)],
            'alt' => ['nullable', 'string', 'max:255'],
            'link_url' => ['nullable', 'url', 'max:2000'],
            'html' => [Rule::requiredIf(fn () => $request->input('type') === 'html'), 'nullable', 'string', 'max:50000'],
            'adsense_slot' => [Rule::requiredIf(fn () => $request->input('type') === 'adsense'), 'nullable', 'regex:/^\d{6,20}$/'],
            'adsense_format' => ['nullable', Rule::in(array_keys(config('ads.adsense_formats')))],
            'adsense_layout_key' => [Rule::requiredIf(fn () => $request->input('type') === 'adsense' && $request->input('adsense_format') === 'infeed'), 'nullable', 'regex:/^[\w\-]{5,80}$/'],
            'gam_unit' => [Rule::requiredIf(fn () => $request->input('type') === 'admanager'), 'nullable', 'regex:#^/\d+(/[\w\-.]+)+$#'],
            'gam_sizes' => ['nullable', 'string', 'max:200'],
            'width' => ['nullable', 'integer', 'min:1', 'max:4000'],
            'height' => ['nullable', 'integer', 'min:1', 'max:4000'],
            'device' => ['required', Rule::in(array_keys(config('ads.devices')))],
            'category_ids' => ['nullable', 'array'],
            'category_ids.*' => ['integer', 'exists:categories,id'],
            'post_list' => ['nullable', 'string', 'max:5000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'weight' => ['required', 'integer', 'min:1', 'max:100'],
            'max_impressions' => ['nullable', 'integer', 'min:1'],
            'max_clicks' => ['nullable', 'integer', 'min:1'],
        ], [
            'adsense_layout_key.regex' => 'A chave de layout do in-feed (data-ad-layout-key) tem só letras, números, traço e sublinhado.',
            'adsense_layout_key.required' => 'O formato in-feed precisa da chave de layout (data-ad-layout-key) do bloco.',
            'adsense_slot.regex' => 'O "ID do bloco" do AdSense tem só números (data-ad-slot).',
            'gam_unit.regex' => 'O caminho do bloco do Ad Manager tem o formato /1234567/nome-do-bloco.',
        ], ['adsense_layout_key' => 'chave de layout', 'name' => 'nome', 'video' => 'vídeo do anúncio', 'image' => 'imagem do banner', 'html' => 'código', 'adsense_slot' => 'ID do bloco', 'gam_unit' => 'caminho do bloco']);

        if ($data['position'] === 'auto_google' && $data['type'] !== 'auto') {
            throw ValidationException::withMessages(['position' => 'A posição "Anúncios automáticos do Google" só vale com o tipo "Google AdSense: anúncios automáticos".']);
        }
        if (in_array($data['position'], ['popup', 'mobile_sticky'], true)
            && (in_array($data['type'], ['adsense', 'admanager', 'auto'], true) || preg_match('/adsbygoogle|googlesyndication|googletag|doubleclick/i', (string) ($data['html'] ?? '')))) {
            throw ValidationException::withMessages(['position' => 'O Google não permite anúncios do AdSense/Ad Manager em janela sobre o site nem em faixa fixa que cobre o texto. Nessa posição use só banner próprio (imagem ou vídeo). Para o AdSense, escolha uma posição dentro da página.']);
        }
        if ($data['type'] === 'adsense' && ($data['adsense_format'] ?? '') === 'fixed' && (empty($data['width']) || empty($data['height']))) {
            throw ValidationException::withMessages(['width' => 'O formato "tamanho fixo" precisa de largura e altura.']);
        }
        foreach (['image' => 'image_path', 'image_mobile' => 'image_mobile_path'] as $field => $column) {
            if ($request->hasFile($field)) {
                $m = $media->store($request->file($field), $request->user(), $data['alt'] ?? $data['name'], null, 'banners');
                $ad->{$column} = $m->path;
                if ($field === 'image') {
                    $data['width'] ??= $m->width;
                    $data['height'] ??= $m->height;
                }
            }
        }
        if ($request->boolean('remove_image_mobile')) {
            $ad->image_mobile_path = null;
        }
        if ($request->hasFile('video')) {
            try {
                $m = $media->storeVideo($request->file('video'), $request->user(), $data['alt'] ?? $data['name'], null, 'banners');
            } catch (\RuntimeException $e) {
                throw ValidationException::withMessages(['video' => $e->getMessage()]);
            }
            $ad->video_path = $m->path;
            $data['width'] ??= $m->width;
            $data['height'] ??= $m->height;
            // a primeira imagem do vídeo serve de capa enquanto ele carrega
            if (! $ad->image_path && ($poster = $m->posterUrl('large'))) {
                $ad->image_path = preg_replace('#^.*?/uploads/#', '', $poster);
            }
        }

        unset($data['image'], $data['image_mobile'], $data['video']);
        $data['post_ids'] = $this->postIds((string) ($data['post_list'] ?? '')) ?: null;
        unset($data['post_list']);
        $tz = config('app.timezone');
        $ad->fill(array_merge($data, [
            'category_ids' => array_values(array_map('intval', $data['category_ids'] ?? [])) ?: null,
            'starts_at' => ! empty($data['starts_at']) ? Carbon::parse($data['starts_at'], $tz) : null,
            'ends_at' => ! empty($data['ends_at']) ? Carbon::parse($data['ends_at'], $tz) : null,
            'new_tab' => $request->boolean('new_tab'),
            'only_home' => $request->boolean('only_home'),
            'is_active' => $request->boolean('is_active'),
        ]));
        $ad->save();
    }

    /**
     * "123, https://site/politica/titulo, https://site/n/45" vira [123, id-do-titulo, 45].
     *
     * @return list<int>
     */
    private function postIds(string $list): array
    {
        $ids = [];
        foreach (preg_split('/[\s,;]+/', $list) ?: [] as $item) {
            $item = trim($item);
            if ($item === '') {
                continue;
            }
            if (ctype_digit($item)) {
                $ids[] = (int) $item;
            } elseif (preg_match('#/n/(\d+)#', $item, $m)) {
                $ids[] = (int) $m[1];
            } elseif ($slug = basename((string) parse_url($item, PHP_URL_PATH))) {
                if ($id = Post::where('slug', $slug)->value('id')) {
                    $ids[] = (int) $id;
                }
            }
        }

        return array_values(array_unique($ids));
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request): array
    {
        $to = $request->query('ate') ? Carbon::parse((string) $request->query('ate')) : now();
        $from = $request->query('de') ? Carbon::parse((string) $request->query('de')) : $to->copy()->subDays(29);

        return [$from->startOfDay(), $to->endOfDay()];
    }

    private function reportRows(Request $request, Carbon $from, Carbon $to)
    {
        return DB::table('ad_stats_daily as s')->join('ads as a', 'a.id', '=', 's.ad_id')->leftJoin('advertisers as v', 'v.id', '=', 'a.advertiser_id')
            ->whereBetween('s.day', [$from->toDateString(), $to->toDateString()])
            ->when($request->query('anuncio'), fn ($q, $id) => $q->where('a.id', (int) $id))
            ->when($request->query('anunciante'), fn ($q, $id) => $q->where('a.advertiser_id', (int) $id))
            ->groupBy('a.id', 'a.name', 'v.name', 'a.position', 'a.type')
            ->selectRaw('a.id, a.name, v.name as advertiser, a.position, a.type, SUM(s.impressions) as impressions, SUM(s.clicks) as clicks')
            ->orderByDesc('impressions')->get()
            ->map(function ($r) {
                $r->ctr = $r->impressions > 0 ? $r->clicks / $r->impressions * 100 : 0;
                $r->position = config("ads.positions.{$r->position}.label", $r->position);
                $r->type = config("ads.types.{$r->type}", $r->type);

                return $r;
            });
    }

    /**
     * Quem cola o código inteiro do bloco do Google (<ins class="adsbygoogle" ...>) não precisa separar os campos:
     * o sistema tira dele o ID do bloco, o formato, a chave de layout e o tamanho fixo.
     */
    private function lerCodigoDoGoogle(Request $request): void
    {
        $code = (string) $request->input('adsense_code', '');
        if ($code === '' || ! preg_match('/<ins\b[^>]*adsbygoogle[^>]*>/is', $code, $ins)) {
            return;
        }
        $tag = $ins[0];
        $attr = static fn (string $n): ?string => preg_match('/'.preg_quote($n, '/').'\s*=\s*["\']([^"\']*)["\']/i', $tag, $m) ? trim($m[1]) : null;
        $merge = [];
        if ($slot = $attr('data-ad-slot')) {
            $merge['adsense_slot'] = preg_replace('/\D/', '', $slot);
        }
        $fmt = $attr('data-ad-format');
        $layout = $attr('data-ad-layout');
        $key = $attr('data-ad-layout-key');
        if ($key) {
            $merge['adsense_layout_key'] = $key;
            $merge['adsense_format'] = 'infeed';
        } elseif ($layout === 'in-article') {
            $merge['adsense_format'] = 'fluid';
        } elseif ($fmt === 'autorelaxed') {
            $merge['adsense_format'] = 'autorelaxed';
        } elseif (in_array($fmt, ['auto', 'rectangle', 'horizontal', 'vertical'], true)) {
            $merge['adsense_format'] = $fmt;
        } elseif ($fmt === null && preg_match('/width\s*:\s*(\d+)px/i', $tag, $w) && preg_match('/height\s*:\s*(\d+)px/i', $tag, $h)) {
            $merge['adsense_format'] = 'fixed';
            $merge['width'] = (int) $w[1];
            $merge['height'] = (int) $h[1];
        }
        if ($merge !== []) {
            $request->merge($merge + ['type' => 'adsense']);
        }
    }
}
