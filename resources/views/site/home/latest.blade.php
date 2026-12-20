<section class="home-sec sec-latest">
    <div class="wrap with-side">
        <div>
            @include('site.home._head', ['link' => route('latest')])
            <div class="latest-list">
                @foreach ($items as $p)
                    @include('site.partials.card', ['p' => $p, 'v' => 'list', 'showCat' => true])
                    @if ($loop->iteration === 5)@ad('list_inside')@endif
                @endforeach
            </div>
        </div>
        @include('site.partials.sidebar', ['mostRead' => \App\Models\HomeSection::where('is_active', true)->where('type', 'most_read')->exists() ? collect() : app(\App\Services\NewsFeed::class)->mostRead(5), 'context' => ['home' => true]])
    </div>
</section>
