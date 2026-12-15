@extends('admin.layouts.app')
@section('title', 'Configurações')
@section('subtitle', 'Tudo o que muda o portal, sem mexer em arquivos.')
@section('content')
<nav class="tabs">
    @foreach ($tabs as $k => $l)
        @if (! in_array($k, ['codigos', 'dominio'], true) || auth()->user()->hasPermission('system.manage'))<a href="{{ route('admin.settings.edit', $k) }}" class="{{ $tab === $k ? 'on' : '' }}">{{ $l }}</a>@endif
    @endforeach
</nav>
@include('admin.settings._guia')
@php($v = fn ($k) => old($k, setting($k)))
@php($chk = fn ($k) => (bool) setting($k))
<form class="card" method="post" action="{{ route('admin.settings.update', $tab) }}" enctype="multipart/form-data" style="max-width:980px">
    @csrf @method('PUT')
    @switch ($tab)
        @case('geral')
            <div class="row"><div class="field"><label>Nome do portal</label><input type="text" name="site[name]" value="{{ $v('site.name') }}" required></div><div class="field"><label>Slogan</label><input type="text" name="site[tagline]" value="{{ $v('site.tagline') }}"></div></div>
            <div class="row-3"><div class="field"><label>E-mail da redação</label><input type="email" name="site[email]" value="{{ $v('site.email') }}"></div><div class="field"><label>Telefone</label><input type="text" name="site[phone]" value="{{ $v('site.phone') }}"></div><div class="field"><label>WhatsApp da redação</label><input type="text" name="site[whatsapp]" value="{{ $v('site.whatsapp') }}" placeholder="(94) 99999-0000"><small>Aparece no "Envie sua notícia".</small></div></div>
            <div class="field"><label>Endereço</label><input type="text" name="site[address]" value="{{ $v('site.address') }}"></div>
            <div class="field"><label>Texto de direitos reservados (rodapé)</label><input type="text" name="site[copyright]" value="{{ $v('site.copyright') }}" maxlength="200" placeholder="© {ano} {{ setting('site.name') }}. Todos os direitos reservados."><small>Deixe vazio para usar o texto padrão (© ano, nome do portal e "Todos os direitos reservados"). Use <code>{ano}</code> para o ano atual aparecer sozinho.</small></div>
            <div class="row"><div class="field"><label>Editor-chefe / responsável (expediente)</label><input type="text" name="site[editor_in_chief]" value="{{ $v('site.editor_in_chief') }}"></div><div class="field"><label>CNPJ</label><input type="text" name="site[cnpj]" value="{{ $v('site.cnpj') }}"></div></div>
            @break
        @case('marca')
            @foreach (['logo' => ['site.logo', 'Logo do cabeçalho', 'PNG com fundo transparente, cerca de 400×100.'], 'logo_footer' => ['site.logo_footer', 'Logo do rodapé (opcional)', 'Versão clara para fundo escuro.'], 'favicon' => ['site.favicon', 'Ícone do site (favicon)', 'PNG quadrado, 512×512, até 4 MB (não use .ico nem .svg). Sem ícone enviado, o navegador mostra o ícone padrão do sistema.'], 'og_image' => ['seo.og_image', 'Imagem padrão para redes sociais', '1200×630, usada quando a página não tem imagem.']] as $field => [$key, $label, $hint])
                <div class="field" style="display:flex;gap:14px;align-items:center;border-bottom:1px solid var(--bd);padding-bottom:12px">
                    <div style="width:180px;height:70px;background:var(--bg);border-radius:8px;display:flex;align-items:center;justify-content:center;overflow:hidden">@if (setting($key))<img src="{{ media_url(setting($key), 'original') }}" alt="" style="max-height:66px">@else<span class="muted small">sem imagem</span>@endif</div>
                    <div style="flex:1"><label>{{ $label }}</label><input type="file" name="{{ $field }}" accept="image/*"><small>{{ $hint }}</small>@if (setting($key))<label class="check" style="margin-top:6px"><input type="checkbox" name="remove_{{ $field }}" value="1"> remover</label>@endif</div>
                </div>
            @endforeach
            <p class="help">Sem logo, o nome do portal aparece escrito com a fonte do tema.</p>
            <div class="card" style="margin-top:18px;padding:14px">
                <h3 id="aj-cabecalho" style="margin:0 0 6px">Cabeçalho do site</h3>
                <p class="help">Escolha o que aparece no topo: o logo, o nome do site, ou os dois. Você também pode colocar um segundo logo (logo corrido) ao lado do principal.</p>
                <div class="row" style="align-items:center">
                    <div class="field"><label>O que mostrar</label>
                        <select name="cabecalho_modo">
                            @foreach (['auto' => 'Automático (logo, ou nome se não houver logo)', 'logo_nome' => 'Logo e nome do site', 'nome' => 'Só o nome do site (fonte do tema)'] as $modo => $rotulo)
                                <option value="{{ $modo }}" @selected(old('cabecalho_modo', setting('site.cabecalho_modo')) === $modo)>{{ $rotulo }}</option>
                            @endforeach
                        </select></div>
                    <div class="field"><label>Onde fica o nome (com logo e nome)</label>
                        <select name="cabecalho_nome_posicao">
                            @foreach (['lado' => 'Na frente do logo, ao lado', 'embaixo' => 'Embaixo do logo'] as $pos => $rotulo)
                                <option value="{{ $pos }}" @selected(old('cabecalho_nome_posicao', setting('site.cabecalho_nome_posicao', 'lado')) === $pos)>{{ $rotulo }}</option>
                            @endforeach
                        </select></div>
                    <div class="field"><label>Cor do nome do site (quando aparece ao lado do logo ou sozinho)</label><input type="color" name="nome_cor" value="{{ old('nome_cor', setting('site.nome_cor') ?: '#0b57d0') }}">
                        <label class="check" style="margin-top:6px"><input type="checkbox" name="remove_nome_cor" value="1" @checked(! setting('site.nome_cor'))> usar a cor do tema</label></div>
                    <div class="field"><label>Logo ao lado (logo corrido, opcional)</label><input type="file" name="logo_lateral" accept="image/*">
                        @if (setting('site.logo_lateral'))<label class="check" style="margin-top:6px"><input type="checkbox" name="remove_logo_lateral" value="1"> remover</label><img src="{{ media_url(setting('site.logo_lateral'), 'original') }}" alt="" style="max-height:40px;margin-top:6px">@endif</div>
                </div>
            </div>
            <div class="card" style="margin-top:18px;padding:14px">
                <h3 id="aj-etiqueta" style="margin:0 0 6px">Etiqueta de crédito nas fotos</h3>
                <p class="help">A etiqueta aparece em cima da foto (capa e fotos do texto) com o crédito ou direitos autorais. O texto é escrito em cada matéria.</p>
                <div class="row" style="align-items:center">
                    <div class="field"><label>Cor do fundo</label><input type="color" name="etiqueta_fundo" value="{{ old('etiqueta_fundo', setting('site.etiqueta_fundo')) }}"></div>
                    <div class="field"><label>Cor do texto</label><input type="color" name="etiqueta_texto" value="{{ old('etiqueta_texto', setting('site.etiqueta_texto')) }}"></div>
                    <div class="field"><label>Visibilidade da cor do fundo: <output data-range-out>{{ (int) old('etiqueta_opacidade', setting('site.etiqueta_opacidade', 100)) }}</output>%</label><input type="range" min="0" max="100" step="5" name="etiqueta_opacidade" value="{{ (int) old('etiqueta_opacidade', setting('site.etiqueta_opacidade', 100)) }}" data-range><small>100% = cor cheia; menos deixa a foto aparecer por baixo.</small></div>
                    <h4 id="aj-logo-posicao" style="margin:14px 0 4px">Espaço e posição do logo e do nome do portal</h4>
                    <p class="help">Cada aparelho tem a sua própria escolha: o <b>espaço</b> entre o logo e o nome, e se o logo (com o nome) fica à <b>esquerda</b> ou <b>centralizado</b> no cabeçalho. Vale para todos os temas. <b data-aparelho-agora></b></p>
                    <div class="row-3">
                    @foreach (['cel' => 'Celular|telas até 768 px', 'tab' => 'Tablet|telas de 769 a 1100 px', 'pc' => 'Computador|telas de 1101 px ou mais'] as $ap => $apNome)
                        @php([$apTitulo, $apFaixa] = explode('|', $apNome))
                        <div class="field" data-aparelho-box="{{ $ap }}" style="background:var(--surface-2,#f4f6f8);border-radius:8px;padding:10px"><strong>{{ $apTitulo }}</strong> <small>({{ $apFaixa }})</small>
                            <label>Espaço entre logo e nome</label><select name="gap_{{ $ap }}">@foreach (['padrao' => 'Padrão', 'medio' => 'Médio', 'grande' => 'Grande', 'extra' => 'Extra grande'] as $kk => $ll)<option value="{{ $kk }}" @selected(setting('site.gap_'.$ap, 'padrao') === $kk)>{{ $ll }}</option>@endforeach</select>
                            <label>Posição do logo</label><select name="alinha_{{ $ap }}"><option value="esquerda" @selected(setting('site.alinha_'.$ap, 'esquerda') !== 'centro')>À esquerda (padrão)</option><option value="centro" @selected(setting('site.alinha_'.$ap, 'esquerda') === 'centro')>Centralizado</option></select></div>
                    @endforeach
                    </div>
                    <div class="field"><label>Visibilidade da cor da letra: <output data-range-out>{{ (int) old('etiqueta_texto_opacidade', setting('site.etiqueta_texto_opacidade', 100)) }}</output>%</label><input type="range" min="0" max="100" step="5" name="etiqueta_texto_opacidade" value="{{ (int) old('etiqueta_texto_opacidade', setting('site.etiqueta_texto_opacidade', 100)) }}" data-range></div>
                    <div class="field"><label>Posição padrão da etiqueta</label><select name="etiqueta_posicao">@foreach (\App\Support\CreditTag::POSITIONS as $code => $rotulo)<option value="{{ $code }}" @selected(old('etiqueta_posicao', setting('site.etiqueta_posicao')) === $code)>{{ $rotulo }}</option>@endforeach</select></div>
                </div>
                <div style="margin-top:10px"><span style="display:inline-block;padding:4px 9px;border-radius:4px;background:{{ setting('site.etiqueta_fundo') }};color:{{ setting('site.etiqueta_texto') }};font-size:12px">Reprodução</span> <small class="muted">exemplo com as cores salvas</small></div>
                <p class="help">Vale para a capa e para as fotos do texto. Em cada matéria dá para escolher outra posição para a capa.</p>
                <div class="field" style="margin-top:10px"><label>Créditos prontos (um por linha)</label>
                    <textarea name="creditos_prontos" rows="5" placeholder="Reprodução&#10;Divulgação&#10;Foto: Arquivo pessoal">{{ old('creditos_prontos', implode("\n", \App\Support\CreditTag::presets())) }}</textarea>
                    <small>Aparecem como sugestão ao digitar o crédito da capa e das fotos do texto. Crie, edite ou apague à vontade; o crédito de cada foto continua podendo ser qualquer texto.</small></div>
            </div>
            <div class="card" style="margin-top:18px;padding:14px">
                <h3 id="aj-marcadagua" style="margin:0 0 6px">Marca d'água na foto da matéria</h3>
                <p class="help">Logo colocado por cima da foto de capa, em um dos cantos. Use PNG com fundo transparente. O crédito da foto pode ficar no canto oposto.</p>
                <div class="row" style="align-items:center">
                    <div class="field"><label>Arquivo da marca</label><input type="file" name="marca_foto" accept="image/*">
                        @if (setting('site.marca_foto'))<label class="check" style="margin-top:6px"><input type="checkbox" name="remove_marca_foto" value="1"> remover</label>@endif</div>
                    <div class="field"><label>Posição</label>
                        <select name="marca_foto_posicao">
                            @foreach (['none' => 'Não mostrar', 'top-left' => 'Canto superior esquerdo', 'top-right' => 'Canto superior direito', 'bottom-left' => 'Canto inferior esquerdo', 'bottom-right' => 'Canto inferior direito'] as $pos => $rotulo)
                                <option value="{{ $pos }}" @selected(old('marca_foto_posicao', setting('site.marca_foto_posicao')) === $pos)>{{ $rotulo }}</option>
                            @endforeach
                        </select></div>
                    <div class="field"><label>Tamanho (% da largura da foto)</label><input type="number" name="marca_foto_tamanho" min="5" max="60" value="{{ old('marca_foto_tamanho', setting('site.marca_foto_tamanho')) }}"></div>
                </div>
                @if (setting('site.marca_foto'))<img src="{{ media_url(setting('site.marca_foto'), 'original') }}" alt="" style="max-height:50px;margin-top:8px">@endif
            </div>
            @break
        @case('redes')
            <p class="help" style="margin-bottom:12px">Os ícones aparecem no topo e no rodapé. Deixe em branco o que não usar. Cada rede pode ter um ícone próprio (PNG ou SVG convertido em PNG, 64×64).</p>
            <div id="aj-redes-materia" class="row" style="align-items:end;border-bottom:1px solid var(--bd);padding-bottom:8px;margin-bottom:12px">
                <div class="field" style="margin:0"><label>Título do bloco no fim de cada matéria</label><input type="text" name="titulo" maxlength="60" value="{{ old('titulo', setting('social.titulo', 'Nossas redes sociais')) }}"></div>
                <label class="check" style="margin:0"><input type="checkbox" name="redes_materia" value="1" @checked(setting('ui.redes_materia', true))> Mostrar este bloco no fim das matérias</label>
            </div>
            @php($icons = (array) setting('social.icons', []))
            @foreach (\App\Http\Controllers\Admin\SettingController::SOCIALS as $k => $l)
                <div class="row" style="align-items:end;border-bottom:1px solid var(--bd);padding-bottom:8px;margin-bottom:8px">
                    <div class="field" style="margin:0"><label>{{ $l }}</label><input type="url" name="social[{{ $k }}]" value="{{ $v('social.'.$k) }}" placeholder="https://"></div>
                    <div class="field" style="margin:0;max-width:150px"><label>Seguidores (opcional)</label><input type="text" name="counts[{{ $k }}]" value="{{ old('counts.'.$k, ((array) setting('social.counts', []))[$k] ?? '') }}" placeholder="44k" maxlength="14"></div>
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
        @case('contato')
            <div class="field"><label>Texto de abertura</label><input type="text" name="contact[intro]" value="{{ $v('contact.intro') }}" maxlength="500"></div>
            <div class="row">
                <div class="field"><label>Assuntos (um por linha)</label><textarea name="contact[subjects]" rows="5">{{ $v('contact.subjects') }}</textarea><small>Em branco = campo de assunto livre.</small></div>
                <div>
                    <div class="field"><label>Quem recebe o aviso (opcional)</label><input type="email" name="contact[recipient]" value="{{ $v('contact.recipient') }}"><small>Em branco = e-mails da redação (aba Domínio e e-mail).</small></div>
                    <div class="field"><label>Mensagem depois do envio</label><input type="text" name="contact[success]" value="{{ $v('contact.success') }}"></div>
                    <label class="check"><input type="checkbox" name="contact[show_phone]" value="1" @checked($chk('contact.show_phone'))> Mostrar o campo Telefone/WhatsApp</label>
                </div>
            </div>
            <h2 style="margin-top:12px">Campos extras</h2>
            <p class="help">Nome, e-mail, assunto e mensagem sempre aparecem. Acrescente outros (até 12): cidade, empresa, tipo de anúncio...</p>
            @php($fields = array_values((array) setting('contact.fields', [])))
            <div class="table-wrap" style="margin-top:8px"><table class="t">
                <thead><tr><th>Rótulo</th><th>Tipo</th><th>Opções (para lista)</th><th>Obrigatório</th></tr></thead>
                @for ($i = 0; $i < max(4, count($fields) + 2); $i++)
                    <tr>
                        <td><input type="text" name="fields[{{ $i }}][label]" value="{{ $fields[$i]['label'] ?? '' }}" maxlength="80"></td>
                        <td><select name="fields[{{ $i }}][type]">@foreach (['text' => 'Texto', 'textarea' => 'Texto longo', 'email' => 'E-mail', 'tel' => 'Telefone', 'number' => 'Número', 'date' => 'Data', 'select' => 'Lista de opções', 'checkbox' => 'Caixa de marcar'] as $k => $l)<option value="{{ $k }}" @selected(($fields[$i]['type'] ?? 'text') === $k)>{{ $l }}</option>@endforeach</select></td>
                        <td><input type="text" name="fields[{{ $i }}][options]" value="{{ $fields[$i]['options'] ?? '' }}" placeholder="opção 1; opção 2"></td>
                        <td><input type="checkbox" name="fields[{{ $i }}][required]" value="1" @checked($fields[$i]['required'] ?? false)></td>
                    </tr>
                @endfor
            </table></div>
            <p class="help">Para apagar um campo, deixe o rótulo em branco.</p>
            @break
        @case('seo')
            <div class="field"><label>Descrição do portal (Google)</label><textarea name="seo[description]" rows="2" maxlength="300">{{ $v('seo.description') }}</textarea></div>
            <div class="field"><label>Palavras-chave</label><input type="text" name="seo[keywords]" value="{{ $v('seo.keywords') }}"></div>
            <div class="row"><div class="field"><label>Google Search Console (código de verificação)</label><input type="text" name="seo[google_verification]" value="{{ $v('seo.google_verification') }}"><small>Só o código do content="...".</small></div><div class="field"><label>Bing Webmaster (verificação)</label><input type="text" name="seo[bing_verification]" value="{{ $v('seo.bing_verification') }}"></div></div>
            <h2 style="margin-top:16px">Verificação de propriedade do site</h2>
            <p class="help">Cada serviço pede um jeito de provar que o site é seu. Aqui cabem todos: etiquetas no topo do site e arquivos na raiz. Para o <b>Google AdSense</b> veja a aba Anúncios (a etiqueta e o código dele vão sozinhos).</p>
            <div class="row">
                <div class="field"><label>Facebook / Meta (verificação de domínio)</label><input type="text" name="seo[facebook_verification]" value="{{ $v('seo.facebook_verification') }}"><small>Só o código do content="...".</small></div>
                <div class="field"><label>Pinterest</label><input type="text" name="seo[pinterest_verification]" value="{{ $v('seo.pinterest_verification') }}"></div>
            </div>
            <div class="row">
                <div class="field"><label>Yandex</label><input type="text" name="seo[yandex_verification]" value="{{ $v('seo.yandex_verification') }}"></div>
                <div class="field"><label>TikTok (site)</label><input type="text" name="seo[tiktok_verification]" value="{{ $v('seo.tiktok_verification') }}"></div>
            </div>
            <div class="field"><label>Outras etiquetas meta de verificação</label><textarea name="seo[verify_meta]" rows="3" maxlength="3000" placeholder='&lt;meta name="nome" content="codigo"&gt;'>{{ $v('seo.verify_meta') }}</textarea><small>Uma por linha, exatamente como o serviço mostrou. Só etiquetas meta simples são aceitas.</small></div>
            <div class="field"><label>Arquivos de verificação na raiz do site</label><textarea name="seo[verify_files]" rows="3" maxlength="20000" placeholder="google1a2b3c4d5e6f.html">{{ $v('seo.verify_files') }}</textarea><small>Uma linha por arquivo: <code>nome.html</code> (para o Google, o conteúdo certo sai sozinho) ou <code>nome.html =&gt; conteúdo</code>. Fica em {{ url('/') }}/nome.html. Não vale para robots.txt, ads.txt nem sitemap.xml.</small></div>
            <div class="field"><label>Nome da publicação no Google Notícias</label><input type="text" name="seo[news_publication]" value="{{ $v('seo.news_publication') }}"><small>Mapa do Google Notícias: {{ route('sitemap.news') }} · Mapa do site: {{ route('sitemap') }}</small></div>
            <label class="check" style="margin-top:6px"><input type="checkbox" name="site[rss_enabled]" value="1" @checked($chk('site.rss_enabled'))> Feed RSS ligado <small>Endereço: {{ route('feed') }} (e /feed/nome-da-editoria). Desligado, o feed some do site (links "RSS" e a tag para leitores de feed) e o endereço passa a responder "não encontrado".</small></label>
            <h2 style="margin-top:16px">Audiência</h2>
            <div class="row-3" style="margin-top:10px"><div class="field"><label>Google Analytics 4</label><input type="text" name="analytics[ga4]" value="{{ $v('analytics.ga4') }}" placeholder="G-XXXXXXX"></div><div class="field"><label>Google Tag Manager</label><input type="text" name="analytics[gtm]" value="{{ $v('analytics.gtm') }}" placeholder="GTM-XXXX"></div><div class="field"><label>Meta Pixel (Facebook)</label><input type="text" name="analytics[meta_pixel]" value="{{ $v('analytics.meta_pixel') }}"></div></div>
            <div class="row"><div class="field"><label>Google Ads (tag de conversão/remarketing)</label><input type="text" name="analytics[google_ads]" value="{{ $v('analytics.google_ads') }}" placeholder="AW-123456789"><small>Para campanhas do portal no Google Ads medirem visitas e assinaturas.</small></div></div>
            <p class="help">Com a barra de cookies ligada (aba Privacidade), esses códigos só rodam depois que o leitor aceita.</p>
            @break
        @case('anuncios')
            @php($cobertura = app(\App\Services\AdService::class)->coberturaDasMaterias())
            @php($clienteAds = trim((string) setting('ads.adsense_client')))
            @php($conformidade = \App\Support\ConformidadeAdsense::verificar())
            <div class="card" id="aj-conformidade" style="margin:0 0 12px;padding:14px">
                <strong>Conferência das políticas do Google AdSense</strong>
                <p class="help" style="margin:6px 0">Confere o que o sistema consegue verificar. Isso não garante aprovação: quem decide é o Google. Lista completa em <code>docs/adsense-conformidade.md</code>.</p>
                <ul class="help" style="margin:0 0 0 18px">
                    @foreach ($conformidade as $c)
                        <li><b style="color:{{ ['ok' => '#1a7f37', 'atencao' => '#b3261e', 'pendente' => '#9a6700'][$c['estado']] }}">{{ ['ok' => 'Conforme', 'atencao' => 'Corrigir', 'pendente' => 'Depende de você'][$c['estado']] }}</b> · {{ $c['titulo'] }}: {{ $c['detalhe'] }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="card" id="aj-google-codigo" style="margin:0 0 12px;padding:14px">
                <strong>1. Licença e verificação do Google AdSense</strong>
                <p class="help" style="margin:6px 0 8px">No AdSense, em <b>Sites › seu site › Verificar propriedade</b>, o Google mostra um código (um <code>&lt;script ...&gt;</code> ou uma <code>&lt;meta ...&gt;</code>). <b>Cole esse código inteiro aqui embaixo e clique em Salvar.</b> O sistema tira o seu ID (<code>ca-pub-...</code>), coloca o código no topo de todas as páginas e deixa a metatag pronta. Depois volte ao AdSense e clique em <b>Verificar</b>.</p>
                <div class="field"><label>Colar o código do Google</label><textarea name="ads[google_codigo]" rows="3" maxlength="3000" placeholder='&lt;script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-..." crossorigin="anonymous"&gt;&lt;/script&gt;'></textarea>@error('ads.google_codigo')<small style="color:#b3261e">{{ $message }}</small>@enderror<small>Vale o código do método "Snippet de código do AdSense", o da "Metatag" ou até só o ID. Não precisa mexer em arquivos do site.</small></div>
                <ul class="help" style="margin:8px 0 0 18px">
                    <li>ID salvo: @if ($clienteAds !== '')<b>{{ $clienteAds }}</b>@else <b>ainda não informado</b>@endif.</li>
                    <li>Se o Google pedir o <b>ads.txt</b>: o endereço já existe em <a href="{{ url('/ads.txt') }}" target="_blank" rel="noopener">{{ url('/ads.txt') }}</a> e é preenchido sozinho com o seu ID. Não precisa criar arquivo.</li>
                    <li>Passo a passo completo: no <a href="{{ route('admin.manual.index') }}#google-adsense">Manual › Licença e verificação do Google AdSense</a>.</li>
                </ul>
            </div>
            <div class="card" id="aj-anuncios-materias" style="margin:0 0 12px;padding:14px">
                <strong>2. Anúncios nas matérias</strong>
                <p class="help" style="margin:6px 0 8px">Portal de notícias vive das matérias: cada notícia deve ter anúncio. O Google pode escolher os lugares sozinho (anúncios automáticos) e você ainda pode fixar blocos no meio do texto.</p>
                <ul class="help" style="margin:0 0 8px 18px">
                    <li>Anúncios automáticos do Google nas notícias: @if ($cobertura['auto'])<b style="color:#1a7f37">ligados</b> (o Google escolhe onde: no meio do texto, nas laterais e em faixas)@else<b style="color:#b3261e">desligados</b>@endif.</li>
                    <li>Blocos dentro do texto: {{ $cobertura['dentro'] }}.</li>
                    @foreach ($cobertura['posicoes'] as $p)
                        <li>{{ $p['rotulo'] }}: <b>{{ $p['qtd'] > 0 ? $p['qtd'].' no ar' : 'nenhum' }}</b></li>
                    @endforeach
                    @if ($cobertura['desligadas'] > 0)<li><b>{{ $cobertura['desligadas'] }}</b> matéria(s) estão com os anúncios desligados na própria matéria (opção "Sem anúncios" no editor).</li>@endif
                </ul>
                @if ($cobertura['sem_anuncio'])
                    <p class="help" style="color:#b3261e"><b>Atenção:</b> hoje as matérias estão sem nenhum anúncio. Clique no botão abaixo para ligar os anúncios do Google em todas elas.</p>
                @elseif ($cobertura['auto'] && $cobertura['manuais'] === 0)
                    <p class="help">Só os anúncios automáticos aparecem nas matérias. Se quiser blocos fixos no meio do texto, crie um anúncio do Google na posição "Notícia: dentro do texto".</p>
                @endif
                <button class="btn" type="submit" name="ligar_materias" value="1">Ligar anúncios do Google em todas as matérias</button>
                <small class="help" style="display:block;margin-top:4px">Liga os anúncios automáticos em todas as páginas, coloca o código no topo e, se ainda estiver em "só uma vez", repete o bloco dentro do texto a cada 4 parágrafos. Precisa do ID do AdSense (caixa acima). Quem escolhe os pontos exatos é o Google; para ajustar, use o AdSense em Anúncios › Por site › Editar.</small>
            </div>
            <label class="check"><input type="checkbox" name="ads[enabled]" value="1" @checked($chk('ads.enabled'))> Mostrar anúncios no site <small>Desligado, nenhum anúncio aparece (nem AdSense).</small></label>
            <div class="row" style="margin-top:10px">
                <div class="field"><label>ID de editor do Google AdSense</label><input type="text" name="ads[adsense_client]" value="{{ $v('ads.adsense_client') }}" placeholder="ca-pub-1234567890123456"><small>Em AdSense › Conta › Informações da conta.</small></div>
            </div>
            <label class="check"><input type="checkbox" name="ads[adsense_auto]" value="1" @checked($chk('ads.adsense_auto'))> Usar anúncios automáticos do AdSense (Auto ads) <small>Carrega o script do AdSense em todas as páginas; o Google escolhe onde mostrar.</small></label>
            <label class="check"><input type="checkbox" name="ads[adsense_head]" value="1" @checked($chk('ads.adsense_head'))> Colocar o código do AdSense no topo de todas as páginas <small>Necessário para o Google verificar o site ("Snippet de código do AdSense") e para os anúncios automáticos. Pode deixar ligado.</small></label>
            <div class="field" style="margin-top:6px"><label>Não usar os anúncios automáticos do Google em:</label>
                <label class="check"><input type="checkbox" name="ads[auto_off_home]" value="1" @checked($chk('ads.auto_off_home'))> Página inicial</label>
                <label class="check"><input type="checkbox" name="ads[auto_off_post]" value="1" @checked($chk('ads.auto_off_post'))> Notícias</label>
                <label class="check"><input type="checkbox" name="ads[auto_off_list]" value="1" @checked($chk('ads.auto_off_list'))> Editorias, tags, busca e outras páginas</label>
                <small>Vale quando os anúncios automáticos estão ligados (caixa acima ou um anúncio do tipo "anúncios automáticos").</small></div>
            @php($cli = trim((string) setting('ads.adsense_client')))
            @php($arqAds = public_path('ads.txt'))
            <div class="card" id="aj-adsense-status" style="margin:10px 0;padding:12px">
                <strong>Conferência do AdSense</strong>
                <ul class="help" style="margin:8px 0 0 18px">
                    <li>ID de editor: @if ($cli !== '')<b>{{ $cli }}</b> (salvo)@else <b>não informado</b>: sem ele nada do AdSense funciona.@endif</li>
                    <li>Etiqueta de verificação (metatag): @if ($cli !== '')<b>já está em todas as páginas</b>, serve para o método "Metatag" do Google.@else depende do ID.@endif</li>
                    <li>Código no topo (método "Snippet de código do AdSense"): <b>{{ $chk('ads.adsense_head') || $chk('ads.adsense_auto') ? 'ligado' : 'desligado' }}</b>.</li>
                    <li>ads.txt: @if ($cli !== '')<a href="{{ url('/ads.txt') }}" target="_blank" rel="noopener">{{ url('/ads.txt') }}</a> deve mostrar a linha <code>google.com, {{ str_replace('ca-', '', $cli) }}, DIRECT, f08c47fec0942fa0</code>.@else precisa do ID.@endif
                        @if (is_file($arqAds) && $cli !== '' && ! str_contains((string) @file_get_contents($arqAds), str_replace('ca-', '', $cli)))<br><b style="color:#b3261e">Atenção: existe um arquivo ads.txt solto na pasta pública do site sem a linha do seu AdSense, e ele tem prioridade sobre o do sistema. Renomeie ou apague esse arquivo pelo gerenciador de arquivos da hospedagem (só ele, nada mais).</b>@endif</li>
                </ul>
            </div>
            <label class="check"><input type="checkbox" name="ads[require_consent]" value="1" @checked($chk('ads.require_consent'))> Só carregar redes de anúncio depois que o leitor aceitar os cookies (LGPD) <small>Banners próprios aparecem sempre.</small></label>
            <label id="aj-banner-padrao" class="check"><input type="checkbox" name="ads[padrao_adsense]" value="1" @checked($v('ads.padrao_adsense'))> Mostrar todos os banners nos tamanhos padrão do Google AdSense <small>(728x90, 970x250, 300x250, 336x280, 300x600, 320x100...). O sistema escolhe o tamanho mais parecido com a imagem; nada é esticado. Vale para os banners do AdSense e para os que você cadastra.</small></label>
                <label class="check"><input type="checkbox" name="ads[lazy]" value="1" @checked($chk('ads.lazy'))> Carregar banners só quando aparecerem na tela (mais rápido)</label>
            <label class="check"><input type="checkbox" name="ads[hide_for_logged]" value="1" @checked($chk('ads.hide_for_logged'))> Esconder anúncios para quem está logado no painel</label>
            <div class="row-3" style="margin-top:10px">
                <div class="field"><label>Anúncio dentro do texto: depois do parágrafo</label><input type="number" name="ads[inside_paragraph]" min="1" max="30" value="{{ $v('ads.inside_paragraph') }}"></div>
                <div class="field"><label>Repetir a cada (parágrafos)</label><input type="number" name="ads[inside_repeat]" min="0" max="30" value="{{ $v('ads.inside_repeat') }}"><small>0 = só uma vez.</small></div>
                <div class="field"><label>Janela (popup) some depois de (horas)</label><input type="number" name="ads[popup_hours]" min="1" max="720" value="{{ $v('ads.popup_hours') }}"></div>
            </div>
            <div class="field"><label>Parágrafos específicos (ex.: 2, 5, 9)</label><input type="text" name="ads[inside_list]" value="{{ $v('ads.inside_list') }}" placeholder="2, 5, 9"><small>Se preencher, usa estes em vez do “depois do parágrafo”.</small></div>
            <div class="field"><label>Conteúdo do ads.txt</label><textarea name="ads[txt]" rows="4">{{ $v('ads.txt') }}</textarea><small>Aparece em /ads.txt. Em branco = só a linha do AdSense se houver ID.</small></div>
            @break
        @case('conteudo')
            <div class="row">
                <div class="field"><label>Comentários</label><select name="comments[mode]">@foreach (['native' => 'Nativos do portal', 'off' => 'Desligados'] as $k => $l)<option value="{{ $k }}" @selected(setting('comments.mode') === $k)>{{ $l }}</option>@endforeach</select></div>
                <div class="field"><label>Moderação</label><select name="comments[moderation]">@foreach (['always' => 'Sempre revisar', 'first' => 'Só o primeiro de cada e-mail'] as $k => $l)<option value="{{ $k }}" @selected(setting('comments.moderation') === $k)>{{ $l }}</option>@endforeach</select></div>
            </div>
            <div class="row-3">
                <div class="field"><label>Mais lidas: quantos dias</label><input type="number" name="home[most_read_days]" min="1" max="60" value="{{ $v('home.most_read_days') }}"></div>
                <div class="field"><label>Matérias relacionadas</label><input type="number" name="post[related_count]" min="0" max="12" value="{{ $v('post.related_count') }}"></div>
            </div>
            <div class="card" style="margin:14px 0;padding:14px">
                <h3 id="aj-fonte-texto" style="margin:0 0 6px">Fonte e tamanho padrão do texto</h3>
                <p class="help">Vale para todas as matérias que não tiverem fonte e tamanho próprios (cada matéria pode escolher os dela no editor). Em branco = o do tema.</p>
                <div class="row-3">
                    <div class="field"><label>Fonte do texto das matérias</label><select name="typo[post_font]"><option value="">Padrão do tema</option>@foreach (config('themes.fonts') as $k => $f)<option value="{{ $k }}" @selected(setting('typo.post_font') === $k)>{{ $f['label'] }}</option>@endforeach</select></div>
                    <div class="field"><label>Tamanho do texto das matérias</label><select name="typo[post_size]"><option value="">Padrão do tema (19 px)</option>@foreach ([15, 16, 17, 18, 19, 20, 21, 22, 24, 26] as $n)<option value="{{ $n }}" @selected((int) setting('typo.post_size') === $n)>{{ $n }} px</option>@endforeach</select></div>
                    <div class="field"><label>Fonte do editor (ao escrever)</label><select name="typo[editor_font]"><option value="">Serifada (padrão)</option>@foreach (config('themes.fonts') as $k => $f)<option value="{{ $k }}" @selected(setting('typo.editor_font') === $k)>{{ $f['label'] }}</option>@endforeach</select></div>
                </div>
            </div>
            <div class="card" style="margin:14px 0;padding:14px">
                <h3 id="aj-fonte-sub" style="margin:0 0 6px">Fonte e tamanho padrão da linha fina (subtítulo)</h3>
                <p class="help">Vale automaticamente para todas as matérias, novas e antigas, que não tiverem fonte e tamanho próprios da linha fina. Em branco = o do tema.</p>
                <div class="row">
                    <div class="field"><label>Fonte da linha fina</label><select name="typo[sub_font]"><option value="">Padrão do tema</option>@foreach (config('themes.fonts') as $k => $f)<option value="{{ $k }}" @selected(setting('typo.sub_font') === $k)>{{ $f['label'] }}</option>@endforeach</select></div>
                    <div class="field"><label>Tamanho da linha fina</label><select name="typo[sub_size]"><option value="">Padrão do tema</option>@foreach ([16, 17, 18, 19, 20, 22, 24, 26, 28, 30] as $n)<option value="{{ $n }}" @selected((int) setting('typo.sub_size') === $n)>{{ $n }} px</option>@endforeach</select></div>
                </div>
            </div>
            <div class="card" style="margin:14px 0;padding:14px">
                <h3 id="aj-fim-texto" style="margin:0 0 6px">Texto fixo no fim de todas as matérias (faixa colorida com o nome)</h3>
                <p class="help">Aparece logo antes do nome de quem escreveu. Se a matéria já terminar com esse mesmo texto, ele não é repetido.</p>
                <label class="check"><input type="checkbox" name="site[fim_ativo]" value="1" @checked(setting('site.fim_ativo'))> Mostrar o texto fixo</label>
                <div class="field"><label>Texto</label><input type="text" name="site[fim_texto]" maxlength="300" value="{{ old('site.fim_texto', setting('site.fim_texto')) }}" placeholder="Portal HS - Você por Dentro da Notícia!"></div>
                <div class="row">
                    <label class="check"><input type="checkbox" name="site[fim_negrito]" value="1" @checked(setting('site.fim_negrito', true))> Em negrito</label>
                    <div class="field"><label>Cor do fundo</label><input type="color" name="site[fim_fundo]" value="{{ setting('site.fim_fundo', '#0b57d0') }}"></div>
                    <div class="field"><label>Cor da letra</label><input type="color" name="site[fim_cor]" value="{{ setting('site.fim_cor', '#ffffff') }}"></div>
                </div>
            </div>
            <label class="check"><input type="checkbox" name="home[breaking_enabled]" value="1" @checked($chk('home.breaking_enabled'))> Mostrar faixa “Urgente”</label>
            <label class="check"><input type="checkbox" name="post[read_also]" value="1" @checked($chk('post.read_also'))> Bloco “Leia também” no texto</label>
            <label class="check"><input type="checkbox" name="post[share_buttons]" value="1" @checked($chk('post.share_buttons'))> Botões de compartilhar</label>
            <label class="check"><input type="checkbox" name="newsletter[enabled]" value="1" @checked($chk('newsletter.enabled'))> Newsletter</label>
            <label class="check"><input type="checkbox" name="tips[enabled]" value="1" @checked($chk('tips.enabled'))> “Envie sua notícia”</label>
            @break
        @case('privacidade')
            <label class="check"><input type="checkbox" name="privacy[cookie_banner]" value="1" @checked($chk('privacy.cookie_banner'))> Mostrar barra de cookies (LGPD)</label>
            <div class="field"><label>Texto da barra</label><textarea name="privacy[cookie_text]" rows="2">{{ $v('privacy.cookie_text') }}</textarea></div>
            <div class="row">
                <div class="field"><label>Página da política de privacidade</label><select name="privacy[policy_page]"><option value="">—</option>@foreach ($pages as $p)<option value="{{ $p->slug }}" @selected(setting('privacy.policy_page') === $p->slug)>{{ $p->title }}</option>@endforeach</select></div>
                <div class="field"><label>Posição da barra</label><select name="privacy[position]">@foreach (['bottom' => 'Embaixo', 'bottom-left' => 'Canto inferior esquerdo', 'center' => 'Centro'] as $k => $l)<option value="{{ $k }}" @selected(setting('privacy.position') === $k)>{{ $l }}</option>@endforeach</select></div>
            </div>
            <div class="row-3">
                <div class="field"><label>Botão aceitar</label><input type="text" name="privacy[accept_label]" value="{{ $v('privacy.accept_label') }}"></div>
                <div class="field"><label>Botão só necessários</label><input type="text" name="privacy[reject_label]" value="{{ $v('privacy.reject_label') }}"></div>
                <div class="field"><label>Dias até pedir de novo</label><input type="number" name="privacy[consent_days]" min="1" max="730" value="{{ $v('privacy.consent_days') }}"></div>
            </div>
            <div class="field"><label>E-mail do encarregado de dados (DPO)</label><input type="email" name="privacy[dpo_email]" value="{{ $v('privacy.dpo_email') }}"></div>
            @break
        @case('codigos')
            <div class="field"><label>Códigos no &lt;head&gt;</label><textarea name="scripts[head]" rows="6">{{ $v('scripts.head') }}</textarea></div>
            <div class="field"><label>Códigos antes de &lt;/body&gt;</label><textarea name="scripts[body]" rows="6">{{ $v('scripts.body') }}</textarea></div>
            <p class="help">Só para super admin. Use com cuidado (scripts de terceiros, pixels extras).</p>
            @break
        @case('aovivo')
            @php($rp = (array) old('radio.places', (array) setting('radio.places', [])))
            @php($tp = (array) old('tv.places', (array) setting('tv.places', [])))
            <p class="help" style="margin-bottom:12px"><strong>Regra do portal:</strong> o que não tem link digitado não aparece no site. Cada recurso abaixo começa desligado e só aparece para o leitor depois de você ligar <em>e</em> preencher o link.</p>

            <h2>Rádio online</h2>
            <label class="check"><input type="checkbox" name="radio[enabled]" value="1" @checked($chk('radio.enabled'))> Ativar a rádio online</label>
                        <div class="field"><label>De onde vem o áudio</label>
                <select name="radio[mode]" data-radio-mode>
                    <option value="stream" @selected($v('radio.mode') !== 'autodj')>Link de uma rádio no ar (Icecast, Shoutcast, AzuraCast, etc.)</option>
                    <option value="autodj" @selected($v('radio.mode') === 'autodj')>Rádio própria: toca as músicas que eu enviei (AutoDJ)</option>
                </select>
                <small>Na rádio própria você não precisa de servidor de streaming: envie as músicas em <a href="{{ route('admin.radio.index') }}">Rádio e músicas</a> e o site toca tudo sozinho, 24 horas, igual para todos os ouvintes.</small></div>
            @php($listas = \App\Models\RadioPlaylist::orderBy('name')->get())
            <div class="row">
                <div class="field"><label>Lista padrão (rádio própria)</label><select name="radio[playlist]"><option value="">Todas as músicas</option>@foreach ($listas as $l)<option value="{{ $l->id }}" @selected((int) $v('radio.playlist') === $l->id)>{{ $l->name }}</option>@endforeach</select></div>
                <div class="field"><label class="check"><input type="checkbox" name="radio[shuffle]" value="1" @checked($chk('radio.shuffle'))> Ordem aleatória quando toca "todas as músicas"</label></div>
            </div>
<div class="row"><div class="field"><label>Nome da rádio</label><input type="text" name="radio[name]" value="{{ $v('radio.name') }}" maxlength="80" placeholder="Rádio do Portal 104,7"></div><div class="field"><label>Link do áudio (stream) — só no modo "link de uma rádio"</label><input type="url" name="radio[stream]" value="{{ $v('radio.stream') }}" placeholder="https://servidor.com:8000/radio"><small>É o endereço que a sua plataforma de rádio (Icecast, Shoutcast, Radios.com.br, Zeno...) fornece. Use <strong>https://</strong>: o navegador bloqueia áudio http em site seguro.</small></div></div>
            <div class="row"><div class="field"><label>Programa no ar (texto fixo)</label><input type="text" name="radio[program]" value="{{ $v('radio.program') }}" maxlength="120" placeholder="Comando da Madrugada"><small>Usado quando nenhum horário da programação estiver valendo.</small></div>
            <div class="field"><label>Logo da rádio (opcional)</label>@if (setting('radio.logo'))<img src="{{ media_url(setting('radio.logo'), 'original') }}" alt="" style="height:36px;display:block;margin-bottom:4px"><label class="check"><input type="checkbox" name="remove_radio_logo" value="1"> remover</label>@endif<input type="file" name="radio[logo_file]" accept="image/*"></div></div>
            <h3 id="aj-radio-live" style="margin-top:16px">Programa ao vivo</h3>
            <p class="help">Coloque um programa ao vivo no ar por cima da programação normal. Para entrar e sair do ar mais rápido, use o botão em <a href="{{ route('admin.radio.index') }}">Rádio e músicas</a>.</p>
            <label class="check"><input type="checkbox" name="radio[live_on]" value="1" @checked($chk('radio.live_on'))> No ar agora (programa ao vivo ligado)</label>
            <div class="row">
                <div class="field"><label>De onde vem o programa ao vivo</label>
                    <select name="radio[live_kind]">
                        <option value="youtube" @selected($v('radio.live_kind') === 'youtube' || $v('radio.live_kind') === '')>Transmissão ao vivo do YouTube (só o áudio)</option>
                        <option value="stream" @selected($v('radio.live_kind') === 'stream')>Link de áudio ao vivo (Icecast, Shoutcast, Zeno, etc.)</option>
                        <option value="gravacao" @selected($v('radio.live_kind') === 'gravacao')>Gravação do próprio sistema (lista de áudios enviados)</option>
                    </select></div>
                <div class="field"><label>Link do YouTube ou do áudio</label><input type="url" name="radio[live_url]" value="{{ $v('radio.live_url') }}" placeholder="https://www.youtube.com/watch?v=... ou https://youtube.com/channel/UC.../live"><small>YouTube: link da live, do vídeo ou do canal (/live). Não precisa para "gravação do sistema".</small></div>
            </div>
            <div class="row">
                <div class="field"><label>Nome do programa ao vivo</label><input type="text" name="radio[live_title]" value="{{ $v('radio.live_title') }}" maxlength="80" placeholder="Jornal HS ao vivo"></div>
                <div class="field"><label>Apresentador (opcional)</label><input type="text" name="radio[live_host]" value="{{ $v('radio.live_host') }}" maxlength="80"></div>
            </div>
            <div class="row">
                <div class="field"><label>Gravação do sistema: qual lista toca</label><select name="radio[live_playlist]"><option value="">Escolha uma lista</option>@foreach ($listas as $l)<option value="{{ $l->id }}" @selected((int) $v('radio.live_playlist') === $l->id)>{{ $l->name }}</option>@endforeach</select><small>Envie o programa gravado em <a href="{{ route('admin.radio.index') }}">Rádio e músicas</a>, monte uma lista e escolha aqui.</small></div>
                <div class="field"><label>Logo do programa ao vivo (opcional)</label>@if (setting('radio.live_logo'))<img src="{{ media_url(setting('radio.live_logo'), 'original') }}" alt="" style="height:36px;display:block;margin-bottom:4px"><label class="check"><input type="checkbox" name="remove_radio_live_logo" value="1"> remover</label>@endif<input type="file" name="radio[live_logo_file]" accept="image/*"><small>Aparece no player enquanto o programa estiver no ar.</small></div>
            </div>
            <h3 id="aj-radio-visual" style="margin-top:16px">Visual do player</h3>
            <div class="row">
                <div class="field"><label>Estilo do player</label>
                    <select name="radio[skin]">@foreach (\App\Support\LiveMedia::RADIO_SKINS as $k => $l)<option value="{{ $k }}" @selected($v('radio.skin') === $k || ($v('radio.skin') === '' && $k === 'moderno'))>{{ $l }}</option>@endforeach</select>
                    <small>Muda o formato, as cores e a capa do player em todo o site (barra, bloco, página /radio, janela).</small></div>
                <div class="field"><label>Cor de destaque</label><input type="color" name="radio[color]" value="{{ \App\Support\LiveMedia::radioColor() ?: '#1f7a45' }}"><small>Cor do botão, do equalizador e dos detalhes.</small></div>
            </div>
            <div class="row">
                <div class="field"><label>Frase da rádio (slogan)</label><input type="text" name="radio[slogan]" value="{{ $v('radio.slogan') }}" maxlength="120" placeholder="A rádio que toca a sua cidade"></div>
                <div class="field"><label>Link do "tocando agora" (opcional)</label><input type="url" name="radio[nowplaying_url]" value="{{ $v('radio.nowplaying_url') }}" placeholder="https://servidor:8000/status-json.xsl"><small>Mostra artista, música e capa. Aceita a página de status do Icecast (<code>status-json.xsl</code>), do Shoutcast 2 (<code>stats?json=1</code>) ou do AzuraCast (<code>/api/nowplaying/nome-da-estação</code>). Sem esse link, o player mostra o programa no ar.</small></div>
            </div>
            <label class="check"><input type="checkbox" name="radio[request]" value="1" @checked($chk('radio.request'))> Botão "Peça sua música" (abre o WhatsApp do portal)</label>
            <div class="field"><label>Texto do pedido</label><input type="text" name="radio[request_text]" value="{{ $v('radio.request_text') }}" maxlength="160" placeholder="Olá! Quero pedir uma música na rádio:"><small>Usa o WhatsApp cadastrado em Dados do site. Sem WhatsApp, o botão não aparece.</small></div>

            <h3 style="margin-top:16px">Grade de programação</h3>
            @php($grade = (array) old('radio.grade', (array) setting('radio.grade', [])))
            <p class="help">Monte a grade aqui mesmo: nome do programa, locutor, horário e dias. O site mostra "no ar agora", "a seguir" e a grade da semana por abas.</p>
            <div data-grade-editor>
                <div data-grade-rows>
                    @foreach ($grade as $i => $g)
                        @include('admin.settings._grade-row', ['i' => $i, 'g' => $g])
                    @endforeach
                </div>
                <template data-grade-template>@include('admin.settings._grade-row', ['i' => '__I__', 'g' => ['days' => [1, 2, 3, 4, 5]]])</template>
                <button type="button" class="btn" data-grade-add>+ Adicionar programa</button>
            </div>
            <div class="field"><label>Programação em texto (opcional, avançado)</label><textarea name="radio[schedule]" rows="5" placeholder="Seg-Sex 06:00-09:00 Comando da Madrugada&#10;Seg-Sex 12:00-13:00 Hora do Almoço&#10;Sab,Dom 10:00-12:00 Domingo Total">{{ $v('radio.schedule') }}</textarea><small>Uma linha por programa: <code>dias horário-horário nome</code>. Dias: Seg, Ter, Qua, Qui, Sex, Sab, Dom, em lista (<code>Sab,Dom</code>), em faixa (<code>Seg-Sex</code>) ou <code>Todos</code>. O programa que estiver no ar aparece no player e fica destacado na página da rádio.</small></div>
            <div class="field"><label>Onde o player da rádio aparece</label>
                @foreach (\App\Support\LiveMedia::RADIO_PLACES as $k => $l)<label class="check"><input type="checkbox" name="radio[places][]" value="{{ $k }}" @checked(in_array($k, $rp, true))> {{ $l }}</label>@endforeach
                <small>A página própria da rádio (<code>/radio</code>) existe sempre que a rádio está ativa. Você também pode colocar o player dentro de uma matéria ou página escrevendo <code>[radio]</code> numa linha, ou na página inicial pela seção "Rádio online" em Página inicial.</small></div>

            <h2 style="margin-top:20px">TV ao vivo</h2>
            <label class="check"><input type="checkbox" name="tv[enabled]" value="1" @checked($chk('tv.enabled'))> Ativar a TV ao vivo</label>
            <div class="row"><div class="field"><label>Nome da TV</label><input type="text" name="tv[name]" value="{{ $v('tv.name') }}" maxlength="80" placeholder="TV do Portal ao vivo"></div></div>
            <div class="field"><label>Link ou código da transmissão</label><textarea name="tv[source]" rows="3" placeholder="https://www.youtube.com/watch?v=...  ou  https://servidor/live.m3u8  ou  &lt;iframe src=&quot;...&quot;&gt;&lt;/iframe&gt;">{{ $v('tv.source') }}</textarea><small>Aceita: link do YouTube (vídeo ao vivo ou canal), endereço <code>.m3u8</code> (HLS), o código <code>&lt;iframe&gt;</code> de qualquer plataforma de transmissão (livepush, Restream, Vimeo...) ou o link da página de incorporação.</small></div>
            <div class="field"><label>Programação da TV (opcional)</label><textarea name="tv[schedule]" rows="4" placeholder="Seg-Sex 12:00-13:00 Jornal do Meio-Dia">{{ $v('tv.schedule') }}</textarea><small>Mesmo formato da rádio.</small></div>
            <div class="field"><label>Onde a TV aparece</label>
                @foreach (\App\Support\LiveMedia::TV_PLACES as $k => $l)<label class="check"><input type="checkbox" name="tv[places][]" value="{{ $k }}" @checked(in_array($k, $tp, true))> {{ $l }}</label>@endforeach
                <small>Página própria: <code>/tv-ao-vivo</code>. Também há <code>[tv]</code> para matérias e a seção "TV ao vivo" na página inicial.</small></div>

            <h2 style="margin-top:20px">Clima</h2>
            <label class="check"><input type="checkbox" name="weather[enabled]" value="1" @checked($chk('weather.enabled'))> Mostrar o link do clima</label>
            <div class="row"><div class="field"><label>Cidade</label><input type="text" name="weather[city]" value="{{ $v('weather.city') }}" maxlength="80" placeholder="Tucuruí"></div><div class="field"><label>Link da previsão do tempo</label><input type="url" name="weather[url]" value="{{ $v('weather.url') }}" placeholder="https://forecast7.com/pt/n3d77n49d67/tucurui/"><small>Cole o endereço do site de previsão que você prefere (forecast7, Climatempo, INMET...). O leitor abre nele. Sem link, o clima não aparece.</small></div></div>

            <h2 style="margin-top:20px">Podcast</h2>
            <label class="check"><input type="checkbox" name="podcast[enabled]" value="1" @checked($chk('podcast.enabled'))> Mostrar os links do podcast</label>
            <div class="row"><div class="field"><label>Nome do podcast</label><input type="text" name="podcast[title]" value="{{ $v('podcast.title') }}" maxlength="80"></div><div class="field"><label>Spotify</label><input type="url" name="podcast[spotify]" value="{{ $v('podcast.spotify') }}" placeholder="https://open.spotify.com/..."></div></div>
            <div class="row"><div class="field"><label>Apple Podcasts</label><input type="url" name="podcast[apple]" value="{{ $v('podcast.apple') }}"></div><div class="field"><label>YouTube</label><input type="url" name="podcast[youtube]" value="{{ $v('podcast.youtube') }}"></div></div>
            <div class="row"><div class="field"><label>Outro link (nome)</label><input type="text" name="podcast[other_label]" value="{{ $v('podcast.other_label') }}" maxlength="30" placeholder="Deezer"></div><div class="field"><label>Outro link (endereço)</label><input type="url" name="podcast[other_url]" value="{{ $v('podcast.other_url') }}"></div></div>

            <h2 style="margin-top:20px">Botões flutuantes</h2>
            <label class="check"><input type="checkbox" name="float[whatsapp]" value="1" @checked($chk('float.whatsapp'))> Botão flutuante do WhatsApp (usa o WhatsApp da redação, em Geral)</label>
            <div class="row"><div class="field"><label>Mensagem inicial (opcional)</label><input type="text" name="float[whatsapp_text]" value="{{ $v('float.whatsapp_text') }}" maxlength="200" placeholder="Olá! Vim pelo site."></div><div class="field"><label>Lado da tela</label><select name="float[side]"><option value="right" @selected($v('float.side') === 'right')>Direito</option><option value="left" @selected($v('float.side') === 'left')>Esquerdo</option></select></div></div>
            <div class="field"><label>Link de notificações (opcional)</label><input type="url" name="float[notifications_url]" value="{{ $v('float.notifications_url') }}" placeholder="https://whatsapp.com/channel/..."><small>Mostra o bloco "Ative as notificações" na página inicial (use o link do seu canal do WhatsApp, Telegram ou push).</small></div>
            @break
        @case('botoes')
            <p class="help" style="margin-bottom:12px">Ligue ou desligue partes fixas do site. Menus, redes sociais, rádio, TV, clima e podcast já somem sozinhos enquanto não forem configurados.</p>
            <label class="check"><input type="checkbox" name="ui[show_date]" value="1" @checked($chk('ui.show_date'))> Mostrar a data no topo</label>
            <label class="check"><input type="checkbox" name="ui[show_search]" value="1" @checked($chk('ui.show_search'))> Mostrar a lupa de busca</label>
            <label id="aj-cantos" class="check"><input type="checkbox" name="ui[cantos_retos]" value="1" @checked($chk('ui.cantos_retos'))> Cantos quadrados (sem arredondar fotos, vídeos e etiquetas), em todos os temas</label>
            <div id="aj-card-estilo" class="field"><label>Cards da home com título sobre a foto</label>
                <select name="ui[card_estilo]">
                    <option value="sobre" @selected(setting('ui.card_estilo', 'sobre') === 'sobre')>Título sobre a foto (como é hoje)</option>
                    <option value="separado" @selected(setting('ui.card_estilo', 'sobre') === 'separado')>Foto em cima e título embaixo, separados</option>
                </select>
                <small>Cada matéria pode escolher o seu estilo no formulário; "padrão do site" segue esta opção.</small></div>
            <label class="check"><input type="checkbox" name="ui[show_login]" value="1" @checked($chk('ui.show_login'))> Mostrar o link "Entrar / Painel" no rodapé (a página /entrar continua funcionando mesmo desligado)</label>
            <label class="check"><input type="checkbox" name="ui[footer_extra]" value="1" @checked($chk('ui.footer_extra'))> Mostrar a coluna "Interatividade" no rodapé (Últimas, Mais lidas, Vídeos, RSS)</label>
            <p class="help" style="margin-top:12px">Newsletter, "Envie sua notícia" e comentários têm o seu próprio interruptor em Conteúdo e comentários e nas seções da página inicial.</p>
            @break
    @endswitch
    <button class="btn" type="submit" style="margin-top:8px">Salvar</button>
</form>
@if ($tab === 'dominio')
    <form class="card inline-form" method="post" action="{{ route('admin.settings.test-mail') }}" style="max-width:980px">
        @csrf
        <div class="field"><label>Enviar e-mail de teste para</label><input type="email" name="to" value="{{ auth()->user()->email }}" required></div>
        <button class="btn btn-ghost" type="submit">Enviar teste</button>
        <small class="hint">Salve antes as configurações acima.</small>
    </form>
@endif
@endsection
