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
use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\NewsTip;
use App\Models\Post;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $today = now()->toDateString();

        $series = DB::table('post_views_daily')->where('day', '>=', now()->subDays(29)->toDateString())
            ->groupBy('day')->selectRaw('day, SUM(views) as total')->pluck('total', 'day');
        $days = collect(range(29, 0))->map(fn ($d) => now()->subDays($d)->toDateString())
            ->mapWithKeys(fn ($d) => [$d => (int) ($series[$d] ?? 0)]);

        $topToday = DB::table('post_views_daily')->where('day', $today)->orderByDesc('views')->limit(8)->pluck('views', 'post_id');
        $topPosts = Post::with('category')->whereIn('id', $topToday->keys())->get()->sortByDesc(fn ($p) => $topToday[$p->id] ?? 0)->values();

        $adsToday = DB::table('ad_stats_daily')->where('day', $today)->selectRaw('COALESCE(SUM(impressions),0) as i, COALESCE(SUM(clicks),0) as c')->first();

        return view('admin.dashboard', [
            'stats' => [
                'today_posts' => Post::published()->where('published_at', '>=', now()->startOfDay())->count(),
                'published' => Post::published()->count(),
                'views_today' => (int) ($days[$today] ?? 0),
                'views_30' => (int) $days->sum(),
                'review' => Post::where('status', PostStatus::Review->value)->count(),
                'comments' => $user->hasPermission('comments.moderate') ? Comment::where('status', 'pending')->count() : null,
                'tips' => $user->hasPermission('messages.manage') ? NewsTip::where('status', 'new')->count() : null,
                'ad_impressions' => (int) ($adsToday->i ?? 0),
                'ad_clicks' => (int) ($adsToday->c ?? 0),
            ],
            'equipe' => $user->hasPermission('users.manage')
                ? \App\Models\User::query()->where('is_active', true)->get()->sortByDesc(fn ($u) => $u->ultimoAcesso()?->timestamp ?? 0)->values()
                : collect(),
            'days' => $days,
            'topPosts' => $topPosts,
            'topViews' => $topToday,
            'reviewQueue' => $user->hasPermission('posts.publish') ? Post::where('status', PostStatus::Review->value)->with('author')->latest('updated_at')->limit(6)->get() : collect(),
            'myPosts' => Post::where('user_id', $user->id)->latest('updated_at')->limit(6)->get(),
            'scheduled' => Post::where('status', PostStatus::Published->value)->where('published_at', '>', now())->orderBy('published_at')->limit(5)->get(),
        ]);
    }
}
