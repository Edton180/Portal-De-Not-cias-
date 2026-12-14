@extends('admin.layouts.app')
@section('title', 'Olá, '.\Illuminate\Support\Str::before(auth()->user()->name, ' '))
@section('subtitle', 'Resumo do portal hoje, '.date_long_br().'.')
@section('actions')
    @if (auth()->user()->hasPermission('posts.create'))<a class="btn" href="{{ route('admin.posts.create') }}">Escrever notícia</a>@endif
@endsection
@section('content')
@php($canPosts = auth()->user()->hasPermission('posts.create') || auth()->user()->hasPermission('posts.edit_all'))
<div class="cards">
    <div class="stat" title="Conta uma leitura por visitante em cada notícia. Não conta a equipe logada nem robôs."><span>Leituras hoje</span><strong>{{ number_br($stats['views_today']) }}</strong><small>{{ number_br($stats['views_30']) }} nos últimos 30 dias</small></div>
    <div class="stat"><span>Publicadas hoje</span><strong>{{ $stats['today_posts'] }}</strong><small>{{ number_br($stats['published']) }} no total</small></div>
    <div class="stat {{ $stats['review'] ? 'alert-stat' : '' }}"><span>Aguardando revisão</span><strong>{{ $stats['review'] }}</strong>@if ($canPosts)<small><a href="{{ route('admin.posts.index', ['status' => 'review']) }}">ver fila</a></small>@endif</div>
    @if ($stats['comments'] !== null)<div class="stat {{ $stats['comments'] ? 'alert-stat' : '' }}"><span>Comentários para moderar</span><strong>{{ $stats['comments'] }}</strong><small><a href="{{ route('admin.comments.index') }}">moderar</a></small></div>@endif
    @if ($stats['tips'] !== null)<div class="stat {{ $stats['tips'] ? 'alert-stat' : '' }}"><span>Sugestões de leitores</span><strong>{{ $stats['tips'] }}</strong><small><a href="{{ route('admin.tips.index', ['status' => 'new']) }}">ver novas</a></small></div>@endif
    <div class="stat"><span>Anúncios veiculados hoje</span><strong>{{ number_br($stats['ad_impressions']) }}</strong><small>{{ number_br($stats['ad_clicks']) }} cliques{{ $stats['ad_impressions'] > 0 ? ' · '.number_format($stats['ad_clicks'] / $stats['ad_impressions'] * 100, 2, ',', '.').'%' : '' }}</small></div>
</div>

<div class="split">
    <div>
        <div class="card">
            <div class="card-h"><h2>Leituras nos últimos 30 dias</h2></div>
            @php($max = max(1, $days->max()))
            <div class="chart">
                @foreach ($days as $day => $v)
                    <div class="bar" style="height: {{ max(2, round($v / $max * 100)) }}%"><span>{{ \Illuminate\Support\Carbon::parse($day)->format('d/m') }}: {{ number_br($v) }}</span></div>
                @endforeach
            </div>
            <div class="chart-axis"><span>{{ \Illuminate\Support\Carbon::parse($days->keys()->first())->format('d/m') }}</span><span>hoje</span></div>
        </div>
        @if ($canPosts && $reviewQueue->isNotEmpty())
            <div class="card">
                <div class="card-h"><h2>Fila de revisão</h2><a href="{{ route('admin.posts.index', ['status' => 'review']) }}">ver todas</a></div>
                <div class="table-wrap"><table class="t">
                    @foreach ($reviewQueue as $p)
                        <tr><td class="title"><a href="{{ route('admin.posts.edit', $p) }}">{{ $p->title }}</a><small>por {{ $p->author?->name }} · {{ date_br($p->updated_at) }}</small></td><td class="actions"><a class="btn btn-sm" href="{{ route('admin.posts.edit', $p) }}">Revisar</a></td></tr>
                    @endforeach
                </table></div>
            </div>
        @endif
        @if ($canPosts)
        <div class="card">
            <div class="card-h"><h2>Minhas notícias recentes</h2><a href="{{ route('admin.posts.index', ['autor' => auth()->id()]) }}">ver todas</a></div>
            @forelse ($myPosts as $p)
                <div style="display:flex;justify-content:space-between;gap:10px;padding:8px 0;border-bottom:1px solid var(--bd)"><a href="{{ route('admin.posts.edit', $p) }}">{{ $p->title }}</a>@include('admin.partials.status', ['post' => $p])</div>
            @empty
                <p class="muted">Você ainda não escreveu nenhuma notícia.</p>
            @endforelse
        </div>
        @endif
    </div>
    <div>
        @if ($equipe->isNotEmpty())
        <div class="card">
            <div class="card-h"><h2>Equipe: último acesso</h2><a href="{{ route('admin.users.index') }}">ver todos</a></div>
            @foreach ($equipe as $m)
                @php($sa = $m->situacaoAcesso())
                <div style="display:flex;justify-content:space-between;gap:10px;padding:7px 0;border-bottom:1px solid var(--bd)"><span>{{ $m->name }}</span><span class="pill pill-{{ $sa['cor'] }}" @if ($sa['detalhe']) title="{{ $sa['detalhe'] }}" @endif>{{ $sa['rotulo'] }}</span></div>
            @endforeach
        </div>
        @endif
        <div class="card">
            <h2>Mais lidas hoje</h2>
            <ol class="rank-list">
                @forelse ($topPosts as $p)
                    <li><span class="n">{{ $loop->iteration }}</span><a href="{{ $p->url() }}" target="_blank" rel="noopener">{{ \Illuminate\Support\Str::limit($p->title, 70) }}</a><span class="v">{{ number_br($topViews[$p->id] ?? 0) }}</span></li>
                @empty
                    <li class="muted">Sem leituras registradas hoje.</li>
                @endforelse
            </ol>
        </div>
        @if ($scheduled->isNotEmpty())
            <div class="card">
                <h2>Agendadas</h2>
                @foreach ($scheduled as $p)
                    <p style="margin:8px 0"><a href="{{ route('admin.posts.edit', $p) }}">{{ $p->title }}</a><br><small class="muted">{{ $p->published_at->timezone(config('app.timezone'))->format('d/m \à\s H:i') }}</small></p>
                @endforeach
            </div>
        @endif
        <div class="card">
            <h2>Atalhos</h2>
            <p style="display:flex;flex-direction:column;gap:6px;margin:10px 0 0">
                @if (auth()->user()->hasPermission('home.manage'))<a href="{{ route('admin.home.index') }}">Organizar a página inicial</a>@endif
                @if (auth()->user()->hasPermission('ads.manage'))<a href="{{ route('admin.ads.create') }}">Cadastrar anúncio</a>@endif
                @if (auth()->user()->hasPermission('themes.manage'))<a href="{{ route('admin.themes.index') }}">Trocar o tema</a>@endif
                <a href="{{ route('home') }}" target="_blank" rel="noopener">Abrir o site</a>
            </p>
        </div>
    </div>
</div>
@endsection
