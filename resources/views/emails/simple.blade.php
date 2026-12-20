@extends('emails.layout')
@section('body')
<h1 style="font-size:20px;margin:0 0 12px">{{ $heading }}</h1>
@foreach ($lines as $line)<p style="line-height:1.5;margin:0 0 10px">{{ $line }}</p>@endforeach
@if ($details)
<table role="presentation" cellpadding="0" cellspacing="0" style="margin:12px 0;font-size:14px">
@foreach ($details as $k => $v)<tr><td style="padding:4px 12px 4px 0;color:#666;vertical-align:top">{{ $k }}</td><td style="padding:4px 0;white-space:pre-wrap">{{ $v }}</td></tr>@endforeach
</table>
@endif
@if ($buttonUrl)<p style="margin:18px 0"><a href="{{ $buttonUrl }}" style="display:inline-block;background:{{ theme('colors.primary') }};color:#fff;padding:12px 20px;border-radius:4px;text-decoration:none;font-weight:bold">{{ $buttonText }}</a></p>@endif
@if ($footnote)<p style="font-size:13px;color:#666">{{ $footnote }}</p>@endif
@endsection
