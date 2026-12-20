@if (\App\Support\Installation::isComplete())
    @include('errors.404-site')
@else
<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Página não encontrada</title><body style="font-family:system-ui,sans-serif;max-width:560px;margin:12vh auto;padding:0 16px"><h1>Página não encontrada</h1><p><a href="/install">Ir para a instalação</a></p></body></html>
@endif
