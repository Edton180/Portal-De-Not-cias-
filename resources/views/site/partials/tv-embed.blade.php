{{-- Player da TV ao vivo: iframe (YouTube e outros) ou vídeo HLS (.m3u8). --}}
@php($tv = \App\Support\LiveMedia::tv())
@if ($tv)
    <div class="tv-frame">
        @if ($tv['type'] === 'hls')
            <video controls playsinline preload="none" data-hls="{{ $tv['src'] }}" aria-label="{{ setting('tv.name') ?: 'TV ao vivo' }}"></video>
        @else
            <iframe src="{{ $tv['src'] }}" title="{{ setting('tv.name') ?: 'TV ao vivo' }}" loading="lazy" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen referrerpolicy="strict-origin-when-cross-origin"></iframe>
        @endif
    </div>
@endif
