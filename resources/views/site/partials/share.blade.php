{{-- Compartilhar e copiar link, como nos grandes portais. O link curto (/n/123) é o copiado. --}}
@php
    $url = $post->url();
    $short = route('post.short', $post->id);
    $text = $post->title;
@endphp
<div class="share" data-share data-url="{{ $url }}" data-title="{{ $text }}">
    <span class="share-label">Compartilhe</span>
    <a class="share-btn s-whatsapp" href="https://api.whatsapp.com/send?text={{ rawurlencode($text.' '.$url) }}" target="_blank" rel="noopener" aria-label="Compartilhar no WhatsApp">@include('site.partials.icon', ['n' => 'whatsapp'])</a>
    <a class="share-btn s-facebook" href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($url) }}" target="_blank" rel="noopener" aria-label="Compartilhar no Facebook">@include('site.partials.icon', ['n' => 'facebook'])</a>
    <a class="share-btn s-x" href="https://twitter.com/intent/tweet?text={{ rawurlencode($text) }}&url={{ rawurlencode($url) }}" target="_blank" rel="noopener" aria-label="Compartilhar no X">@include('site.partials.icon', ['n' => 'x'])</a>
    <a class="share-btn s-telegram" href="https://t.me/share/url?url={{ rawurlencode($url) }}&text={{ rawurlencode($text) }}" target="_blank" rel="noopener" aria-label="Compartilhar no Telegram">@include('site.partials.icon', ['n' => 'telegram'])</a>
    <a class="share-btn s-linkedin" href="https://www.linkedin.com/sharing/share-offsite/?url={{ rawurlencode($url) }}" target="_blank" rel="noopener" aria-label="Compartilhar no LinkedIn">@include('site.partials.icon', ['n' => 'linkedin'])</a>
    <a class="share-btn s-mail" href="mailto:?subject={{ rawurlencode($text) }}&body={{ rawurlencode($url) }}" aria-label="Enviar por e-mail">@include('site.partials.icon', ['n' => 'mail'])</a>
    <button type="button" class="share-btn s-copy" data-copy="{{ $short }}" aria-label="Copiar link">@include('site.partials.icon', ['n' => 'link'])<span>Copiar link</span></button>
    <button type="button" class="share-btn s-native" data-native-share aria-label="Mais opções" hidden>@include('site.partials.icon', ['n' => 'share'])</button>
    <span class="share-ok" data-copy-ok hidden>Link copiado!</span>
</div>
