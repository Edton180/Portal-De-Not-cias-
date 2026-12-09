@php($days = (array) ($g['days'] ?? []))
<div class="grade-row" data-grade-row>
    <div class="row">
        <div class="field"><label>Programa</label><input type="text" name="radio[grade][{{ $i }}][name]" value="{{ $g['name'] ?? '' }}" maxlength="80" placeholder="Comando da Madrugada"></div>
        <div class="field"><label>Locutor (opcional)</label><input type="text" name="radio[grade][{{ $i }}][host]" value="{{ $g['host'] ?? '' }}" maxlength="80" placeholder="Nome do locutor"></div>
    </div>
    <div class="row">
        <div class="field"><label>Começa</label><input type="time" name="radio[grade][{{ $i }}][from]" value="{{ $g['from'] ?? '' }}"></div>
        <div class="field"><label>Termina</label><input type="time" name="radio[grade][{{ $i }}][to]" value="{{ $g['to'] ?? '' }}"></div>
    </div>
    <div class="field"><label>Dias</label>
        @foreach (['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb'] as $d => $label)
            <label class="check" style="display:inline-flex;margin-right:10px"><input type="checkbox" name="radio[grade][{{ $i }}][days][]" value="{{ $d }}" @checked(in_array($d, $days))> {{ $label }}</label>
        @endforeach
    </div>
    @php($listas = \App\Models\RadioPlaylist::orderBy('name')->get())
    @if ($listas->isNotEmpty())
    <div class="field"><label>Lista de músicas deste programa (rádio própria)</label><select name="radio[grade][{{ $i }}][playlist]"><option value="">Lista padrão</option>@foreach ($listas as $l)<option value="{{ $l->id }}" @selected((int) ($g['playlist'] ?? 0) === $l->id)>{{ $l->name }}</option>@endforeach</select></div>
    @endif
    <div class="field"><label>Descrição (opcional)</label><input type="text" name="radio[grade][{{ $i }}][desc]" value="{{ $g['desc'] ?? '' }}" maxlength="200"></div>
    <button type="button" class="btn btn-sm" data-grade-del>Remover este programa</button>
    <hr>
</div>
