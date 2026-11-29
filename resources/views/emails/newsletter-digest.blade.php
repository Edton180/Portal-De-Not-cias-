@extends('emails.layout')
@section('body')
@if ($intro)<p style="line-height:1.5;margin:0 0 16px">{!! nl2br(e($intro)) !!}</p>@endif
@foreach ($posts as $p)
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 18px"><tr>
@if ($p->coverUrl('thumb'))<td width="130" valign="top" style="padding-right:12px"><a href="{{ $p->url() }}"><img src="{{ $p->coverUrl('thumb') }}" width="130" alt="" style="display:block;border-radius:4px"></a></td>@endif
<td valign="top"><div style="font-size:12px;color:{{ theme('colors.primary') }};font-weight:bold;text-transform:uppercase">{{ $p->kickerText() }}</div>
<a href="{{ $p->url() }}" style="font-size:17px;font-weight:bold;color:#1b1b1b;text-decoration:none;line-height:1.3">{{ $p->title }}</a>
<div style="font-size:14px;color:#555;line-height:1.4;margin-top:4px">{{ $p->summary(140) }}</div></td>
</tr></table>
@endforeach
@endsection
@section('footer')<a href="{{ route('newsletter.unsubscribe', $subscriber->token) }}" style="color:#777">Cancelar inscrição</a> · @endsection
