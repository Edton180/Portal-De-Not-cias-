<div class="carousel" data-carousel>
    <button class="car-btn car-prev" type="button" aria-label="Anterior" data-car-prev>‹</button>
    <div class="car-track" data-car-track>
        @foreach ($items as $p)<div class="car-item">@include('site.partials.card', ['p' => $p, 'v' => $v ?? 'medium', 'summary' => false])</div>@endforeach
    </div>
    <button class="car-btn car-next" type="button" aria-label="Próximo" data-car-next>›</button>
</div>
