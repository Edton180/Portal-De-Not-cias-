<section class="comments" id="comentarios">
    <h2 class="box-title">Comentários ({{ $comments->count() + $comments->sum(fn ($c) => $c->replies->count()) }})</h2>
    @if (session('status'))<p class="form-ok">{{ session('status') }}</p>@endif
    <form class="comment-form" method="post" action="{{ route('post.comment', [$post->category?->slug ?? 'noticias', $post->slug]) }}">
        @csrf
        <input type="hidden" name="t" value="{{ time() }}">
        <input type="hidden" name="parent_id" value="" data-reply-to>
        <input type="text" name="website" class="hp" tabindex="-1" autocomplete="off" aria-hidden="true">
        <p class="reply-note" data-reply-note hidden>Respondendo a <strong></strong> <button type="button" class="link" data-reply-cancel>cancelar</button></p>
        <textarea name="body" rows="4" required maxlength="3000" placeholder="Escreva seu comentário">{{ old('body') }}</textarea>
        <div class="form-row">
            <input type="text" name="name" required maxlength="80" placeholder="Seu nome" value="{{ old('name') }}">
            <input type="email" name="email" required maxlength="150" placeholder="Seu e-mail (não é publicado)" value="{{ old('email') }}">
        </div>
        <label class="check"><input type="checkbox" name="accept" value="1" required> Li e aceito a <a href="{{ route('page.show', setting('privacy.policy_page', 'politica-de-privacidade')) }}">política de privacidade</a>. Comentários ofensivos não são publicados.</label>
        @if ($errors->any())<div class="form-errors">@foreach ($errors->all() as $e)<p>{{ $e }}</p>@endforeach</div>@endif
        <button class="btn" type="submit">Enviar comentário</button>
    </form>
    <div class="comment-list">
        @foreach ($comments as $c)
            <article class="comment">
                <header><strong>{{ $c->name }}</strong> <time>{{ date_br($c->created_at) }}</time></header>
                <p>{!! nl2br(e($c->body)) !!}</p>
                <button type="button" class="link" data-reply="{{ $c->id }}" data-reply-name="{{ $c->name }}">Responder</button>
                @foreach ($c->replies as $r)
                    <article class="comment reply">
                        <header><strong>{{ $r->name }}</strong> <time>{{ date_br($r->created_at) }}</time></header>
                        <p>{!! nl2br(e($r->body)) !!}</p>
                    </article>
                @endforeach
            </article>
        @endforeach
    </div>
</section>
