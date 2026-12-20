@extends('admin.layouts.app')
@section('title', 'Organizar matérias')
@section('subtitle', 'Coloca matérias antigas (importadas) na editoria e nas tags certas, olhando o título e o texto.')
@section('content')
<div class="card">
    <p>Hoje o site tem <strong>{{ $total }}</strong> matéria(s): <strong>{{ $semEditoria }}</strong> sem editoria e <strong>{{ $semTags }}</strong> sem nenhuma tag. Esta ferramenta <strong>só preenche</strong>: nunca apaga tags nem tira matéria de uma editoria (a troca de editoria só acontece se você marcar a caixa abaixo).</p>
    <form method="get" action="{{ route('admin.organizar.index') }}">
        <input type="hidden" name="ver" value="1">
        <div class="field"><label>O que organizar</label>
            <select name="escopo">@foreach ($escopos as $k => $nome)<option value="{{ $k }}" @selected($f['escopo'] === $k)>{{ $nome }}</option>@endforeach</select></div>
        <div class="field" id="aj-organizar-regioes"><label>Cidades e regiões (separe por vírgula)</label>
            <textarea name="regioes" rows="3" maxlength="1500" placeholder="Tucuruí, Breu Branco, Marabá, Belém, Pará">{{ $f['regioes_texto'] }}</textarea>
            <small>Se o nome aparecer no título ou no texto, a matéria ganha uma tag com esse nome. As tags que já existem ({{ $tags }}) também são usadas.</small></div>
        <label class="check"><input type="checkbox" name="trocar" value="1" @checked($f['trocar'])> Também corrigir editoria errada (só quando o título deixa bem claro que é outro assunto)</label>
        <p><button class="btn">Ver o que vai mudar</button></p>
    </form>
    <p><small>Editorias ativas: {{ $editorias }}. A editoria é escolhida pelo nome dela e por palavras do assunto (ex.: prefeito, vereador → Política; preso, assalto → Polícia).</small></p>
</div>

@if ($lote)
    <div class="card">
        @if (count($lote['linhas']) === 0)
            <p class="empty">Nenhuma sugestão neste trecho ({{ $lote['varridas'] }} matéria(s) olhada(s)).@if (! $lote['fim']) Há mais matérias; veja o próximo lote.@else Terminou.@endif</p>
        @else
            <form method="post" action="{{ route('admin.organizar.aplicar') }}">@csrf
                <input type="hidden" name="escopo" value="{{ $f['escopo'] }}"><input type="hidden" name="depois" value="{{ $f['depois'] }}">
                <input type="hidden" name="proximo" value="{{ $lote['cursor'] }}">
                @if ($f['trocar'])<input type="hidden" name="trocar" value="1">@endif
                <div class="table-wrap"><table class="t">
                    <thead><tr><th></th><th>Matéria</th><th>Editoria</th><th>Tags a ligar</th></tr></thead>
                    @foreach ($lote['linhas'] as $l)
                        @php($p = $l['post']) @php($s = $l['sugestao'])
                        <tr>
                            <td><input type="checkbox" name="ids[]" value="{{ $p->id }}" checked></td>
                            <td>{{ \Illuminate\Support\Str::limit($p->title, 90) }}<br><small>{{ $p->published_at?->format('d/m/Y') }}</small></td>
                            <td>@if ($s['categoria']){{ $p->category?->name ?? 'sem editoria' }} → <strong>{{ $s['categoria']->name }}</strong>@else <small>{{ $p->category?->name ?? '—' }} (não muda)</small>@endif</td>
                            <td>{{ implode(', ', $s['tags']) ?: '—' }}</td>
                        </tr>
                    @endforeach
                </table></div>
                <p><button class="btn">Aplicar nas marcadas</button> <small>Desmarque as que você não quer mexer.</small></p>
            </form>
        @endif
        @if (! $lote['fim'] && $lote['cursor'])
            <p><a class="btn btn-ghost" href="{{ route('admin.organizar.index', array_filter(['escopo' => $f['escopo'], 'depois' => $lote['cursor'], 'trocar' => $f['trocar'] ? 1 : null, 'ver' => 1])) }}">Pular para o próximo lote</a></p>
        @endif
    </div>
@endif

<div class="card">
    <h3>Organizar tudo sozinho</h3>
    <p>Aplica as sugestões sem pedir uma a uma, em até 600 matérias por clique (para não travar a hospedagem). Se sobrar, é só clicar de novo.</p>
    <form method="post" action="{{ route('admin.organizar.auto') }}" data-confirm="Aplicar as sugestões automaticamente nesse grupo de matérias?">@csrf
        <input type="hidden" name="escopo" value="{{ $f['escopo'] }}"><input type="hidden" name="depois" value="{{ $f['depois'] }}">
        @if ($f['trocar'])<input type="hidden" name="trocar" value="1">@endif
        <button class="btn btn-ghost">Organizar tudo sozinho</button>
    </form>
</div>
@endsection
