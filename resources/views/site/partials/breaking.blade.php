@if ($items->isNotEmpty())
    <div class="breaking" role="region" aria-label="Urgente">
        <div class="wrap breaking-in">
            <strong class="breaking-label">Urgente</strong>
            <div class="breaking-items" data-ticker>
                @foreach ($items as $b)
                    <a href="{{ $b->url() }}" class="{{ $loop->first ? 'on' : '' }}"><span class="breaking-time">{{ $b->published_at->timezone(config('app.timezone'))->format('H\hi') }}</span> {{ $b->title }}</a>
                @endforeach
            </div>
        </div>
    </div>
@endif
