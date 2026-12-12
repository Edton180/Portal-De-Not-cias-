<section class="home-sec sec-opinion">
    <div class="wrap">
        @include('site.home._head', ['link' => route('opinion')])
        <div class="grid grid-4">@foreach ($items as $p)@include('site.partials.card', ['p' => $p, 'v' => 'opinion'])@endforeach</div>
    </div>
</section>
