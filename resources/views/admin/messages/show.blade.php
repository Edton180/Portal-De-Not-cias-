@extends('admin.layouts.app')
@section('title', $message->subject ?: 'Mensagem')
@section('actions')<a class="btn btn-ghost" href="{{ route('admin.messages.index') }}">← Voltar</a>@endsection
@section('content')
<div class="card" style="max-width:820px">
    <p><strong>{{ $message->name }}</strong> · <a href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'Contato')) }}">{{ $message->email }}</a>@if ($message->phone) · {{ $message->phone }}@endif · {{ $message->created_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</p>
    @if ($message->extra)<table class="t" style="margin:10px 0">@foreach ($message->extra as $k => $v)<tr><th style="width:30%">{{ $k }}</th><td>{{ $v }}</td></tr>@endforeach</table>@endif
    <div style="white-space:pre-wrap;line-height:1.6;margin:14px 0">{{ $message->message }}</div>
    <a class="btn" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'Contato')) }}">Responder por e-mail</a>
    <form method="post" action="{{ route('admin.messages.destroy', $message) }}" data-confirm="Excluir esta mensagem?" style="display:inline">@csrf @method('DELETE')<button class="btn btn-danger">Excluir</button></form>
</div>
@endsection
