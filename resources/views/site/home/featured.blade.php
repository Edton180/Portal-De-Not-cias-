<section class="home-sec sec-featured">
    <div class="wrap">
        @include('site.home._head')
        <div class="grid grid-{{ (int) $section->option('columns', 3) }}">
            @foreach ($items as $p)@include('site.partials.card', ['p' => $p, 'v' => 'medium'])@endforeach
        </div>
    </div>
</section>
