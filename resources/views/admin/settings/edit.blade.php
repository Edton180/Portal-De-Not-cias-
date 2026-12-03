@extends('admin.layouts.app')
@section('title', 'Configurações')
@section('subtitle', 'Tudo o que muda o portal, sem mexer em arquivos.')
@section('content')
<nav class="tabs">
    @foreach ($tabs as $k => $l)
        @if (! in_array($k, ['codigos', 'dominio'], true) || auth()->user()->hasPermission('system.manage'))<a href="{{ route('admin.settings.edit', $k) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $l }}</a>@endif
    @endforeach
</nav>
@php($v = fn ($k) => old($k, setting($k)))
@php($chk = fn ($k) => (bool) setting($k))
<form class="card" method="post" action="{{ route('admin.settings.update', $tab) }}" enctype="multipart/form-data" style="max-width:980px">
    @csrf @method('PUT')
    @switch ($tab)
        @case('geral')
            <div class="row"><div class="field"><label>Nome do portal</label><input type="text" name="site[name]" value="{{ $v('site.name') }}" required></div><div class="field"><label>Slogan</label><input type="text" name="site[tagline]" value="{{ $v('site.tagline') }}"></div></div>
            <div class="row-3"><div class="field"><label>E-mail da redação</label><input type="email" name="site[email]" value="{{ $v('site.email') }}"></div><div class="field"><label>Telefone</label><input type="text" name="site[phone]" value="{{ $v('site.phone') }}"></div><div class="field"><label>WhatsApp da redação</label><input type="text" name="site[whatsapp]" value="{{ $v('site.whatsapp') }}" placeholder="(94) 99999-0000"><small>Aparece no "Envie sua notícia".</small></div></div>
            <div class="field"><label>Endereço</label><input type="text" name="site[address]" value="{{ $v('site.address') }}"></div>
            <div class="row"><div class="field"><label>Editor-chefe / responsável (expediente)</label><input type="text" name="site[editor_in_chief]" value="{{ $v('site.editor_in_chief') }}"></div><div class="field"><label>CNPJ</label><input type="text" name="site[cnpj]" value="{{ $v('site.cnpj') }}"></div></div>
            @break
        @case('marca')
            @foreach (['logo' => ['site.logo', 'Logo do cabeçalho', 'PNG com fundo transparente, cerca de 400×100.'], 'logo_footer' => ['site.logo_footer', 'Logo do rodapé (opcional)', 'Versão clara para fundo escuro.'], 'favicon' => ['site.favicon', 'Ícone do site (favicon)', 'PNG quadrado, 512×512.'], 'og_image' => ['seo.og_image', 'Imagem padrão para redes sociais', '1200×630, usada quando a página não tem imagem.']] as $field => [$key, $label, $hint])
                <div class="field" style="display:flex;gap:14px;align-items:center;border-bottom:1px solid var(--bd);padding-bottom:12px">
                    <div style="width:180px;height:70px;background:var(--bg);border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden">@if (setting($key))<img src="{{ media_url(setting($key), 'original') }}" alt="" style="max-height:66px">@else<span class="muted small">sem imagem</span>@endif</div>
                    <div style="flex:1"><label>{{ $label }}</label><input type="file" name="{{ $field }}" accept="image/*"><small>{{ $hint }}</small>@if (setting($key))<label class="check" style="margin-top:6px"><input type="checkbox" name="remove_{{ $field }}" value="1"> remover</label>@endif</div>
                </div>
            @endforeach
            <p class="help">Sem logo, o nome do portal aparece escrito com a fonte do tema.</p>
            @break
        @case('redes')
            <p class="help" style="margin-bottom:12px">Os ícones aparecem no topo e no rodapé. Deixe em branco o que não usar. Cada rede pode ter um ícone próprio (PNG ou SVG convertido em PNG, 64×64).</p>
            @php($icons = (array) setting('social.icons', []))
            @foreach (\App\Http\Controllers\Admin\SettingController::SOCIALS as $k => $l)
                <div class="row" style="align-items:end;border-bottom:1px solid var(--bd);padding-bottom:8px;margin-bottom:8px">
                    <div class="field" style="margin:0"><label>{{ $l }}</label><input type="url" name="social[{{ $k }}]" value="{{ $v('social.'.$k) }}" placeholder="https://"></div>
                    <div class="field" style="margin:0;display:flex;gap:8px;align-items:center">
                        @if (! empty($icons[$k]))<img src="{{ media_url($icons[$k], 'original') }}" alt="" style="width:28px;height:28px;object-fit:contain"><label class="check" style="margin:0"><input type="checkbox" name="remove_icon[{{ $k }}]" value="1"> usar o padrão</label>@endif
                        <span style="flex:1"><small>Ícone próprio (opcional)</small><input type="file" name="icon[{{ $k }}]" accept="image/*"></span>
                    </div>
                </div>
            @endforeach
            <h2 style="margin-top:16px">Adicionar outras redes ou links manualmente</h2>
            <p class="help">Use os campos abaixo para incluir qualquer rede ou link que não esteja na lista (Spotify, Google Notícias, aplicativo, rádio, Bluesky, Discord, etc.). Preencha nome + link e, se quiser, envie um ícone. Até 8 itens. Para remover, marque a caixa e salve.</p>
            @php($extra = array_values((array) setting('social.extra', [])))
            @for ($i = 0; $i < max(4, count($extra) + 1); $i++)
                <div class="row-4" style="align-items:end;margin-top:8px">
                    <div class="field" style="margin:0"><label>Nome da rede / link</label><input type="text" name="extra[{{ $i }}][name]" value="{{ $extra[$i]['name'] ?? '' }}" placeholder="Ex.: Spotify, Bluesky..."></div>
                    <div class="field" style="margin:0"><label>Link (URL completa)</label><input type="url" name="extra[{{ $i }}][url]" value="{{ $extra[$i]['url'] ?? '' }}" placeholder="https://"></div>
                    <div class="field" style="margin:0"><label>Ícone (opcional)</label>@if (! empty($extra[$i]['icon']))<img src="{{ media_url($extra[$i]['icon'], 'original') }}" alt="" style="width:24px;height:24px;margin-right:6px">@endif<input type="file" name="extra[{{ $i }}][icon]" accept="image/*"></div>
                    <div class="field" style="margin:0">@if (! empty($extra[$i]))<label class="check"><input type="checkbox" name="extra[{{ $i }}][remove]" value="1"> remover este</label>@endif</div>
                </div>
            @endfor
            @break
        @case('dominio')
            <h2>Domínio do site</h2>
            <div class="row" style="margin-top:10px">
                <div class="field"><label>Endereço principal do site</label><input type="url" name="site[url]" value="{{ $v('site.url') ?: config('app.url') }}" placeholder="https://www.seuportal.com.br"><small>Usado nos links das matérias, no mapa do site, no RSS, nos e-mails e para o Google. Depois de trocar o domínio no servidor (DNS), atualize aqui.</small></div>
                <div class="field"><label>&nbsp;</label><label class="check"><input type="checkbox" name="site[force_https]" value="1" @checked($chk('site.force_https'))> Forçar https em todos os links <small>Ligue quando o certificado SSL estiver ativo.</small></label>
                    <label class="check"><input type="checkbox" name="site[canonical_redirect]" value="1" @checked($chk('site.canonical_redirect'))> Levar todo acesso para o endereço principal <small>Quem entrar com ou sem "www", ou por http, vai para o endereço acima (redirecionamento 301, como o Google recomenda). Ligue depois de conferir que o endereço acima abre o site.</small></label></div>
            </div>
            <h2 style="margin-top:12px">E-mail do portal (recuperação de senha, avisos e newsletter)</h2>
            <div class="card" style="background:var(--bg);border:1px solid var(--bd);padding:12px 14px;margin:10px 0 14px;border-radius:8px">
                <strong>Como conectar Gmail ou Google Workspace</strong>
                <ol style="margin:8px 0 0 18px;padding:0;line-height:1.55">
                    <li>Entre em <a href="https://myaccount.google.com/security" target="_blank" rel="noopener">myaccount.google.com/security</a> com a conta que vai enviar os e-mails.</li>
                    <li>Ative a <b>verificação em duas etapas</b> (se ainda não estiver ativa).</li>
                    <li>Em Segurança, abra <b>Senhas de app</b> → escolha “E-mail” e “Outro (nome personalizado)” → digite o nome do portal → gere a senha.</li>
                    <li>Copie a senha de 16 caracteres (sem espaços).</li>
                    <li>Abaixo: escolha <b>SMTP</b> → em “Preencher com” selecione <b>Gmail / Google Workspace</b> → em Usuário coloque o e-mail completo → em Senha cole a senha de app → em E-mail remetente use o mesmo e-mail → salve e use “Enviar teste”.</li>
                </ol>
                <p class="help" style="margin:8px 0 0">Não existe botão “Conectar com Google” porque o Google exige senha de app para este tipo de envio (mais simples e estável que OAuth). Outlook, Hostinger, Zoho e outros também usam a mesma tela com o preset correspondente.</p>
            </div>
            <p class="help">Usado no aviso de login, na recuperação de senha, na newsletter e nos avisos à redação.</p>
            <div class="row-3" style="margin-top:10px">
                <div class="field"><label>Forma de envio</label><select name="mail[mailer]">
                    <option value="smtp" @selected(setting('mail.mailer') === 'smtp')>SMTP (Gmail, Workspace, Outlook, hospedagem)</option>
                    <option value="sendmail" @selected(setting('mail.mailer') === 'sendmail')>Sendmail do servidor</option>
                    <option value="log" @selected(! setting('mail.mailer') || setting('mail.mailer') === 'log')>Não enviar (só gravar no log)</option>
                </select></div>
                <div class="field" data-show-when="mail[mailer]:smtp"><label>Preencher com</label><select data-mail-preset><option value="">Escolha um provedor...</option>@foreach (\App\Support\MailConfig::PRESETS as $k => $pr)<option value="{{ $k }}" data-host="{{ $pr['host'] }}" data-port="{{ $pr['port'] }}" data-enc="{{ $pr['encryption'] }}">{{ $pr['label'] }}</option>@endforeach</select></div>
            </div>
            <div data-show-when="mail[mailer]:smtp">
                <div class="row-3">
                    <div class="field"><label>Servidor SMTP</label><input type="text" name="mail[host]" value="{{ $v('mail.host') }}" placeholder="smtp.gmail.com"></div>
                    <div class="field"><label>Porta</label><input type="number" name="mail[port]" value="{{ $v('mail.port') }}"></div>
                    <div class="field"><label>Segurança</label><select name="mail[encryption]">@foreach (['tls' => 'TLS (porta 587)', 'ssl' => 'SSL (porta 465)', 'none' => 'Nenhuma'] as $k => $l)<option value="{{ $k }}" @selected(setting('mail.encryption') === $k)>{{ $l }}</option>@endforeach</select></div>
                </div>
                <div class="row">
                    <div class="field"><label>Usuário (e-mail)</label><input type="text" name="mail[username]" value="{{ $v('mail.username') }}" autocomplete="off"></div>
                    <div class="field"><label>Senha {{ setting('mail.password') ? '(guardada; preencha só para trocar)' : '' }}</label><input type="password" name="mail[password]" autocomplete="new-password">@if (setting('mail.password'))<label class="check" style="margin-top:4px"><input type="checkbox" name="mail[clear_password]" value="1"> apagar a senha guardada</label>@endif<small>Fica criptografada no banco.</small></div>
                </div>
            </div>
            <div class="row">
                <div class="field"><label>E-mail remetente</label><input type="email" name="mail[from_address]" value="{{ $v('mail.from_address') }}" placeholder="noticias@seuportal.com.br"><small>No Gmail, use o mesmo e-mail do usuário.</small></div>
                <div class="field"><label>Nome do remetente</label><input type="text" name="mail[from_name]" value="{{ $v('mail.from_name') }}" placeholder="{{ setting('site.name') }}"></div>
            </div>
            <h2 style="margin-top:12px">Avisos</h2>
            <label class="check" style="margin-top:8px"><input type="checkbox" name="mail[login_alert]" value="1" @checked($chk('mail.login_alert'))> Avisar por e-mail a cada login no painel <small>A pessoa recebe data, IP e navegador, com link para trocar a senha se não foi ela.</small></label>
            <label class="check"><input type="checkbox" name="mail[notify_tips]" value="1" @checked($chk('mail.notify_tips'))> Avisar a redação quando chegar "Envie sua notícia"</label>
            <label class="check"><input type="checkbox" name="mail[notify_contact]" value="1" @checked($chk('mail.notify_contact'))> Avisar quando chegar mensagem do Fale conosco</label>
            <div class="field"><label>E-mails da redação que recebem os avisos</label><input type="text" name="mail[notify_to]" value="{{ $v('mail.notify_to') }}" placeholder="redacao@..., editor@..."><small>Separe por vírgula. Em branco = e-mail da redação (aba Geral).</small></div>
            @break
