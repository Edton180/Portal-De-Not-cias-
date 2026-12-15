<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Tests\Feature;

use App\Models\Ad;
use App\Models\Category;
use App\Services\AdService;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdsTest extends TestCase
{
    private function banner(array $attrs = []): Ad
    {
        @mkdir(public_path('uploads/banners'), 0755, true);
        $path = 'banners/teste-'.uniqid().'.gif';
        file_put_contents(public_path('uploads/'.$path), base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7'));

        return Ad::create(array_merge(['name' => 'Banner', 'position' => 'sidebar_top', 'type' => 'image', 'image_path' => $path, 'link_url' => 'https://example.com', 'width' => 300, 'height' => 250], $attrs));
    }

    public function test_image_banner_renders_and_counts_impression(): void
    {
        $this->makePost(); // página sem matéria não leva anúncio (política do Google)
        $ad = $this->banner();
        $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/ultimas-noticias')->assertOk()->assertSee('data-ad="'.$ad->id.'"', false)->assertDontSee('Publicidade');
        $this->assertSame(1, (int) $ad->fresh()->impressions);
        $this->assertSame(1, (int) DB::table('ad_stats_daily')->where('ad_id', $ad->id)->value('impressions'));
    }

    public function test_click_is_counted_and_redirects(): void
    {
        $ad = $this->banner();
        $this->withHeader('User-Agent', 'Mozilla/5.0')->get('/publicidade/'.$ad->id.'/clique')->assertRedirect('https://example.com');
        $this->assertSame(1, (int) $ad->fresh()->clicks);
    }

    public function test_paused_expired_and_scheduled_ads_do_not_show(): void
    {
        $paused = $this->banner(['is_active' => false]);
        $expired = $this->banner(['ends_at' => now()->subDay()]);
        $future = $this->banner(['starts_at' => now()->addDay()]);
        $capped = $this->banner(['max_impressions' => 10, 'impressions' => 10]);
        $html = $this->get('/ultimas-noticias')->getContent();
        foreach ([$paused, $expired, $future, $capped] as $ad) {
            $this->assertStringNotContainsString('data-ad="'.$ad->id.'"', $html);
        }
    }

    public function test_carousel_shows_all_ads_of_position(): void
    {
        $ads = collect(range(1, 5))->map(fn ($i) => $this->banner(['name' => "Slide $i", 'position' => 'home_carousel']));
        Settings::set(['ads.positions' => ['home_carousel' => ['mode' => 'carousel', 'interval' => 4]]]);
        $html = app(AdService::class)->render('home_carousel', ['home' => true]);
        $this->assertStringContainsString('data-ad-carousel', $html);
        $this->assertStringContainsString('data-interval="4"', $html);
        foreach ($ads as $ad) {
            $this->assertStringContainsString('data-ad="'.$ad->id.'"', $html);
        }
    }

    public function test_adsense_and_admanager_markup(): void
    {
        $this->makePost(); // página sem matéria não leva anúncio (política do Google)
        Settings::set(['ads.adsense_client' => 'ca-pub-1234567890123456']);
        Ad::create(['name' => 'AdSense', 'position' => 'sidebar_top', 'type' => 'adsense', 'adsense_slot' => '9876543210', 'adsense_format' => 'auto']);
        Ad::create(['name' => 'GAM', 'position' => 'list_top', 'type' => 'admanager', 'gam_unit' => '/123456/portal_topo', 'gam_sizes' => '728x90, 970x90']);
        $html = $this->get('/ultimas-noticias')->getContent();
        $this->assertStringContainsString('data-ad-slot="9876543210"', $html);
        $this->assertStringContainsString('adsbygoogle.js?client=ca-pub-1234567890123456', $html);
        $this->assertStringContainsString('"\/123456\/portal_topo"', $html);
        $this->assertStringContainsString('[[728,90],[970,90]]', $html);
        $this->assertStringContainsString('securepubads.g.doubleclick.net/tag/js/gpt.js', $html);
    }

    public function test_consent_mode_blocks_scripts_until_accept(): void
    {
        $this->makePost(); // página sem matéria não leva anúncio (política do Google)
        Settings::set(['ads.require_consent' => true]);
        Ad::create(['name' => 'Rede', 'position' => 'sidebar_top', 'type' => 'html', 'html' => '<div id="rede"></div><script src="https://rede.example/ad.js"></script>']);
        $html = $this->get('/ultimas-noticias')->getContent();
        $this->assertStringContainsString('<script type="text/plain" data-consent="ads" src="https://rede.example/ad.js">', $html);
    }

    public function test_category_and_device_targeting(): void
    {
        $post = $this->makePost();
        $other = Category::where('id', '!=', $post->category_id)->first();
        $only = $this->banner(['position' => 'article_after', 'category_ids' => [$other->id]]);
        $mobile = $this->banner(['position' => 'article_before', 'device' => 'mobile']);
        $html = $this->withHeader('User-Agent', 'Mozilla/5.0 (Windows NT 10.0)')->get($post->url())->getContent();
        $this->assertStringNotContainsString('data-ad="'.$only->id.'"', $html);
        $this->assertStringNotContainsString('data-ad="'.$mobile->id.'"', $html);
        $html = $this->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148')->get($post->url())->getContent();
        $this->assertStringContainsString('data-ad="'.$mobile->id.'"', $html);
    }

    public function test_inside_article_ad_after_configured_paragraph(): void
    {
        Settings::set(['ads.inside_paragraph' => 2, 'post.read_also' => false]);
        $ad = $this->banner(['position' => 'article_inside']);
        $post = $this->makePost();
        $html = $this->get($post->url())->getContent();
        $body = substr($html, strpos($html, 'post-body'));
        $this->assertMatchesRegularExpression('#<p>Segundo\.</p><div class="ad ad--article_inside#', $body);
        $this->assertStringContainsString('data-ad="'.$ad->id.'"', $body);
    }

    public function test_post_without_ads(): void
    {
        $ad = $this->banner(['position' => 'article_before']);
        $post = $this->makePost(['hide_ads' => true]);
        $this->get($post->url())->assertDontSee('data-ad="'.$ad->id.'"', false);
    }

    public function test_ads_can_be_disabled_globally(): void
    {
        $ad = $this->banner();
        Settings::set(['ads.enabled' => false]);
        $this->get('/ultimas-noticias')->assertDontSee('data-ad="'.$ad->id.'"', false);
    }
}
