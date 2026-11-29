<form class="newsletter-form {{ ($compact ?? false) ? 'is-compact' : '' }}" action="{{ route('newsletter.subscribe') }}" method="post">
    @csrf
    @unless ($compact ?? false)
        <h3>Receba as principais notícias no seu e-mail</h3>
        <p>Um resumo com o que importa, sem spam. Cancele quando quiser.</p>
    @else
        <label class="nl-title" for="nl-email-{{ $uid = uniqid() }}">Newsletter</label>
    @endunless
    <div class="nl-row">
        <input type="email" name="email" id="nl-email-{{ $uid ?? 'x' }}" required placeholder="Seu e-mail" autocomplete="email">
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <button class="btn" type="submit">Assinar</button>
    </div>
    @if (session('newsletter'))<p class="form-ok">{{ session('newsletter') }}</p>@endif
</form>
