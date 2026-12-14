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
use App\Mail\SimpleMail;
use App\Models\ActivityLog;
use App\Models\Page;
use App\Services\MediaService;
use App\Support\CreditTag;
use App\Support\LiveMedia;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Configurações do portal, em abas. Tudo fica na tabela settings (sem mexer em arquivos). */
class SettingController extends Controller
{
    public const TABS = [
        'geral' => 'Geral',
        'marca' => 'Logo e ícone',
        'dominio' => 'Domínio e e-mail',
        'redes' => 'Redes sociais',
        'aovivo' => 'Rádio, TV e extras',
        'botoes' => 'Botões e menus',
        'contato' => 'Formulário de contato',
        'seo' => 'SEO e Google',
        'anuncios' => 'Anúncios',
        'conteudo' => 'Conteúdo e comentários',
        'privacidade' => 'Privacidade (LGPD)',
        'codigos' => 'Códigos extras',
    ];

    public function edit(string $tab = 'geral'): View
    {
        abort_unless(array_key_exists($tab, self::TABS), 404);

        return view('admin.settings.edit', ['tab' => $tab, 'tabs' => self::TABS, 'pages' => Page::orderBy('title')->get(['title', 'slug'])]);
    }

    public function update(Request $request, string $tab, MediaService $media): RedirectResponse
    {
        abort_unless(array_key_exists($tab, self::TABS), 404);
        if (in_array($tab, ['codigos', 'dominio'], true)) {
            abort_unless($request->user()->hasPermission('system.manage'), 403, 'Só o super admin pode colocar códigos no site.');
        }

        $values = match ($tab) {
            'geral' => $request->validate([
                'site.name' => ['required', 'string', 'max:120'],
                'site.tagline' => ['nullable', 'string', 'max:200'],
                'site.email' => ['nullable', 'email', 'max:150'],
                'site.phone' => ['nullable', 'string', 'max:40'],
                'site.whatsapp' => ['nullable', 'string', 'max:40'],
                'site.address' => ['nullable', 'string', 'max:250'],
                'site.editor_in_chief' => ['nullable', 'string', 'max:150'],
                'site.cnpj' => ['nullable', 'string', 'max:30'],
                'site.copyright' => ['nullable', 'string', 'max:200'],
            ]),
            'redes' => $this->socialValues($request, $media),
            'aovivo' => $this->liveValues($request, $media),
            'botoes' => $this->buttonValues($request),
            'seo' => $request->validate([
                'seo.description' => ['nullable', 'string', 'max:300'],
                'seo.keywords' => ['nullable', 'string', 'max:300'],
                'seo.google_verification' => ['nullable', 'string', 'max:120'],
                'seo.bing_verification' => ['nullable', 'string', 'max:120'],
                'seo.facebook_verification' => ['nullable', 'string', 'max:120'],
                'seo.pinterest_verification' => ['nullable', 'string', 'max:120'],
                'seo.yandex_verification' => ['nullable', 'string', 'max:120'],
                'seo.tiktok_verification' => ['nullable', 'string', 'max:120'],
                'seo.verify_meta' => ['nullable', 'string', 'max:3000', function (string $a, mixed $v, \Closure $fail): void {
                    if (\App\Support\Verificacao::metas((string) $v)['recusadas'] !== []) {
                        $fail('Só aceito linhas no formato <meta name="..." content="..."> (ou property="..."). Confira: '.implode(' | ', array_slice(\App\Support\Verificacao::metas((string) $v)['recusadas'], 0, 2)));
                    }
                }],
                'seo.verify_files' => ['nullable', 'string', 'max:20000', function (string $a, mixed $v, \Closure $fail): void {
                    $r = \App\Support\Verificacao::arquivos((string) $v);
                    if ($r['recusados'] !== []) {
                        $fail('Nome de arquivo não aceito: '.implode(', ', array_slice($r['recusados'], 0, 3)).'. Use só letras, números, traço e sublinhado, terminando em .html, .txt ou .xml.');
                    }
                }],
                'seo.news_publication' => ['nullable', 'string', 'max:120'],
                'analytics.ga4' => ['nullable', 'regex:/^G-[A-Z0-9]{4,20}$/'],
                'analytics.gtm' => ['nullable', 'regex:/^GTM-[A-Z0-9]{4,12}$/'],
                'analytics.meta_pixel' => ['nullable', 'regex:/^\d{6,20}$/'],
                'analytics.google_ads' => ['nullable', 'regex:/^AW-\d{6,15}$/'],
            ], ['analytics.ga4.regex' => 'O ID do Google Analytics 4 começa com G- (ex.: G-ABC123XYZ).', 'analytics.gtm.regex' => 'O ID do Tag Manager começa com GTM-.', 'analytics.meta_pixel.regex' => 'O ID do Pixel tem só números.']) + ['site.rss_enabled' => $request->boolean('site.rss_enabled')],
            'anuncios' => $this->adsValues($request),
            'conteudo' => $request->validate([
                'comments.mode' => ['required', 'in:native,off'],
                'comments.moderation' => ['required', 'in:always,first'],
                'home.most_read_days' => ['required', 'integer', 'min:1', 'max:60'],
                'post.related_count' => ['required', 'integer', 'min:0', 'max:12'],
                'typo.post_font' => ['nullable', 'in:'.implode(',', array_keys(config('themes.fonts')))],
                'typo.post_size' => ['nullable', 'integer', 'min:14', 'max:28'],
                'typo.editor_font' => ['nullable', 'in:'.implode(',', array_keys(config('themes.fonts')))],
                'typo.sub_font' => ['nullable', 'in:'.implode(',', array_keys(config('themes.fonts')))],
                'typo.sub_size' => ['nullable', 'integer', 'min:14', 'max:36'],
                'site.fim_texto' => ['nullable', 'string', 'max:300'],
                'site.fim_fundo' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'site.fim_cor' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            ]) + ['home.breaking_enabled' => $request->boolean('home.breaking_enabled'), 'post.read_also' => $request->boolean('post.read_also'), 'post.share_buttons' => $request->boolean('post.share_buttons'), 'site.fim_ativo' => $request->boolean('site.fim_ativo'), 'site.fim_negrito' => $request->boolean('site.fim_negrito'), 'newsletter.enabled' => $request->boolean('newsletter.enabled'), 'tips.enabled' => $request->boolean('tips.enabled')],
            'privacidade' => $request->validate([
                'privacy.cookie_text' => ['nullable', 'string', 'max:500'],
                'privacy.policy_page' => ['nullable', 'string', 'max:150'],
                'privacy.accept_label' => ['nullable', 'string', 'max:40'],
                'privacy.reject_label' => ['nullable', 'string', 'max:40'],
                'privacy.position' => ['required', 'in:bottom,bottom-left,center'],
                'privacy.consent_days' => ['required', 'integer', 'min:1', 'max:730'],
                'privacy.dpo_email' => ['nullable', 'email', 'max:150'],
            ]) + ['privacy.cookie_banner' => $request->boolean('privacy.cookie_banner')],
            'codigos' => $request->validate(['scripts.head' => ['nullable', 'string', 'max:50000'], 'scripts.body' => ['nullable', 'string', 'max:50000']]),
            'dominio' => $this->domainValues($request),
            'contato' => $this->contactValues($request),
            'marca' => $this->brandValues($request, $media),
        };

        Settings::set($this->flatten($values));
        ActivityLog::record('settings', 'Alterou as configurações: '.self::TABS[$tab]);

        $aviso = 'Configurações salvas.';
        if ($tab === 'anuncios' && $request->boolean('ligar_materias')) {
            $aviso = 'Pronto: os anúncios automáticos do Google estão ligados em todas as páginas, inclusive em todas as matérias, e o código do AdSense está no topo do site. Veja o quadro "Anúncios nas matérias" abaixo.';
        } elseif ($tab === 'anuncios' && trim((string) data_get($request->input('ads'), 'google_codigo', '')) !== '') {
            $aviso = 'Código do Google lido: o ID de editor foi salvo e o código do AdSense já está no topo de todas as páginas. Agora volte ao AdSense e clique em Verificar.';
        }

        return back()->with('success', $aviso);
    }

    /** Rádio online, TV ao vivo, clima, podcast e botão flutuante: nada aparece até o link ser digitado. */
    private function liveValues(Request $request, MediaService $media): array
    {
        $radioPlaces = array_keys(LiveMedia::RADIO_PLACES);
        $tvPlaces = array_keys(LiveMedia::TV_PLACES);
        $data = $request->validate([
            'radio.name' => ['nullable', 'string', 'max:80'],
            'radio.stream' => ['nullable', 'url', 'max:500'],
            'radio.program' => ['nullable', 'string', 'max:120'],
            'radio.schedule' => ['nullable', 'string', 'max:4000'],
            'radio.mode' => ['nullable', 'in:stream,autodj'],
            'radio.playlist' => ['nullable', 'integer', 'exists:radio_playlists,id'],
            'radio.grade.*.playlist' => ['nullable', 'integer', 'exists:radio_playlists,id'],
            'radio.skin' => ['nullable', 'in:'.implode(',', array_keys(LiveMedia::RADIO_SKINS))],
            'radio.color' => ['nullable', 'regex:/^#([0-9a-fA-F]{3}|[0-9a-fA-F]{6})$/'],
            'radio.slogan' => ['nullable', 'string', 'max:120'],
            'radio.nowplaying_url' => ['nullable', 'url', 'max:500'],
            'radio.request_text' => ['nullable', 'string', 'max:160'],
            'radio.grade' => ['nullable', 'array', 'max:80'],
            'radio.grade.*.name' => ['nullable', 'string', 'max:80'],
            'radio.grade.*.host' => ['nullable', 'string', 'max:80'],
            'radio.grade.*.desc' => ['nullable', 'string', 'max:200'],
            'radio.grade.*.from' => ['nullable', 'regex:/^\d{1,2}:\d{2}$/'],
            'radio.grade.*.to' => ['nullable', 'regex:/^\d{1,2}:\d{2}$/'],
            'radio.grade.*.days' => ['nullable', 'array'],
            'radio.grade.*.days.*' => ['integer', 'between:0,6'],
            'radio.places' => ['nullable', 'array'],
            'radio.places.*' => ['in:'.implode(',', $radioPlaces)],
            'radio.logo_file' => ['nullable', 'image', 'max:2048'],
            'radio.live_kind' => ['nullable', 'in:youtube,stream,gravacao'],
            'radio.live_url' => ['nullable', 'url', 'max:500'],
            'radio.live_title' => ['nullable', 'string', 'max:80'],
            'radio.live_host' => ['nullable', 'string', 'max:80'],
            'radio.live_playlist' => ['nullable', 'integer', 'exists:radio_playlists,id'],
            'radio.live_logo_file' => ['nullable', 'image', 'max:2048'],
            'tv.name' => ['nullable', 'string', 'max:80'],
            'tv.source' => ['nullable', 'string', 'max:2000'],
            'tv.schedule' => ['nullable', 'string', 'max:4000'],
            'tv.places' => ['nullable', 'array'],
            'tv.places.*' => ['in:'.implode(',', $tvPlaces)],
            'weather.city' => ['nullable', 'string', 'max:80'],
            'weather.url' => ['nullable', 'url', 'max:500'],
            'podcast.title' => ['nullable', 'string', 'max:80'],
            'podcast.spotify' => ['nullable', 'url', 'max:500'],
            'podcast.apple' => ['nullable', 'url', 'max:500'],
            'podcast.youtube' => ['nullable', 'url', 'max:500'],
            'podcast.other_url' => ['nullable', 'url', 'max:500'],
            'podcast.other_label' => ['nullable', 'string', 'max:30'],
            'float.whatsapp_text' => ['nullable', 'string', 'max:200'],
            'float.side' => ['required', 'in:left,right'],
            'float.notifications_url' => ['nullable', 'url', 'max:500'],
        ]);

        $logo = setting('radio.logo');
        if ($request->boolean('remove_radio_logo')) {
            $logo = null;
        }
        if ($request->hasFile('radio.logo_file')) {
            $logo = $media->store($request->file('radio.logo_file'), $request->user(), 'radio', null, 'marca')->path;
        }
        unset($data['radio']['logo_file']);
        $liveLogo = setting('radio.live_logo');
        if ($request->boolean('remove_radio_live_logo')) {
            $liveLogo = null;
        }
        if ($request->hasFile('radio.live_logo_file')) {
            $liveLogo = $media->store($request->file('radio.live_logo_file'), $request->user(), 'radio-ao-vivo', null, 'marca')->path;
        }
        unset($data['radio']['live_logo_file']);
        $data['radio']['places'] = array_values((array) ($data['radio']['places'] ?? []));
        // grade montada no painel: só entram linhas com nome, horário e pelo menos um dia
        $data['radio']['grade'] = array_values(array_filter(array_map(fn ($g) => [
            'name' => trim((string) ($g['name'] ?? '')),
            'host' => trim((string) ($g['host'] ?? '')),
            'desc' => trim((string) ($g['desc'] ?? '')),
            'from' => (string) ($g['from'] ?? ''),
            'to' => (string) ($g['to'] ?? ''),
            'days' => array_values(array_unique(array_map('intval', (array) ($g['days'] ?? [])))),
            'playlist' => ((int) ($g['playlist'] ?? 0)) ?: null,
        ], (array) ($data['radio']['grade'] ?? [])), fn ($g) => $g['name'] !== '' && $g['from'] !== '' && $g['to'] !== '' && $g['days'] !== []));
        $data['tv']['places'] = array_values((array) ($data['tv']['places'] ?? []));

        $out = $this->flatten($data);

        // o interruptor "ativar" só liga se o link foi digitado: sem link, nada aparece
        return $out + [
            'radio.logo' => $logo,
            'radio.live_logo' => $liveLogo,
            'radio.live_on' => $request->boolean('radio.live_on'),
            'radio.request' => $request->boolean('radio.request'),
            'radio.shuffle' => $request->boolean('radio.shuffle'),
            'radio.enabled' => $request->boolean('radio.enabled') && (! empty($data['radio']['stream']) || ($data['radio']['mode'] ?? 'stream') === 'autodj' || $request->boolean('radio.live_on')),
            'tv.enabled' => $request->boolean('tv.enabled') && ! empty($data['tv']['source']),
            'weather.enabled' => $request->boolean('weather.enabled') && ! empty($data['weather']['url']),
            'podcast.enabled' => $request->boolean('podcast.enabled'),
            'float.whatsapp' => $request->boolean('float.whatsapp'),
        ];
    }

    /** Liga e desliga partes do site (data, busca, "Entrar", links do rodapé). */
    private function buttonValues(Request $request): array
    {
        return [
            'ui.show_date' => $request->boolean('ui.show_date'),
            'ui.show_login' => $request->boolean('ui.show_login'),
            'ui.cantos_retos' => $request->boolean('ui.cantos_retos'),
            'ui.card_estilo' => $request->input('ui.card_estilo') === 'separado' ? 'separado' : 'sobre',
            'ui.show_search' => $request->boolean('ui.show_search'),
            'ui.footer_extra' => $request->boolean('ui.footer_extra'),
        ];
    }

    /** Domínio do site e servidor de e-mail (Gmail, Google Workspace, Outlook, SMTP da hospedagem). */
    private function domainValues(Request $request): array
    {
        $data = $request->validate([
            'site.url' => ['nullable', 'url', 'max:200'],
            'mail.mailer' => ['required', 'in:log,smtp,sendmail'],
            'mail.host' => ['nullable', 'required_if:mail.mailer,smtp', 'string', 'max:200'],
            'mail.port' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'mail.encryption' => ['nullable', 'in:tls,ssl,none'],
            'mail.username' => ['nullable', 'string', 'max:200'],
            'mail.password' => ['nullable', 'string', 'max:300'],
            'mail.from_address' => ['nullable', 'email', 'max:150'],
            'mail.from_name' => ['nullable', 'string', 'max:150'],
            'mail.notify_to' => ['nullable', 'string', 'max:500'],
        ], [], ['site.url' => 'endereço do site', 'mail.host' => 'servidor SMTP']);

        $out = $this->flatten($data);
        $out['site.url'] = isset($out['site.url']) && $out['site.url'] ? rtrim((string) $out['site.url'], '/') : null;
        // a senha só muda quando um valor novo é digitado; fica criptografada no banco
        unset($out['mail.password']);
        if ($request->filled('mail.password')) {
            $out['mail.password'] = Crypt::encryptString((string) $request->input('mail.password'));
        }
        if ($request->boolean('mail.clear_password')) {
            $out['mail.password'] = null;
        }

        return $out + [
            'site.force_https' => $request->boolean('site.force_https'),
            'site.canonical_redirect' => $request->boolean('site.canonical_redirect'),
            'mail.login_alert' => $request->boolean('mail.login_alert'),
            'mail.notify_tips' => $request->boolean('mail.notify_tips'),
            'mail.notify_contact' => $request->boolean('mail.notify_contact'),
        ];
    }

    /** Envia um e-mail de teste com a configuração salva. */
    public function testMail(Request $request): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('system.manage'), 403);
        $to = $request->validate(['to' => ['required', 'email']])['to'];
        try {
            Mail::to($to)->send(new SimpleMail(
                subjectLine: 'Teste de e-mail · '.setting('site.name'),
                heading: 'O e-mail do portal está funcionando',
                lines: ['Se você recebeu esta mensagem, os avisos de login, a recuperação de senha e a newsletter vão chegar.'],
                details: ['Servidor' => (string) config('mail.mailers.smtp.host', config('mail.default')), 'Enviado em' => now()->timezone(config('app.timezone'))->format('d/m/Y H:i')],
            ));
        } catch (\Throwable $e) {
            return back()->withErrors(['to' => 'Falhou: '.Str::limit($e->getMessage(), 300)]);
        }

        return back()->with('success', config('mail.default') === 'log' ? 'O envio está no modo "log": a mensagem foi gravada em storage/logs e não sai para a internet.' : 'E-mail de teste enviado para '.$to.'.');
    }

    /** Formulário de contato personalizado: assuntos, destinatário e campos extras. */
    private function contactValues(Request $request): array
    {
        $data = $request->validate([
            'contact.recipient' => ['nullable', 'email', 'max:150'],
            'contact.intro' => ['nullable', 'string', 'max:500'],
            'contact.subjects' => ['nullable', 'string', 'max:2000'],
            'contact.success' => ['nullable', 'string', 'max:300'],
            'fields' => ['nullable', 'array', 'max:12'],
            'fields.*.label' => ['nullable', 'string', 'max:80'],
            'fields.*.type' => ['nullable', 'in:text,email,tel,number,date,textarea,select,checkbox'],
            'fields.*.options' => ['nullable', 'string', 'max:500'],
        ]);
        $fields = [];
        foreach ((array) ($data['fields'] ?? []) as $i => $f) {
            if (trim((string) ($f['label'] ?? '')) === '') {
                continue;
            }
            $fields[] = [
                'key' => 'f'.substr(md5((string) $f['label']), 0, 8),
                'label' => trim((string) $f['label']),
                'type' => $f['type'] ?? 'text',
                'required' => $request->boolean("fields.$i.required"),
                'options' => trim((string) ($f['options'] ?? '')),
            ];
        }

        return $this->flatten(array_diff_key($data, ['fields' => 1])) + ['contact.fields' => $fields, 'contact.show_phone' => $request->boolean('contact.show_phone')];
    }

    /** Redes sociais com ícones próprios (opcionais) e links extras. */
    private function socialValues(Request $request, MediaService $media): array
    {
        $nets = array_keys(self::SOCIALS);
        $rules = ['titulo' => ['nullable', 'string', 'max:60'], 'extra' => ['nullable', 'array', 'max:8'], 'extra.*.name' => ['nullable', 'string', 'max:40'], 'extra.*.url' => ['nullable', 'url', 'max:255'], 'extra.*.icon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:512'], 'icon.*' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,gif', 'max:512']];
        foreach ($nets as $k) {
            $rules["social.$k"] = ['nullable', 'url', 'max:255'];
        }
        $data = $request->validate($rules);
        $out = $this->flatten(['social' => $data['social'] ?? []]);
        $out['social.titulo'] = trim((string) ($data['titulo'] ?? '')) !== '' ? trim((string) $data['titulo']) : 'Nossas redes sociais';
        $out['ui.redes_materia'] = $request->boolean('redes_materia');

        $icons = (array) setting('social.icons', []);
        foreach ($nets as $k) {
            if ($request->boolean("remove_icon.$k")) {
                unset($icons[$k]);
            }
            if ($request->hasFile("icon.$k")) {
                $icons[$k] = $media->store($request->file("icon.$k"), $request->user(), $k, null, 'marca')->path;
            }
        }
        $old = (array) setting('social.extra', []);
        $extra = [];
        foreach ((array) $request->input('extra', []) as $i => $row) {
            if (empty($row['name']) || empty($row['url']) || $request->boolean("extra.$i.remove")) {
                continue;
            }
            $icon = $old[$i]['icon'] ?? null;
            if ($request->hasFile("extra.$i.icon")) {
                $icon = $media->store($request->file("extra.$i.icon"), $request->user(), $row['name'], null, 'marca')->path;
            }
            $extra[] = ['name' => mb_substr((string) $row['name'], 0, 40), 'url' => (string) $row['url'], 'icon' => $icon];
        }

        $counts = [];
        foreach ($nets as $k) {
            $c = trim((string) $request->input("counts.$k", ''));
            if ($c !== '') {
                $counts[$k] = mb_substr($c, 0, 14);
            }
        }

        return $out + ['social.icons' => $icons, 'social.extra' => $extra, 'social.counts' => $counts];
    }

    public const SOCIALS = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'x' => 'X (Twitter)', 'youtube' => 'YouTube', 'tiktok' => 'TikTok', 'telegram' => 'Telegram', 'whatsapp_channel' => 'Canal do WhatsApp', 'linkedin' => 'LinkedIn', 'threads' => 'Threads', 'kwai' => 'Kwai'];

    /** @return array<string, mixed> */
    private function adsValues(Request $request): array
    {
        // "Colar o código do Google": o que o AdSense mostra (script, metatag ou só o ID) vira o ID de editor e liga o código no topo
        $colado = trim((string) data_get($request->input('ads'), 'google_codigo', ''));
        if ($colado !== '') {
            if (! preg_match('/(?:ca-)?pub-(\d{10,20})/i', $colado, $m)) {
                throw ValidationException::withMessages(['ads.google_codigo' => 'Não encontrei o ID do AdSense (ca-pub-...) no que você colou. Cole o código inteiro que o AdSense mostra, do começo ao fim.']);
            }
            $request->merge(['ads' => array_merge((array) $request->input('ads'), ['adsense_client' => 'ca-pub-'.$m[1], 'adsense_head' => '1'])]);
        }
        $ligar = $request->boolean('ligar_materias');
        $id = trim((string) data_get($request->input('ads'), 'adsense_client', ''));
        if ($ligar && $id === '') {
            throw ValidationException::withMessages(['ads.adsense_client' => 'Para ligar os anúncios do Google nas matérias, informe antes o ID do AdSense (ou cole o código do Google na caixa acima).']);
        }
        if ($id !== '') {
            $id = strtolower((string) preg_replace('/\s+/', '', $id));
            $id = preg_match('/^pub-\d+$/', $id) ? 'ca-'.$id : (preg_match('/^\d{10,20}$/', $id) ? 'ca-pub-'.$id : $id);
            $request->merge(['ads' => array_merge((array) $request->input('ads'), ['adsense_client' => $id])]);
        }
        $data = $request->validate([
            'ads.adsense_client' => ['nullable', 'regex:/^ca-pub-\d{10,20}$/'],
            'ads.txt' => ['nullable', 'string', 'max:20000'],
            'ads.inside_paragraph' => ['required', 'integer', 'min:1', 'max:30'],
            'ads.inside_repeat' => ['required', 'integer', 'min:0', 'max:30'],
            'ads.inside_list' => ['nullable', 'string', 'max:100', 'regex:/^[\d\s,;]*$/'],
            'ads.popup_hours' => ['required', 'integer', 'min:1', 'max:720'],
        ], ['ads.adsense_client.regex' => 'O ID de editor do AdSense tem o formato ca-pub-1234567890123456.', 'ads.inside_list.regex' => 'Escreva só os números dos parágrafos, separados por vírgula. Ex.: 2, 5, 9']);

        $out = $data + [
            'ads.enabled' => $request->boolean('ads.enabled'),
            'ads.adsense_auto' => $request->boolean('ads.adsense_auto'),
            'ads.adsense_head' => $request->boolean('ads.adsense_head'),
            'ads.auto_off_home' => $request->boolean('ads.auto_off_home'),
            'ads.auto_off_post' => $request->boolean('ads.auto_off_post'),
            'ads.auto_off_list' => $request->boolean('ads.auto_off_list'),
            'ads.require_consent' => $request->boolean('ads.require_consent'),
            'ads.lazy' => $request->boolean('ads.lazy'),
            'ads.hide_for_logged' => $request->boolean('ads.hide_for_logged'),
            'ads.padrao_adsense' => $request->boolean('ads.padrao_adsense'),
        ];

        // Botão "Ligar anúncios do Google em todas as matérias"
        if ($ligar) {
            $out['ads.enabled'] = true;
            $out['ads.adsense_auto'] = true;
            $out['ads.adsense_head'] = true;
            $out['ads.auto_off_post'] = false;
            if ((int) data_get($out, 'ads.inside_repeat', 0) === 0 && trim((string) data_get($out, 'ads.inside_list', '')) === '') {
                $out['ads']['inside_repeat'] = 4;
            }
        }

        return $out;
    }

    /** @return array<string, mixed> */
    private function brandValues(Request $request, MediaService $media): array
    {
        $request->validate([
            'logo' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
            'logo_footer' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
            'favicon' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
            'og_image' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
            'marca_foto' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
            'marca_foto_posicao' => ['nullable', 'in:none,top-left,top-right,bottom-left,bottom-right'],
            'marca_foto_tamanho' => ['nullable', 'integer', 'min:5', 'max:60'],
            'logo_lateral' => ['nullable', 'file', MediaService::PHOTO_RULE, 'max:'.config('portal.upload_max_kb')],
            'cabecalho_modo' => ['nullable', 'in:auto,logo_nome,nome'],
            'cabecalho_nome_posicao' => ['nullable', 'in:lado,embaixo'],
            'etiqueta_fundo' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'etiqueta_texto' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'etiqueta_opacidade' => ['nullable', 'integer', 'min:0', 'max:100'],
            'etiqueta_texto_opacidade' => ['nullable', 'integer', 'min:0', 'max:100'],
            'nome_cor' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'remove_nome_cor' => ['nullable', 'boolean'],
            'etiqueta_posicao' => ['nullable', 'in:'.implode(',', array_keys(CreditTag::POSITIONS))],
            'creditos_prontos' => ['nullable', 'string', 'max:5000'],
        ], [
            'favicon.mimes' => 'O ícone do site precisa ser uma imagem PNG, JPG ou WEBP (não use .ico nem .svg).',
            'favicon.max' => 'O ícone do site passa de 4 MB. Use um PNG quadrado de 512×512.',
            'favicon.uploaded' => 'O ícone não chegou ao servidor (arquivo grande demais para o limite de envio). Use um PNG quadrado de 512×512.',
        ]);
        $out = [];
        if ($request->has('cabecalho_modo')) {
            $out['site.cabecalho_modo'] = $request->input('cabecalho_modo', 'auto');
        }
        if ($request->has('cabecalho_nome_posicao')) {
            $out['site.cabecalho_nome_posicao'] = $request->input('cabecalho_nome_posicao') === 'embaixo' ? 'embaixo' : 'lado';
        }
        if ($request->has('etiqueta_opacidade')) {
            $out['site.etiqueta_opacidade'] = max(0, min(100, (int) $request->input('etiqueta_opacidade', 100)));
        }
        foreach (['alinha_pc', 'alinha_tab', 'alinha_cel'] as $a) {
            if ($request->has($a)) {
                $out['site.'.$a] = $request->input($a) === 'centro' ? 'centro' : 'esquerda';
            }
        }
        foreach (['gap_pc', 'gap_tab', 'gap_cel'] as $g) {
            if ($request->has($g)) {
                $out['site.'.$g] = in_array($request->input($g), ['padrao', 'medio', 'grande', 'extra'], true) ? $request->input($g) : 'padrao';
            }
        }
        if ($request->has('etiqueta_texto_opacidade')) {
            $out['site.etiqueta_texto_opacidade'] = max(0, min(100, (int) $request->input('etiqueta_texto_opacidade', 100)));
        }
        if ($request->boolean('remove_nome_cor')) {
            $out['site.nome_cor'] = null;
        } elseif ($request->filled('nome_cor')) {
            $out['site.nome_cor'] = $request->input('nome_cor');
        }
        if ($request->has('etiqueta_fundo')) {
            $out['site.etiqueta_fundo'] = $request->input('etiqueta_fundo', '#000000');
        }
        if ($request->has('creditos_prontos')) {
            $out['site.creditos_prontos'] = trim(strip_tags((string) $request->input('creditos_prontos')));
        }
        if ($request->has('etiqueta_posicao')) {
            $out['site.etiqueta_posicao'] = CreditTag::normalize($request->input('etiqueta_posicao'), 'bl');
        }
        if ($request->has('etiqueta_texto')) {
            $out['site.etiqueta_texto'] = $request->input('etiqueta_texto', '#ffffff');
        }
        if ($request->boolean('remove_logo_lateral')) {
            $out['site.logo_lateral'] = null;
        }
        if ($request->hasFile('logo_lateral')) {
            $out['site.logo_lateral'] = $media->store($request->file('logo_lateral'), $request->user(), null, null, 'marca')->path;
        }
        if ($request->has('marca_foto_posicao')) {
            $out['site.marca_foto_posicao'] = $request->input('marca_foto_posicao', 'none');
        }
        if ($request->has('marca_foto_tamanho')) {
            $out['site.marca_foto_tamanho'] = (int) $request->input('marca_foto_tamanho', 22);
        }
        if ($request->boolean('remove_marca_foto')) {
            $out['site.marca_foto'] = null;
        }
        if ($request->hasFile('marca_foto')) {
            $out['site.marca_foto'] = $media->store($request->file('marca_foto'), $request->user(), null, null, 'marca')->path;
        }
        foreach (['logo' => 'site.logo', 'logo_footer' => 'site.logo_footer', 'favicon' => 'site.favicon', 'og_image' => 'seo.og_image'] as $field => $key) {
            if ($request->boolean("remove_$field")) {
                $out[$key] = null;
            }
            if ($request->hasFile($field)) {
                $out[$key] = $media->store($request->file($field), $request->user(), null, null, 'marca')->path;
            }
        }

        return $out;
    }

    /** "site" => ["name" => "x"] vira "site.name" => "x" (o Laravel transforma os pontos dos campos em arrays). */
    private function flatten(array $values, string $prefix = ''): array
    {
        $out = [];
        foreach ($values as $k => $v) {
            $key = $prefix === '' ? (string) $k : $prefix.'.'.$k;
            if (is_array($v) && ! array_is_list($v) && count(explode('.', $key)) < 2) {
                $out += $this->flatten($v, $key);
            } else {
                $out[$key] = $v;
            }
        }

        return $out;
    }
}
