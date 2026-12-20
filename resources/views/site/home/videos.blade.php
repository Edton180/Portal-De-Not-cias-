<section class="home-sec sec-videos">
    <div class="wrap">
        @include('site.home._head', ['link' => route('videos')])
        @include('site.home._carousel', ['items' => $items, 'v' => 'medium'])
    </div>
</section>
