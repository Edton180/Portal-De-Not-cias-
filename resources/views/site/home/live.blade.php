<section class="home-sec sec-live">
    <div class="wrap">
        @include('site.home._head')
        <div class="live-strip">
            @foreach ($items as $p)
                <a href="{{ $p->url() }}"><span class="badge-live">● Ao vivo</span> {{ $p->title }}</a>
            @endforeach
        </div>
    </div>
</section>
