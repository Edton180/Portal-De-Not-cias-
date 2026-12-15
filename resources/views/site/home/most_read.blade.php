<section class="home-sec sec-most-read">
    <div class="wrap">
        @include('site.home._head', ['link' => route('most-read')])
        <ol class="ranking">
            @foreach ($items as $p)
                <li><span class="rank">{{ $loop->iteration }}</span>
                    <div><span class="kicker">{{ $p->kickerText() }}</span><a href="{{ $p->url() }}">{{ $p->title }}</a></div>
                </li>
            @endforeach
        </ol>
    </div>
</section>
