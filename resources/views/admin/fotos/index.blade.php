@extends('admin.layouts.app')
@section('title', 'Fotos repetidas nas matérias')
@section('subtitle', 'Tira a segunda cópia das fotos duplicadas que vieram do site antigo')
@section('content')
<div class="card" id="fotos-limpeza" data-iniciar="{{ route('admin.fotos.iniciar') }}" data-base="{{ route('admin.fotos.index') }}">
    <h2>Como funciona</h2>
    <ul class="help">
        <li>O site antigo guardava cada foto duas vezes (.webp e o original). Na importação, a capa e as fotos da galeria entraram em pares.</li>
        <li>A <strong>simulação</strong> só conta e mostra exemplos: não muda nada. Rode sempre ela primeiro.</li>
        <li>Só sai a <strong>segunda cópia</strong> de uma foto repetida logo em seguida (ou a capa repetida no começo do texto), e só depois de conferir o conteúdo dos dois arquivos. Galerias com fotos diferentes ficam intactas.</li>
        <li>Nenhum arquivo de foto é apagado e só o texto das matérias muda. Cada limpeza guarda o texto original e pode ser desfeita aqui mesmo.</li>
    </ul>
    <p><button class="btn" type="button" data-modo="simulacao">1. Rodar a simulação</button></p>
    <hr>
    <p class="small"><strong>2. Aplicar</strong> (libera depois de uma simulação completa, válida por 3 dias).</p>
    <label class="small"><input type="checkbox" data-backup> Já baixei o backup do banco e dos arquivos pelo painel da Hostinger (só baixar, nunca restaurar).</label>
    <p><button class="btn" type="button" data-modo="aplicar" @disabled(! $simulou)>Aplicar a limpeza</button> @unless($simulou)<span class="small muted">Rode a simulação primeiro.</span>@endunless</p>
    <div class="bar" style="height:10px;background:var(--border,#e3e3e3);border-radius:5px;overflow:hidden;margin:12px 0" hidden data-barbox><span data-bar style="display:block;height:100%;width:0;background:var(--primary,#c00)"></span></div>
    <p class="small" data-status></p>
</div>
<div class="card">
    <h2>Rodadas anteriores</h2>
    @forelse ($rodadas as $r)
        <p class="small">
            <strong>{{ $r['modo'] === 'aplicar' ? 'Limpeza' : 'Simulação' }}</strong> {{ $r['iniciada_em'] }} —
            {{ number_format($r['examinadas'], 0, ',', '.') }} matérias examinadas, {{ number_format($r['com_duplicacao'], 0, ',', '.') }} com foto repetida,
            {{ number_format($r['fotos_removidas'], 0, ',', '.') }} foto(s) {{ $r['modo'] === 'aplicar' ? 'removida(s)' : 'seriam removidas' }}
            @if ($r['nao_confirmadas']) · {{ $r['nao_confirmadas'] }} não confirmada(s) (arquivo ausente, não mexidas) @endif
            @if (! $r['terminada_em']) · <em>incompleta</em> @endif
            @if (! empty($r['desfeita_em'])) · <em>desfeita em {{ $r['desfeita_em'] }}</em>
            @elseif ($r['modo'] === 'aplicar' && $r['terminada_em'])
                · <button class="btn btn-ghost" type="button" data-desfazer="{{ $r['rodada'] }}">Desfazer</button>
            @endif
            <br><span class="muted">Código: {{ $r['rodada'] }}</span>
            @foreach (array_slice($r['exemplos'] ?? [], 0, 5) as $e)
                <br>· #{{ $e['id'] }} {{ $e['titulo'] }} ({{ $e['fotos_removidas'] }})
            @endforeach
        </p>
    @empty
        <p class="small muted">Nenhuma rodada ainda.</p>
    @endforelse
</div>
<script>
(function () {
  var box = document.getElementById('fotos-limpeza'); if (!box) return;
  var token = (document.querySelector('meta[name="csrf-token"]') || {}).content || '';
  var h = { 'X-CSRF-TOKEN': token, Accept: 'application/json', 'Content-Type': 'application/json' };
  var st = box.querySelector('[data-status]'), bar = box.querySelector('[data-bar]'), bb = box.querySelector('[data-barbox]');
  var total = {{ (int) \App\Models\Post::count() }};
  var fmt = function (n) { return Number(n || 0).toLocaleString('pt-BR'); };
  async function post(url, body) {
    var r = await fetch(url, { method: 'POST', headers: h, body: JSON.stringify(body || {}) });
    var j = await r.json().catch(function () { return {}; });
    if (!r.ok) throw new Error(j.erro || ('erro ' + r.status));
    return j;
  }
  box.querySelectorAll('[data-modo]').forEach(function (b) {
    b.addEventListener('click', async function () {
      var modo = b.dataset.modo;
      if (modo === 'aplicar' && !box.querySelector('[data-backup]').checked) { st.textContent = 'Marque a caixa confirmando o backup.'; return; }
      if (modo === 'aplicar' && !confirm('Aplicar a limpeza agora? O texto original de cada matéria alterada fica guardado e dá para desfazer.')) return;
      box.querySelectorAll('button').forEach(function (x) { x.disabled = true; });
      bb.hidden = false; bar.style.width = '0';
      try {
        var ini = await post(box.dataset.iniciar, { modo: modo, confirmo_backup: modo === 'aplicar' });
        var falhas = 0, r;
        while (true) {
          try { r = await post(box.dataset.base + '/' + ini.rodada + '/passo'); falhas = 0; }
          catch (e) { if (++falhas >= 5) throw e; st.textContent = 'Sem resposta, tentando de novo...'; await new Promise(function (ok) { setTimeout(ok, 3000); }); continue; }
          bar.style.width = Math.min(100, Math.round(r.examinadas / Math.max(1, total) * 100)) + '%';
          st.textContent = fmt(r.examinadas) + ' matérias examinadas · ' + fmt(r.com_duplicacao) + ' com foto repetida · ' + fmt(r.fotos_removidas) + (modo === 'aplicar' ? ' foto(s) removida(s)' : ' foto(s) seriam removidas');
          if (r.fim) break;
        }
        st.textContent += ' — concluído. Recarregando...';
        setTimeout(function () { location.reload(); }, 1200);
      } catch (e) {
        st.textContent = 'Parou: ' + e.message + '. Pode rodar de novo (nada é aplicado pela metade sem registro).';
        box.querySelectorAll('button').forEach(function (x) { x.disabled = false; });
      }
    });
  });
  document.querySelectorAll('[data-desfazer]').forEach(function (b) {
    b.addEventListener('click', async function () {
      if (!confirm('Desfazer esta limpeza? Devolve o texto original só das matérias que não foram editadas depois.')) return;
      b.disabled = true;
      try { var r = await post(box.dataset.base + '/' + b.dataset.desfazer + '/desfazer'); st.textContent = r.restauradas + ' matéria(s) restaurada(s), ' + r.ignoradas + ' ignorada(s).'; setTimeout(function () { location.reload(); }, 1200); }
      catch (e) { st.textContent = e.message; b.disabled = false; }
    });
  });
})();
</script>
@endsection
