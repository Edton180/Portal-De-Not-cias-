@extends('admin.layouts.app')
@section('title', 'Fontes automáticas')
@section('subtitle', 'Sites de onde o portal traz matérias sozinho, de tempos em tempos: feed RSS/Atom, site em WordPress ou mapa do site. A mesma matéria nunca entra duas vezes.')
@section('actions')<a class="btn" href="{{ route('admin.sources.create') }}">+ Nova fonte</a><script>
(() => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const MAX_ROUNDS = 40;
    document.querySelectorAll('[data-step-run]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const out = btn.parentElement.querySelector('[data-step-status]');
            const all = document.querySelectorAll('[data-step-run]');
            all.forEach((b) => (b.disabled = true));
            let total = 0;
            let errors = [];
            try {
                for (let round = 1; round <= MAX_ROUNDS; round++) {
                    out.textContent = `Buscando… ${total} nova(s) até agora`;
                    const res = await fetch(btn.dataset.stepRun, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
                    if (!res.ok) { throw new Error('O servidor respondeu com erro ' + res.status + '. Tente de novo em instantes.'); }
                    const r = await res.json();
                    total += r.created;
                    errors = errors.concat(r.errors || []);
                    // para quando não há mais nada a trazer ou quando uma etapa não trouxe nada
                    if (r.pending <= 0 || r.created === 0) { break; }
                }
                out.textContent = total ? `${total} matéria(s) nova(s) trazida(s).` : 'Nenhuma matéria nova.';
                if (errors.length) { out.textContent += ` ${errors.length} aviso(s): ${errors[0]}`; }
                setTimeout(() => window.location.reload(), 1500);
            } catch (e) {
                out.textContent = e.message;
                all.forEach((b) => (b.disabled = false));
            }
        });
    });
})();
</script>
@endsection
@section('content')
@if (session('import_errors'))
    <div class="alert warn"><strong>Avisos:</strong><ul>@foreach (session('import_errors') as $e)<li>{{ $e }}</li>@endforeach</ul></div>
@endif
@if (! $cron || $cron->lt(now()->subMinutes(5)))
    <div class="alert warn">O agendador (cron) não está rodando: as fontes só buscam sozinhas com ele. Enquanto isso, use o botão <b>Buscar agora</b>. A linha do cron está em <a href="{{ route('admin.system.index') }}">Sistema</a>.</div>
@endif
<div class="alert info">Traga matérias só de quem autoriza a reprodução: agências públicas e de governo (que liberam com crédito), parceiros e sites do próprio grupo. O crédito com link para a matéria original fica ligado por padrão, e as matérias entram como rascunho para a redação revisar.</div>

<div class="table-wrap"><table class="t">
    <thead><tr><th>Fonte</th><th class="hide-sm">Tipo</th><th>Frequência</th><th class="hide-sm">Última busca</th><th>Trazidas</th><th></th></tr></thead>
    @forelse ($sources as $s)
        <tr>
            <td class="title"><a href="{{ route('admin.sources.edit', $s) }}">{{ $s->name }}</a>
                <small>{{ \Illuminate\Support\Str::limit($s->url, 60) }}</small>
                @if (! $s->is_active)<span class="pill pill-gray">pausada</span>@endif</td>
            <td class="hide-sm small">{{ \App\Models\ImportSource::TYPES[$s->type] ?? $s->type }}<br><span class="muted">→ {{ $s->category?->name ?? 'editoria da fonte' }} · {{ ['draft' => 'rascunho', 'review' => 'revisão', 'published' => 'publicada'][$s->status] ?? $s->status }}</span></td>
            <td class="small">{{ \App\Models\ImportSource::FREQUENCIES[$s->frequency] ?? $s->frequency.' min' }}<br><span class="muted">até {{ $s->max_per_run }} por vez</span></td>
            <td class="hide-sm small">{{ $s->last_run_at ? $s->last_run_at->timezone(config('app.timezone'))->format('d/m H:i') : 'nunca' }}<br><span class="muted">{{ \Illuminate\Support\Str::limit((string) $s->last_status, 70) }}</span></td>
            <td><a href="{{ route('admin.posts.index', ['fonte' => $s->id]) }}">{{ number_format(max($s->posts_count, $s->total_imported), 0, ',', '.') }}</a></td>
            <td class="actions nowrap">
                <button type="button" class="btn btn-xs" data-step-run="{{ route('admin.sources.run.step', $s) }}" data-source="{{ $s->name }}">Buscar agora</button>
                <span class="small muted" data-step-status></span>
                <form method="post" action="{{ route('admin.sources.toggle', $s) }}" style="display:inline">@csrf<button class="btn btn-xs btn-ghost">{{ $s->is_active ? 'Pausar' : 'Ligar' }}</button></form>
            </td>
        </tr>
    @empty
        <tr><td colspan="6" class="empty">Nenhuma fonte ainda. Clique em <b>+ Nova fonte</b> e cole o endereço do feed ou do site.</td></tr>
    @endforelse
</table></div>

<div class="card" style="margin-top:18px">
    <h2>Como achar o endereço da fonte</h2>
    <ul class="help">
        <li><b>Feed RSS</b>: quase todo portal tem. Experimente o endereço do site seguido de <code>/feed</code>, <code>/rss</code> ou <code>/rss.xml</code>. Feeds por editoria trazem só o assunto que você quer.</li>
        <li><b>WordPress</b>: cole só o endereço do site (ex.: <code>https://agencia.exemplo.gov.br</code>). Vem o texto completo e a foto destacada.</li>
        <li><b>Mapa do site</b>: <code>/sitemap.xml</code> ou <code>/sitemap-news.xml</code>. Para sites sem feed; cada página é aberta e o texto é extraído.</li>
    </ul>
</div>
<script>
(() => {
    const token = document.querySelector('meta[name="csrf-token"]').content;
    const MAX_ROUNDS = 40;
    document.querySelectorAll('[data-step-run]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const out = btn.parentElement.querySelector('[data-step-status]');
            const all = document.querySelectorAll('[data-step-run]');
            all.forEach((b) => (b.disabled = true));
            let total = 0;
            let errors = [];
            try {
                for (let round = 1; round <= MAX_ROUNDS; round++) {
                    out.textContent = `Buscando… ${total} nova(s) até agora`;
                    const res = await fetch(btn.dataset.stepRun, { method: 'POST', headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
                    if (!res.ok) { throw new Error('O servidor respondeu com erro ' + res.status + '. Tente de novo em instantes.'); }
                    const r = await res.json();
                    total += r.created;
                    errors = errors.concat(r.errors || []);
                    // para quando não há mais nada a trazer ou quando uma etapa não trouxe nada
                    if (r.pending <= 0 || r.created === 0) { break; }
                }
                out.textContent = total ? `${total} matéria(s) nova(s) trazida(s).` : 'Nenhuma matéria nova.';
                if (errors.length) { out.textContent += ` ${errors.length} aviso(s): ${errors[0]}`; }
                setTimeout(() => window.location.reload(), 1500);
            } catch (e) {
                out.textContent = e.message;
                all.forEach((b) => (b.disabled = false));
            }
        });
    });
})();
</script>
@endsection
