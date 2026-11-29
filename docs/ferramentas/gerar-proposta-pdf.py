#!/usr/bin/env python3
# Portal de Notícias · Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
#
# Gera docs/Proposta-Comercial-Portal-de-Noticias.pdf a partir do PROPOSTA-COMERCIAL.md (sem valores),
# com capa, as telas do sistema e rodapé "Desenvolvido por Edton Braz".
#
# Uso, na raiz do repositório:  python3 docs/ferramentas/gerar-proposta-pdf.py [caminho-do-chrome]
# Precisa de: pip install markdown pillow playwright  (e um Chrome/Chromium)
import asyncio, base64, io, os, re, sys, tempfile
from pathlib import Path

import markdown
from PIL import Image
from playwright.async_api import async_playwright

RAIZ = Path(__file__).resolve().parents[2]
ORIGEM = RAIZ / 'PROPOSTA-COMERCIAL.md'
SAIDA = RAIZ / 'docs' / 'Proposta-Comercial-Portal-de-Noticias.pdf'
CHROME = sys.argv[1] if len(sys.argv) > 1 else ('/usr/bin/google-chrome' if os.path.exists('/usr/bin/google-chrome') else None)


def imagem(caminho: str, largura: int = 1100, proporcao_max: float = 1.25) -> str:
    """Telas longas (página inteira) viram o trecho de cima; tudo em JPEG leve, embutido no HTML."""
    arquivo = (RAIZ / caminho).resolve()
    if not arquivo.is_file():
        return ''
    im = Image.open(arquivo).convert('RGB')
    w, h = im.size
    if h > w * proporcao_max and w > 500:
        im = im.crop((0, 0, w, int(w * proporcao_max)))
    if im.width > largura:
        im = im.resize((largura, int(im.height * largura / im.width)), Image.LANCZOS)
    buf = io.BytesIO()
    im.save(buf, 'JPEG', quality=78, optimize=True, progressive=True)
    return 'data:image/jpeg;base64,' + base64.b64encode(buf.getvalue()).decode()


def montar_html() -> str:
    md = ORIGEM.read_text(encoding='utf-8')
    # a capa do PDF é própria: tira o cabeçalho e o sumário do Markdown
    md = md[md.index('## 1. Para quem é'):]
    # celulares lado a lado: vira uma linha de imagens
    md = re.sub(r'<p align="center">\s*(.*?)\s*</p>', lambda m: '<div class="phones">' + m.group(1) + '</div>', md, flags=re.S)
    md = re.sub(r'<div align="center">(.*?)</div>', lambda m: '<div class="contato">' + markdown.markdown(m.group(1)) + '</div>', md, flags=re.S)
    # lista logo depois de uma linha de texto (ex.: **Backup**) precisa de linha em branco no Markdown
    md = re.sub(r'(?m)^(?!\s*[-*] |\s*\d+\. |\s*$|\|)(.+)\n(- )', r'\1\n\n\2', md)
    corpo = markdown.markdown(md, extensions=['tables', 'sane_lists', 'attr_list', 'md_in_html'])
    corpo = re.sub(r'src="([^"]+\.png)"', lambda m: 'src="' + imagem(m.group(1), 700 if 'celular' in m.group(1) else 1100, 2.2 if 'celular' in m.group(1) else 1.25) + '"', corpo)
    corpo = corpo.replace('<h2>', '<h2 class="secao">')
    capa_img = imagem('docs/screenshots/site/01-pagina-inicial.png', 1300, 0.72)
    painel_img = imagem('docs/screenshots/painel/01-visao-geral.png', 900, 0.7)
    return f'''<!doctype html><html lang="pt-BR"><head><meta charset="utf-8">
<title>Proposta comercial · Portal de Notícias</title>
<style>
@page {{ size: A4; margin: 16mm 14mm 18mm; }}
@page :first {{ margin: 0; }}
* {{ box-sizing: border-box; }}
body {{ font-family: "Inter", "Segoe UI", "Helvetica Neue", Arial, sans-serif; color: #1f2430; font-size: 10.6pt; line-height: 1.5; margin: 0; }}
.capa {{ height: 297mm; width: 210mm; position: relative; overflow: hidden; color: #fff; page-break-after: always;
  background: radial-gradient(120mm 90mm at 90% 6%, rgba(255,70,40,.45), transparent 65%), radial-gradient(110mm 100mm at 0% 60%, rgba(140,60,255,.32), transparent 65%), radial-gradient(120mm 80mm at 70% 100%, rgba(255,140,0,.35), transparent 65%), #0b0710; }}
.capa .marca {{ position: absolute; top: 22mm; left: 18mm; display: flex; align-items: center; gap: 4mm; font-weight: 800; font-size: 15pt; }}
.capa .ico {{ width: 13mm; height: 13mm; border-radius: 3.5mm; background: linear-gradient(135deg,#ff3b2f,#ff8a00); display: flex; align-items: center; justify-content: center; }}
.capa .selo {{ position: absolute; top: 46mm; left: 18mm; padding: 1.6mm 4mm; border: .3mm solid rgba(255,154,46,.6); border-radius: 20mm; color: #ffc58a; font-size: 9pt; letter-spacing: .5mm; font-weight: 700; }}
.capa h1 {{ position: absolute; top: 58mm; left: 18mm; right: 18mm; margin: 0; font-size: 36pt; line-height: 1.04; letter-spacing: -.6mm; font-weight: 900; }}
.capa h1 span {{ background: linear-gradient(90deg,#ff5a3c,#ff9a2e 55%,#ffd36b); -webkit-background-clip: text; background-clip: text; color: transparent; }}
.capa p.sub {{ position: absolute; top: 112mm; left: 18mm; right: 30mm; margin: 0; font-size: 12.5pt; color: #ddd3e6; }}
.capa .tela {{ position: absolute; top: 142mm; left: 18mm; width: 150mm; border-radius: 3mm; overflow: hidden; box-shadow: 0 6mm 18mm rgba(0,0,0,.6); border: .3mm solid rgba(255,255,255,.15); }}
.capa .tela2 {{ position: absolute; top: 180mm; right: 12mm; width: 82mm; border-radius: 3mm; overflow: hidden; box-shadow: 0 6mm 18mm rgba(0,0,0,.7); border: .3mm solid rgba(255,255,255,.2); transform: rotate(3deg); }}
.capa img {{ display: block; width: 100%; }}
.capa .rodape {{ position: absolute; bottom: 16mm; left: 18mm; right: 18mm; display: flex; justify-content: space-between; font-size: 10pt; color: #cbbfd4; }}
.capa .rodape b {{ color: #fff; }}
h2.secao {{ break-after: avoid; page-break-after: avoid; font-size: 19pt; margin: 9mm 0 4mm; color: #111; border-bottom: .8mm solid #c4161c; padding-bottom: 2mm; }}
h2.secao:first-of-type {{ margin-top: 0; }}
table, .phones, blockquote, p > img {{ break-inside: avoid; }}
h3, h2 + p, h2 + ul, h2 + table {{ break-before: avoid; }}
h3 {{ font-size: 13pt; margin: 5mm 0 2mm; }}
p {{ margin: 0 0 2.5mm; }}
ul {{ margin: 0 0 3mm; padding-left: 5mm; }}
li {{ margin-bottom: 1.2mm; }}
strong {{ color: #111; }}
a {{ color: #c4161c; text-decoration: none; }}
table {{ width: 100%; border-collapse: collapse; margin: 2mm 0 4mm; page-break-inside: auto; }}
tr {{ page-break-inside: avoid; }}
th, td {{ border: .25mm solid #e4e6eb; padding: 2mm 2.5mm; vertical-align: top; text-align: left; font-size: 9.6pt; }}
th {{ background: #f6f7f9; }}
td img {{ width: 100%; border-radius: 1.5mm; border: .25mm solid #e4e6eb; display: block; }}
table:has(img) td, table:has(img) th {{ border: none; padding: 1.5mm; width: 50%; }}
table:has(img) thead {{ display: none; }}
.phones {{ display: flex; gap: 5mm; justify-content: center; margin: 3mm 0; }}
.phones img {{ width: 52mm; border-radius: 2mm; border: .25mm solid #e4e6eb; }}
blockquote {{ margin: 3mm 0; padding: 2.5mm 4mm; background: #fff6f0; border-left: 1mm solid #ff8a00; border-radius: 1mm; }}
p > img {{ display: block; max-width: 100%; max-height: 150mm; margin: 0 auto; border-radius: 1.5mm; border: .25mm solid #e4e6eb; }}
.contato {{ margin-top: 10mm; text-align: center; padding: 8mm; border-radius: 3mm; background: #0b0710; color: #fff; }}
.contato h3 {{ color: #fff; font-size: 16pt; margin-top: 0; }}
.contato a, .contato strong {{ color: #ffb36b; }}
.contato em {{ color: #cbbfd4; }}
</style></head><body>
<section class="capa">
  <div class="marca"><span class="ico"><svg width="26" height="26" viewBox="0 0 24 24" fill="none"><rect x="3" y="4" width="14" height="16" rx="2.5" fill="#fff"/><path d="M17 8h2.5A1.5 1.5 0 0 1 21 9.5V18a2 2 0 0 1-2 2h-2" stroke="#fff" stroke-width="2" stroke-linecap="round"/><rect x="5.5" y="7" width="9" height="3" rx="1" fill="#ff5a2a"/><rect x="5.5" y="12" width="9" height="1.6" rx=".8" fill="#ff9a5a"/><rect x="5.5" y="15.2" width="6" height="1.6" rx=".8" fill="#ff9a5a"/></svg></span>Portal de Notícias</div>
  <div class="selo">PROPOSTA COMERCIAL</div>
  <h1>Seu portal de notícias<br><span>profissional e pronto</span></h1>
  <p class="sub">Site no padrão dos grandes portais, painel onde tudo se administra, anúncios que geram receita, Google Notícias, vídeos das redes, backup, monitoramento e atualizações pelo painel.</p>
  <div class="tela"><img src="{capa_img}" alt=""></div>
  <div class="tela2"><img src="{painel_img}" alt=""></div>
  <div class="rodape"><span>Desenvolvido por <b>Edton Braz</b></span><span>Valores sob consulta</span></div>
</section>
{corpo}
</body></html>'''


async def gerar() -> None:
    html = montar_html()
    with tempfile.NamedTemporaryFile('w', suffix='.html', delete=False, encoding='utf-8') as f:
        f.write(html)
        temp = f.name
    async with async_playwright() as p:
        browser = await p.chromium.launch(executable_path=CHROME, args=['--no-sandbox']) if CHROME else await p.chromium.launch()
        page = await browser.new_page()
        await page.goto('file://' + temp, wait_until='load')
        await page.pdf(
            path=str(SAIDA), format='A4', print_background=True, prefer_css_page_size=True,
            display_header_footer=True,
            header_template='<span></span>',
            footer_template='<div style="width:100%;font-size:7.5pt;color:#8a8f98;padding:0 14mm;display:flex;justify-content:space-between;font-family:Arial,sans-serif"><span>Portal de Notícias · Proposta comercial · Desenvolvido por Edton Braz</span><span><span class="pageNumber"></span>/<span class="totalPages"></span></span></div>',
        )
        await browser.close()
    os.unlink(temp)
    print(f'PDF gerado: {SAIDA} ({SAIDA.stat().st_size / 1048576:.1f} MB)')


if __name__ == '__main__':
    asyncio.run(gerar())
