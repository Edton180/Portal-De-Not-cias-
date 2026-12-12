#!/usr/bin/env python3
# Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
#
# Refaz as capturas de tela da documentação (docs/screenshots).
# Pré-requisitos: pip install playwright && playwright install chromium
# Uso, com o portal rodando com os dados de demonstração e o super admin admin@admin.com / admin12345:
#   php artisan migrate:fresh --seed && php artisan db:seed --class=DemoSeeder
#   php -S 127.0.0.1:8000 -t public server.php
#   python3 docs/ferramentas/capturar-telas.py [http://127.0.0.1:8000] [caminho-do-chrome]
#   (acrescente --novas para refazer só as telas da versão 1.1, ou --radio para só as da rádio, TV ao vivo e busca da versão 1.8/1.9)
import asyncio, os, subprocess, sys
from playwright.async_api import async_playwright

BASE = sys.argv[1] if len(sys.argv) > 1 and not sys.argv[1].startswith('--') else 'http://127.0.0.1:8000'
CHROME = sys.argv[2] if len(sys.argv) > 2 and not sys.argv[2].startswith('--') else None
RAIZ = os.path.dirname(os.path.dirname(os.path.dirname(os.path.abspath(__file__))))
OUT = os.path.join(RAIZ, 'docs', 'screenshots')
EMAIL, SENHA = 'admin@admin.com', 'admin12345'
MOBILE_UA = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Mobile/15E148 Safari/604.1'

SITE = [
    ('site/01-pagina-inicial.png', '/', True),
    ('site/02-materia.png', '/n/1', True),
    ('site/03-ao-vivo.png', '/n/4', False),
    ('site/04-editoria.png', '/politica', False),
    ('site/05-regiao-submenu.png', '/regiao', False),
    ('site/06-busca.png', '/busca?q=cidade', False),
    ('site/07-envie-sua-noticia.png', '/envie-sua-noticia', False),
    ('site/08-fale-conosco.png', '/contato', False),
    ('site/09-autor.png', '/autor/rafael-souza', False),
    ('site/10-video.png', '/n/9', False),
]
PAINEL = [
    ('painel/01-visao-geral.png', '/painel'),
    ('painel/02-noticias.png', '/painel/noticias'),
    ('painel/03-escrever-noticia.png', '/painel/noticias/1/edit'),
    ('painel/04-cobertura-ao-vivo.png', '/painel/noticias/4/edit#ao-vivo'),
    ('painel/05-editorias.png', '/painel/editorias'),
    ('painel/06-tags.png', '/painel/tags'),
    ('painel/07-imagens.png', '/painel/midia'),
    ('painel/08-comentarios.png', '/painel/comentarios'),
    ('painel/09-paginas.png', '/painel/paginas'),
    ('painel/10-importar.png', '/painel/importar'),
    ('painel/11-pagina-inicial.png', '/painel/pagina-inicial'),
    ('painel/12-menus.png', '/painel/menus'),
    ('painel/13-temas.png', '/painel/temas'),
    ('painel/14-personalizar-tema.png', '/painel/temas/aurora/personalizar'),
    ('painel/15-anuncios.png', '/painel/anuncios'),
    ('painel/16-novo-anuncio.png', '/painel/anuncios/1/edit'),
    ('painel/17-posicoes-carrossel.png', '/painel/anuncios/posicoes'),
    ('painel/18-relatorio-anuncios.png', '/painel/anuncios/relatorio'),
    ('painel/19-anunciantes.png', '/painel/anunciantes'),
    ('painel/20-envie-sua-noticia.png', '/painel/sugestoes'),
    ('painel/21-fale-conosco.png', '/painel/mensagens'),
    ('painel/22-newsletter.png', '/painel/newsletter'),
    ('painel/23-usuarios.png', '/painel/usuarios'),
    ('painel/24-config-geral.png', '/painel/configuracoes/geral'),
    ('painel/25-config-logo.png', '/painel/configuracoes/marca'),
    ('painel/26-config-dominio-email.png', '/painel/configuracoes/dominio'),
    ('painel/27-config-redes.png', '/painel/configuracoes/redes'),
    ('painel/28-config-contato.png', '/painel/configuracoes/contato'),
    ('painel/29-config-seo.png', '/painel/configuracoes/seo'),
    ('painel/30-config-anuncios.png', '/painel/configuracoes/anuncios'),
    ('painel/31-config-conteudo.png', '/painel/configuracoes/conteudo'),
    ('painel/32-config-privacidade.png', '/painel/configuracoes/privacidade'),
    ('painel/33-config-codigos.png', '/painel/configuracoes/codigos'),
    ('painel/34-atividades.png', '/painel/atividades'),
    ('painel/35-sistema.png', '/painel/sistema'),
    ('painel/36-meu-perfil.png', '/painel/perfil'),
]
# versão 1.1: backup, monitoramento e importação automática
NOVAS = [
    ('painel/37-backups.png', '/painel/backups'),
    ('painel/38-monitoramento.png', '/painel/monitoramento'),
    ('painel/39-fontes-automaticas.png', '/painel/fontes'),
    ('painel/40-nova-fonte.png', '/painel/fontes/nova'),
    ('painel/41-testar-fonte.png', '/painel/fontes/1/testar'),
]
TEMAS = ['aurora', 'gazeta', 'horizonte', 'hs', 'noturno', 'amazonia', 'arena', 'essencial', 'tribuna', 'carajas', 'canopy']
SKINS = ['moderno', 'vinil', 'neon', 'claro', 'faixa']


def tema(chave):
    subprocess.run(['php', 'artisan', 'tinker', '--execute', f"App\\Support\\Settings::set(['theme.active' => '{chave}']);"], cwd=RAIZ, check=True, capture_output=True)


async def pagina_inteira(pg, **kw):
    """Captura a página toda. A barra lateral do painel é fixa na altura da janela; para a imagem não sair
    cortada no meio, ela é esticada até o fim da página só durante a captura."""
    try:
        await pg.add_style_tag(content='.adm-side{position:static!important;height:auto!important;min-height:100vh}')
    except Exception:
        pass
    await pg.screenshot(full_page=True, **kw)


async def rolar(pg):
    h = await pg.evaluate('document.body.scrollHeight')
    for y in range(0, h, 600):
        await pg.evaluate(f'window.scrollTo(0,{y})')
        await pg.wait_for_timeout(50)
    await pg.evaluate('window.scrollTo(0,0)')
    await pg.wait_for_timeout(400)


async def novas(pg):
    pg.on('dialog', lambda d: asyncio.ensure_future(d.accept()))
    for arq, url in NOVAS:
        await pg.goto(BASE + url, wait_until='networkidle')
        await pg.wait_for_timeout(300)
        await pagina_inteira(pg, path=os.path.join(OUT, arq))
        print('ok', arq)
    # adicionar em massa: cola links e mostra o resultado
    await pg.goto(BASE + '/painel/adicionar-em-massa', wait_until='networkidle')
    await pagina_inteira(pg, path=os.path.join(OUT, 'painel/42-adicionar-em-massa.png'))
    links = os.environ.get('LINKS_MASSA', '')
    if links:
        await pg.fill('textarea[name=urls]', links.replace(' ', '\n'))
        await pg.click('form[action$="adicionar-em-massa"] button.btn')
        await pg.wait_for_load_state('networkidle')
        await pagina_inteira(pg, path=os.path.join(OUT, 'painel/43-resultado-em-massa.png'))
        print('ok painel/43-resultado-em-massa.png')
    await pg.goto(BASE + '/painel/noticias?fonte=1', wait_until='networkidle')
    await pagina_inteira(pg, path=os.path.join(OUT, 'painel/44-materias-importadas.png'))
    print('ok painel/44-materias-importadas.png')


def php(code):
    subprocess.run(['php', 'artisan', 'tinker', '--execute', code], cwd=RAIZ, check=True, capture_output=True)


def montar_radio():
    """Deixa o portal de demonstração com rádio, grade, TV, clima, podcast e botões ligados (só para tirar os prints)."""
    php('''App\\Support\\Settings::set([
      "radio.enabled" => true, "radio.mode" => "stream", "radio.name" => "Rádio Portal FM 104,7", "radio.stream" => "https://stream.exemplo.com/portal",
      "radio.slogan" => "A rádio que toca a sua cidade", "radio.skin" => "moderno", "radio.color" => "#1f7a45", "radio.request" => true, "site.whatsapp" => "5594999990000",
      "radio.places" => ["topbar", "float"],
      "radio.grade" => [
        ["name" => "Comando da Madrugada", "host" => "Ana Lima", "desc" => "Notícias e música para quem acorda cedo", "from" => "05:00", "to" => "09:00", "days" => [1,2,3,4,5]],
        ["name" => "Hora do Almoço", "host" => "Beto Souza", "desc" => "Os assuntos da cidade e o melhor do sertanejo", "from" => "11:00", "to" => "14:00", "days" => [1,2,3,4,5]],
        ["name" => "Domingo Total", "host" => "Carla Reis", "desc" => "", "from" => "08:00", "to" => "12:00", "days" => [0,6]],
        ["name" => "Noite Brasil", "host" => "", "desc" => "MPB e clássicos", "from" => "19:00", "to" => "23:00", "days" => [0,1,2,3,4,5,6]],
      ],
      "tv.enabled" => true, "tv.name" => "TV Portal ao vivo", "tv.source" => "https://www.youtube.com/watch?v=jfKfPfyJRdk", "tv.places" => ["header", "footer"],
      "weather.enabled" => true, "weather.city" => "Tucuruí", "weather.url" => "https://forecast7.com/pt/n3d77n49d67/tucurui/",
      "podcast.enabled" => true, "podcast.title" => "Portal Cast", "podcast.spotify" => "https://open.spotify.com/show/exemplo",
      "float.whatsapp" => true, "float.side" => "right",
    ]);''')


async def radio_telas(b):
    """Prints da rádio, TV ao vivo, busca visível, botões flutuantes e do estúdio da rádio (painel)."""
    montar_radio()
    init = "try{localStorage.setItem('cookie_consent','necessary');localStorage.setItem('cookie_consent_at',String(Date.now()));localStorage.setItem('ad_popup_at',String(Date.now()))}catch(e){}"
    ctx = await b.new_context(viewport={'width': 1366, 'height': 900})
    await ctx.add_init_script(init)
    pg = await ctx.new_page()
    await pg.goto(BASE + '/', wait_until='networkidle')
    await pg.wait_for_timeout(500)
    await pg.screenshot(path=os.path.join(OUT, 'site/20-topo-com-radio-tv-busca.png'), clip={'x': 0, 'y': 0, 'width': 1366, 'height': 330})
    await pg.click('[data-radio-fab]')
    await pg.wait_for_timeout(300)
    await pg.screenshot(path=os.path.join(OUT, 'site/21-botoes-flutuantes.png'))
    for skin in SKINS:
        php(f'App\\Support\\Settings::set(["radio.skin" => "{skin}"]);')
        await pg.goto(BASE + '/radio', wait_until='networkidle')
        el = await pg.query_selector('.radio-block')
        await el.screenshot(path=os.path.join(OUT, f'site/radio-{skin}.png'))
        print('ok radio', skin)
    php('App\\Support\\Settings::set(["radio.skin" => "moderno"]);')
    await pg.goto(BASE + '/radio', wait_until='networkidle')
    await pg.wait_for_timeout(300)
    await pagina_inteira(pg, path=os.path.join(OUT, 'site/22-pagina-da-radio.png'))
    await pg.goto(BASE + '/tv-ao-vivo', wait_until='networkidle')
    await pagina_inteira(pg, path=os.path.join(OUT, 'site/23-tv-ao-vivo.png'))
    cm = await b.new_context(viewport={'width': 390, 'height': 844}, is_mobile=True, has_touch=True, user_agent=MOBILE_UA, device_scale_factor=2)
    await cm.add_init_script(init)
    pm = await cm.new_page()
    await pm.goto(BASE + '/radio', wait_until='networkidle')
    await pm.wait_for_timeout(400)
    await pm.screenshot(path=os.path.join(OUT, 'site/24-celular-radio.png'))
    await pm.goto(BASE + '/', wait_until='networkidle')
    await pm.click('[data-search-toggle]')
    await pm.wait_for_timeout(300)
    await pm.screenshot(path=os.path.join(OUT, 'site/25-celular-busca.png'))
    await cm.close()
    await ctx.close()

    # painel: estúdio da rádio própria com músicas de exemplo (só os registros; não há áudio de verdade)
    php('''if (App\\Models\\RadioTrack::count() === 0) {
      foreach ([["Amanhecer na Cidade","Banda Tucuruí",212],["Rio Tocantins","Maria Ribeiro",187],["Sol de Domingo","Os Vizinhos",245],["Noite Brasil","Carla Reis",203],["Estrada Longa","João do Norte",231]] as $i => $t) {
        App\\Models\\RadioTrack::create(["title" => $t[0], "artist" => $t[1], "file" => "exemplo".$i.".mp3", "duration" => $t[2], "size" => 4000000, "active" => true]);
      }
      $l = App\\Models\\RadioPlaylist::create(["name" => "Manhã animada"]);
      $l->tracks()->sync([1 => ["position" => 1], 2 => ["position" => 2], 3 => ["position" => 3]]);
    }
    App\\Support\\Settings::set(["radio.mode" => "autodj"]);''')
    await asyncio.sleep(70)  # o site limita pedidos seguidos; espera a janela de 1 minuto zerar antes de entrar no painel
    ctx = await b.new_context(viewport={'width': 1366, 'height': 900})
    pa = await ctx.new_page()
    await pa.goto(BASE + '/entrar')
    await pa.fill('#email', EMAIL)
    await pa.fill('#password', SENHA)
    await pa.click('button[type=submit]')
    await pa.wait_for_load_state('networkidle')
    print('login em', pa.url)
    for arq, url in [('painel/52-radio-e-musicas.png', '/painel/radio'), ('painel/53-config-radio-tv-extras.png', '/painel/configuracoes/aovivo'), ('painel/54-config-botoes-e-menus.png', '/painel/configuracoes/botoes')]:
        await pa.goto(BASE + url, wait_until='networkidle')
        await pa.wait_for_timeout(250)
        await pagina_inteira(pa, path=os.path.join(OUT, arq))
        print('ok', arq)
    await ctx.close()


async def main():
    if '--radio' in sys.argv:
        sys.argv.remove('--radio')
        async with async_playwright() as p:
            b = await p.chromium.launch(executable_path=CHROME, args=['--no-sandbox']) if CHROME else await p.chromium.launch()
            await radio_telas(b)
            await b.close()
        return
    if '--novas' in sys.argv:
        sys.argv.remove('--novas')
        async with async_playwright() as p:
            b = await p.chromium.launch(executable_path=CHROME, args=['--no-sandbox']) if CHROME else await p.chromium.launch()
            pg = await (await b.new_context(viewport={'width': 1366, 'height': 900})).new_page()
            await pg.goto(BASE + '/entrar')
            await pg.fill('#email', EMAIL)
            await pg.fill('#password', SENHA)
            await pg.click('button[type=submit]')
            await pg.wait_for_load_state('networkidle')
            await novas(pg)
            await b.close()
        return
    for d in ('site', 'painel', 'temas'):
        os.makedirs(os.path.join(OUT, d), exist_ok=True)
    async with async_playwright() as p:
        b = await p.chromium.launch(executable_path=CHROME, args=['--no-sandbox']) if CHROME else await p.chromium.launch()
        init = "try{localStorage.setItem('cookie_consent','necessary');localStorage.setItem('cookie_consent_at',String(Date.now()));localStorage.setItem('ad_popup_at',String(Date.now()))}catch(e){}"

        tema('aurora')
        ctx = await b.new_context(viewport={'width': 1366, 'height': 900})
        await ctx.add_init_script(init)
        pg = await ctx.new_page()
        for arq, url, full in SITE:
            await pg.goto(BASE + url, wait_until='networkidle')
            await rolar(pg)
            await pg.screenshot(path=os.path.join(OUT, arq), full_page=full)
            print('ok', arq)
        # barra de cookies (primeira visita)
        c2 = await b.new_context(viewport={'width': 1366, 'height': 760})
        p2 = await c2.new_page()
        await p2.goto(BASE + '/', wait_until='networkidle')
        await p2.wait_for_timeout(500)
        await p2.screenshot(path=os.path.join(OUT, 'site/11-cookies-lgpd.png'))
        await c2.close()

        # celular
        cm = await b.new_context(viewport={'width': 390, 'height': 844}, is_mobile=True, has_touch=True, user_agent=MOBILE_UA, device_scale_factor=2)
        await cm.add_init_script(init)
        pm = await cm.new_page()
        for arq, url in [('site/12-celular-inicio.png', '/'), ('site/13-celular-materia.png', '/n/1')]:
            await pm.goto(BASE + url, wait_until='networkidle')
            await pm.wait_for_timeout(400)
            await pm.screenshot(path=os.path.join(OUT, arq))
            print('ok', arq)
        await pm.goto(BASE + '/', wait_until='networkidle')
        await pm.click('[data-menu-toggle]')
        await pm.wait_for_timeout(300)
        await pm.screenshot(path=os.path.join(OUT, 'site/14-celular-menu.png'))
        await cm.close()

        # temas prontos
        for t in TEMAS:
            tema(t)
            await pg.goto(BASE + '/', wait_until='networkidle')
            await rolar(pg)
            await pg.screenshot(path=os.path.join(OUT, f'temas/{t}.png'))
            print('ok tema', t)
        tema('aurora')

        # login, recuperar senha e painel
        await pg.goto(BASE + '/esqueci-a-senha')
        await pg.screenshot(path=os.path.join(OUT, 'painel/00-esqueci-a-senha.png'))
        await pg.goto(BASE + '/entrar')
        await pg.screenshot(path=os.path.join(OUT, 'painel/00-login.png'))
        await pg.fill('#email', EMAIL)
        await pg.fill('#password', SENHA)
        await pg.click('button[type=submit]')
        await pg.wait_for_load_state('networkidle')
        for arq, url in PAINEL:
            await pg.goto(BASE + url, wait_until='networkidle')
            await pg.wait_for_timeout(250)
            await pagina_inteira(pg, path=os.path.join(OUT, arq))
            print('ok', arq)
        # seção da página inicial aberta para edição
        await pg.goto(BASE + '/painel/pagina-inicial', wait_until='networkidle')
        await pg.click('.sortable > li:nth-child(6) [data-toggle]')
        await pg.wait_for_timeout(200)
        el = await pg.query_selector('.sortable > li:nth-child(6)')
        await el.screenshot(path=os.path.join(OUT, 'painel/11b-editar-secao.png'))
        await novas(pg)
        await radio_telas(b)
        await b.close()

asyncio.run(main())
