{{-- Ícone da aba: sempre o mesmo endereço (/favicon.ico), que entrega o ícone escolhido em Configurações. O ?v= força o navegador a trocar o antigo. --}}
<link rel="icon" href="{{ route('favicon') }}?v={{ substr(md5((string) setting('site.favicon')), 0, 8) }}">
<link rel="apple-touch-icon" href="{{ route('favicon') }}?v={{ substr(md5((string) setting('site.favicon')), 0, 8) }}">
