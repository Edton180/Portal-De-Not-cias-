@extends('admin.layouts.app')
@section('title', 'Fale conosco')
@section('subtitle', 'Mensagens enviadas pelo formulário de contato do site.')
@section('content')
<div class="table-wrap"><table class="t">
    <thead><tr><th>De</th><th>Assunto</th><th class="hide-sm">Recebida</th><th></th></tr></thead>
    @forelse ($messages as $m)
        <tr style="{{ $m->read_at ? '' : 'font-weight:700' }}"><td>{{ $m->name }}<br><span class="muted small">{{ $m->email }}</span></td><td><a href="{{ route('admin.messages.show', $m) }}">{{ $m->subject ?: \Illuminate\Support\Str::limit($m->message, 60) }}</a></td><td class="hide-sm">{{ date_br($m->created_at) }}</td><td class="actions"><a class="btn btn-xs" href="{{ route('admin.messages.show', $m) }}">Abrir</a></td></tr>
    @empty
        <tr><td colspan="4" class="empty">Nenhuma mensagem.</td></tr>
    @endforelse
</table></div>
{{ $messages->links() }}
@endsection
