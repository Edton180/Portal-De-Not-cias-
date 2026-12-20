@extends('emails.layout')
@section('body')
<h1 style="font-size:20px;margin:0 0 12px">Confirme sua inscrição</h1>
<p style="line-height:1.5">Recebemos um pedido para enviar a newsletter do {{ setting('site.name') }} para este e-mail. Para confirmar, clique no botão:</p>
<p><a href="{{ route('newsletter.confirm', $subscriber->token) }}" style="display:inline-block;background:{{ theme('colors.primary') }};color:#fff;padding:12px 20px;border-radius:4px;text-decoration:none;font-weight:bold">Confirmar inscrição</a></p>
<p style="font-size:13px;color:#666">Se não foi você, ignore esta mensagem.</p>
@endsection
