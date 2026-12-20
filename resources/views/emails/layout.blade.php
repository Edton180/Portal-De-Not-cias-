<!doctype html>
<html lang="pt-BR"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"></head>
<body style="margin:0;background:#f2f2f2;font-family:Arial,Helvetica,sans-serif;color:#1b1b1b">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f2f2f2"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#fff;border-radius:6px;overflow:hidden">
<tr><td style="background:{{ theme('colors.header_bg') }};color:{{ theme('colors.header_text') }};padding:18px 24px;font-size:22px;font-weight:bold">{{ setting('site.name') }}</td></tr>
<tr><td style="padding:24px">@yield('body')</td></tr>
<tr><td style="padding:16px 24px;font-size:12px;color:#777;border-top:1px solid #eee">@yield('footer'){{ setting('site.name') }} · <a href="{{ url('/') }}" style="color:#777">{{ parse_url(url('/'), PHP_URL_HOST) }}</a></td></tr>
</table></td></tr></table>
</body></html>
