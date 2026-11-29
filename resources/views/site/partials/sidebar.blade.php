<aside class="sidebar">
    @ad('sidebar_top', $context ?? [])
    @if (($mostRead ?? collect())->isNotEmpty())
        <section class="box most-read">
            <h2 class="box-title">Mais lidas</h2>
            <ol>
                @foreach ($mostRead as $m)
                    <li><a href="{{ $m->url() }}">{{ $m->title }}</a></li>
                @endforeach
            </ol>
        </section>
    @endif
    @if (setting('newsletter.enabled', true))
        <section class="box">@include('site.partials.newsletter-form')</section>
    @endif
    <div class="sticky-ad">@ad('sidebar_sticky', $context ?? [])</div>
</aside>
