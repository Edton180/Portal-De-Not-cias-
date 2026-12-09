@php
    $counts = (array) setting('social.counts', []);
    $nets = collect(\App\Http\Controllers\Admin\SettingController::SOCIALS)->filter(fn ($l, $k) => setting('social.'.$k) && ! empty($counts[$k]));
@endphp
@if ($nets->isNotEmpty())
<section class="home-sec sec-social"><div class="wrap">
    @include('site.home._head')
    <div class="social-counts">
        @foreach ($nets as $k => $label)
            <a class="social-count social-{{ $k }}" href="{{ setting('social.'.$k) }}" target="_blank" rel="noopener me">
                @include('site.partials.icon', ['n' => $k === 'whatsapp_channel' ? 'whatsapp' : $k, 'size' => 26])
                <strong>{{ $counts[$k] }}</strong><small>{{ $label }}</small>
            </a>
        @endforeach
    </div>
</div></section>
@endif
