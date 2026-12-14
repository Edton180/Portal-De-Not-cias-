<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Configurações do portal guardadas no banco (tabela settings), com cache. Os valores padrão abaixo
 * valem enquanto a configuração não foi salva na tela Configurações.
 */
final class Settings
{
    private const CACHE_KEY = 'portal.settings';

    /** @var array<string, mixed>|null */
    private static ?array $loaded = null;

    public const DEFAULTS = [
        'site.name' => 'Portal de Notícias',
        'site.tagline' => 'Informação com credibilidade',
        'site.logo' => null,
        'site.logo_footer' => null,
        'site.marca_foto' => null,
        'site.cabecalho_modo' => 'auto',
        'site.logo_lateral' => null,
        'site.etiqueta_fundo' => '#000000',
        'site.etiqueta_texto' => '#ffffff',
        'site.etiqueta_opacidade' => 100,
        'site.etiqueta_texto_opacidade' => 100,
        'site.nome_cor' => null,
        'typo.post_font' => '',
        'typo.post_size' => '',
        'typo.editor_font' => '',
        'typo.sub_font' => '',
        'typo.sub_size' => '',
        'site.gap_pc' => 'padrao',
        'site.alinha_pc' => 'esquerda',
        'site.alinha_tab' => 'esquerda',
        'site.alinha_cel' => 'esquerda',
        'site.gap_tab' => 'padrao',
        'site.gap_cel' => 'padrao',
        'site.fim_ativo' => false,
        'site.fim_texto' => '',
        'site.fim_negrito' => true,
        'site.fim_fundo' => '#0b57d0',
        'site.fim_cor' => '#ffffff',
        'site.etiqueta_posicao' => 'bl',
        'site.marca_foto_posicao' => 'none',
        'site.marca_foto_tamanho' => 22,
        'site.favicon' => null,
        'site.email' => null,
        'site.phone' => null,
        'site.whatsapp' => null,
        'site.address' => null,
        'site.editor_in_chief' => null,
        'site.cnpj' => null,
        'site.copyright' => null,
        'site.rss_enabled' => true,

        // domínio e e-mail (só super admin)
        'site.url' => null,
        'site.force_https' => false,
        'site.canonical_redirect' => false,
        'mail.mailer' => null,
        'mail.host' => null,
        'mail.port' => 587,
        'mail.username' => null,
        'mail.password' => null,
        'mail.encryption' => 'tls',
        'mail.from_address' => null,
        'mail.from_name' => null,
        'mail.login_alert' => true,
        'mail.notify_to' => null,
        'mail.notify_tips' => true,
        'mail.notify_contact' => true,

        'contact.recipient' => null,
        'contact.intro' => 'Dúvidas, correções, sugestões ou anúncios: escreva para a redação.',
        'contact.subjects' => "Sugestão de pauta\nCorreção de matéria\nAnuncie\nOutros assuntos",
        'contact.fields' => [],
        'contact.success' => 'Mensagem enviada. A redação responde pelo e-mail informado.',
        'contact.show_phone' => true,

        'social.icons' => [],
        'social.titulo' => 'Nossas redes sociais',
        'ui.redes_materia' => true,
        'social.extra' => [],
        'social.facebook' => null,
        'social.instagram' => null,
        'social.x' => null,
        'social.youtube' => null,
        'social.tiktok' => null,
        'social.telegram' => null,
        'social.whatsapp_channel' => null,

        'seo.description' => 'As últimas notícias da sua região, do Brasil e do mundo.',
        'seo.keywords' => 'notícias, últimas notícias, política, economia, esportes',
        'seo.og_image' => null,
        'seo.google_verification' => null,
        'seo.bing_verification' => null,
        'seo.facebook_verification' => null,
        'seo.pinterest_verification' => null,
        'seo.yandex_verification' => null,
        'seo.tiktok_verification' => null,
        'seo.verify_meta' => null,
        'seo.verify_files' => null,
        'seo.news_publication' => null,

        'analytics.ga4' => null,
        'analytics.gtm' => null,
        'analytics.meta_pixel' => null,
        'analytics.google_ads' => null,
        'scripts.head' => null,
        'scripts.body' => null,

        'ads.enabled' => true,
        'ads.adsense_client' => null,
        'ads.adsense_auto' => false,
        'ads.adsense_head' => false,
        'ads.auto_off_home' => false,
        'ads.auto_off_post' => false,
        'ads.auto_off_list' => false,
        'ads.txt' => null,
        'ads.inside_paragraph' => 3,
        'ads.inside_repeat' => 0,
        'ads.inside_list' => '',
        'ads.popup_hours' => 12,
        'ads.padrao_adsense' => true,
        'ads.require_consent' => false,
        'ads.lazy' => true,
        'ads.hide_for_logged' => false,
        'ads.positions' => ['home_carousel' => ['mode' => 'carousel', 'interval' => 6], 'article_carousel' => ['mode' => 'carousel', 'interval' => 6]],

        'comments.mode' => 'native',
        'comments.moderation' => 'always',

        'privacy.cookie_banner' => true,
        'privacy.cookie_text' => 'Usamos cookies para melhorar sua experiência, medir a audiência e exibir anúncios. Você pode aceitar todos ou usar só os necessários.',
        'privacy.policy_page' => 'politica-de-privacidade',
        'privacy.accept_label' => 'Aceitar todos',
        'privacy.reject_label' => 'Só os necessários',
        'privacy.position' => 'bottom',
        'privacy.consent_days' => 180,
        'privacy.dpo_email' => null,

        'newsletter.enabled' => true,
        'tips.enabled' => true,

        'home.breaking_enabled' => true,
        'home.most_read_days' => 7,

        'post.related_count' => 4,
        'post.read_also' => true,
        'post.share_buttons' => true,

        // rádio online, TV ao vivo, clima, podcast e botões flutuantes (tudo desligado até ser configurado)
        'radio.enabled' => false,
        'radio.name' => null,
        'radio.stream' => null,
        'radio.program' => null,
        'radio.schedule' => null,
        'radio.logo' => null,
        'radio.mode' => 'stream',
        'radio.playlist' => null,
        'radio.shuffle' => false,
        'radio.skin' => 'moderno',
        'radio.color' => null,
        'radio.nowplaying_url' => null,
        'radio.grade' => [],
        'radio.request' => false,
        'radio.request_text' => 'Olá! Quero pedir uma música na rádio:',
        'radio.slogan' => null,
        'radio.live_on' => false,
        'radio.live_kind' => 'youtube',
        'radio.live_url' => null,
        'radio.live_title' => null,
        'radio.live_host' => null,
        'radio.live_playlist' => null,
        'radio.live_logo' => null,
        'radio.places' => [],
        'tv.enabled' => false,
        'tv.name' => null,
        'tv.source' => null,
        'tv.schedule' => null,
        'tv.places' => [],
        'weather.enabled' => false,
        'weather.city' => null,
        'weather.url' => null,
        'podcast.enabled' => false,
        'podcast.title' => null,
        'podcast.spotify' => null,
        'podcast.apple' => null,
        'podcast.youtube' => null,
        'podcast.other_url' => null,
        'podcast.other_label' => null,
        'float.whatsapp' => false,
        'float.whatsapp_text' => null,
        'float.side' => 'right',
        'float.notifications_url' => null,
        'social.counts' => [],

        // o que aparece no site (liga e desliga)
        'ui.show_date' => true,
        'ui.show_login' => true,
        'ui.card_estilo' => 'sobre',
        'ui.cantos_retos' => true,
        'ui.show_search' => true,
        'ui.footer_extra' => true,

        'theme.active' => 'aurora',
        'theme.custom' => [],
        'theme.custom_css' => null,
    ];

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            return $all[$key];
        }

        return $default ?? (self::DEFAULTS[$key] ?? null);
    }

    /** @return array<string, mixed> */
    public static function all(): array
    {
        if (self::$loaded !== null) {
            return self::$loaded;
        }

        try {
            $rows = Cache::rememberForever(self::CACHE_KEY, function (): array {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->pluck('value', 'key')->map(fn ($v) => self::decode($v))->all();
            });
        } catch (Throwable) {
            $rows = [];
        }

        return self::$loaded = array_merge(self::DEFAULTS, $rows);
    }

    /** @param array<string, mixed> $values */
    public static function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(['key' => $key], ['value' => json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)]);
        }
        self::flush();
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        self::$loaded = null;
        // nome do site e descrição aparecem no feed RSS
        \App\Services\RssFeed::bump();
    }

    private static function decode(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }
        $decoded = json_decode($value, true);

        return json_last_error() === JSON_ERROR_NONE ? $decoded : $value;
    }
}
