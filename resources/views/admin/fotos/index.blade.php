@extends('admin.layouts.app')
@section('title', 'Fotos repetidas nas matérias')
@section('subtitle', 'Tira a segunda cópia das fotos duplicadas que vieram do site antigo')
@section('content')
<div class="card" id="fotos-limpeza" data-iniciar="{{ route('admin.fotos.iniciar') }}" data-base="{{ route('admin.fotos.index') }}" data-total="{{ (int) \App\Models\Post::count() }}">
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

@endsection
