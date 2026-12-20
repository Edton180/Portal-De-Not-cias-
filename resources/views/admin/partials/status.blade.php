@php($label = $post->statusLabel())
<span class="pill pill-{{ $post->isScheduled() ? 'blue' : $post->status->color() }}">{{ $label }}</span>
