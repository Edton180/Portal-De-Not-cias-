{{-- Ícone da aba: sempre o mesmo endereço RELATIVO (/favicon.ico), no mesmo domínio da página, que entrega o ícone escolhido em Configurações. O ?v= força o navegador a trocar o antigo.
     Usado em TODAS as páginas (site, painel, login, janela da rádio e páginas de erro); se o banco estiver fora do ar, cai no endereço simples. --}}
@php
    try {
        $favHref = route('favicon', [], false).'?v='.substr(md5((string) setting('site.favicon')), 0, 8);
    } catch (\Throwable) {
        $favHref = '/favicon.ico';
    }
@endphp
<link rel="icon" href="{{ $favHref }}">
<link rel="apple-touch-icon" href="{{ $favHref }}">
