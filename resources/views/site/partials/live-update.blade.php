<article class="live-item {{ $u->is_pinned ? 'is-pinned' : '' }}" id="atualizacao-{{ $u->id }}" data-live-id="{{ $u->id }}">
    <time datetime="{{ $u->created_at->toIso8601String() }}">{{ $u->created_at->timezone(config('app.timezone'))->format('H\hi') }}@if ($u->is_pinned) · Fixado @endif</time>
    <div>
        @if ($u->title)<h3>{{ $u->title }}</h3>@endif
        @if ($u->image_path)<img src="{{ media_url($u->image_path, 'medium') }}" alt="" loading="lazy">@endif
        <div class="live-text">{!! \App\Support\HtmlSanitizer::plainText($u->body) !!}</div>
        @if ($u->user)<small>Por {{ $u->user->name }}</small>@endif
    </div>
</article>
