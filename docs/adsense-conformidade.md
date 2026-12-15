# Conformidade com as políticas do Google AdSense (versão 1.9.26)

Este documento mostra, item por item, o que o sistema já cumpre, o que foi corrigido na versão 1.9.26 e o que depende do dono do portal. **Nada aqui garante a aprovação**: quem decide é o Google, e as regras dele mudam. O mesmo quadro aparece no painel, em **Configurações › Anúncios › Conferência das políticas do Google AdSense**.

Fontes consultadas (Google): [Políticas do editor](https://support.google.com/adsense/answer/10008391), [Conteúdo obrigatório e privacidade](https://support.google.com/adsense/answer/1348695?hl=pt-BR), [Guia de políticas do AdSense](https://support.google.com/adsense/answer/23921) e [Restrições de conteúdo e comportamento](https://support.google.com/adsense/answer/10437795).

Legenda: **Conforme** (já estava certo) · **Corrigido** (mudou na 1.9.26) · **Não se aplica** · **Depende de você**.

## Lista de conferência

| # | Item | Situação | Evidência (onde ver / teste) |
|---|------|----------|------------------------------|
| 1 | Política de privacidade completa, com cookies de terceiros e Google (anúncios por visitas anteriores, Configurações de anúncios, aboutads.info, link "partner-sites", IP, cookies, web beacons, LGPD) | **Corrigido** | `app/Support/PaginasObrigatorias.php`; migração `2026_12_15_000001_adsense_compliance`; teste `politica_de_privacidade_tem_todos_os_textos_exigidos_pelo_google`. Texto próprio do portal nunca é apagado: só recebe o bloco do Google no fim, uma vez |
| 2 | Privacidade, Termos e Quem somos visíveis no rodapé de **todas** as páginas | **Corrigido** | Linha `footer-legal` no layout; teste `rodape_de_todas_as_paginas...` |
| 3 | Sobre, Contato, Termos e Privacidade com texto real (sem "em construção" nem texto de exemplo) | **Corrigido** (textos-modelo reais; veja pendências) | Teste `paginas_de_exemplo_viram_texto_real...` |
| 4 | Sem links quebrados, páginas vazias ou becos sem saída nas rotas públicas | **Conforme** (verificado) | Teste `paginas_publicas_nao_tem_links_internos_quebrados_nem_erro` percorre o site a partir da home e exige resposta 200/redirecionamento. Achou e corrigiu um link para uma página inexistente no texto de Quem somos |
| 5 | Consentimento LGPD funcionando | **Conforme** (barra) / **Depende de você** (trava dos anúncios) | Barra de cookies + "Preferências de cookies" no rodapé. A opção "Só carregar anúncios depois do consentimento" continua **desligada por padrão** (não mudei o que já funcionava); ligue se quiser a opção mais restrita, principalmente com leitores na Europa |
| 6 | CMP/TCF para Espaço Econômico Europeu, Reino Unido e Suíça | **Depende de você** | Ative a mensagem de consentimento do Google em AdSense › Privacidade e mensagens. É configuração na conta, não no código |
| 7 | Comentários moderados e com anti-spam | **Conforme** | Moderação "antes de publicar" por padrão (`comments.moderation`) |
| 8 | Conteúdo original, direitos autorais | **Depende de você** | O sistema não julga o texto. Revise matérias importadas, fontes e fotos |
| 9 | Conteúdo proibido | **Depende de você** | Não publicar conteúdo ilegal, perigoso, difamatório ou sexualmente explícito (também vale para comentários) |
| 10 | Conteúdo restrito (armas, drogas, bebidas, tabaco, apostas, violência gráfica, saúde com promessa de cura) | **Corrigido** | Novo "Sem anúncios nesta editoria" (campo `no_ads`) e o "Sem anúncios" por matéria já existente; ambos tiram anúncio e código automático |
| 11 | Anúncios que não cubram conteúdo nem forcem clique | **Corrigido** | `popup` e `mobile_sticky` não aceitam mais AdSense/Ad Manager/código do Google (o cadastro recusa e a exibição bloqueia) |
| 12 | Sem anúncio em páginas sem conteúdo (login, erro, agradecimento, aviso, institucionais, contato, busca vazia, editoria vazia) | **Corrigido** | Layout desliga anúncios nelas; o código automático do topo também (fica só a metatag de verificação). Teste `sem_anuncio_em_paginas_sem_conteudo...` |
| 13 | Não alterar o código do Google | **Conforme** | O sistema só insere o script oficial com o seu ID; "Colar o código do Google" apenas lê o `ca-pub-` |
| 14 | ads.txt e código no topo corretos | **Conforme** | `/ads.txt` gerado sozinho e sem redirecionamento (1.9.25) |
| 15 | Sem dados pessoais enviados ao Google; sem cookies em domínios do Google; localização só com consentimento | **Conforme** | Nenhum nome, e-mail ou IP vai em parâmetro de anúncio; o site não pede localização precisa |
| 16 | COPPA / tratamento para crianças (TFCD) | **Não se aplica** | Portal geral de notícias. Se um dia houver conteúdo infantil, declare no AdSense |
| 17 | HTTPS, robots.txt, sitemap.xml, responsivo | **Conforme** | `robots.txt` e `sitemap.xml` gerados pelo sistema; layout responsivo; HTTPS depende da hospedagem (ativado na Hostinger) |
| 18 | Acessibilidade básica (alt, teclado, contraste) | **Conforme (básico)** | Imagens com `alt`, links de rodapé com área de toque maior; medir Core Web Vitals e contraste no PageSpeed é uma verificação sua após instalar |

## O que depende de você

1. **Revisar e personalizar** os textos de Privacidade, Termos, Quem somos e Expediente em Painel › Páginas. Preencha também editor-chefe, CNPJ e endereço (Configurações) para o Expediente listá-los.
2. **Mensagem de consentimento do Google** (CMP) no AdSense, se houver leitores na Europa, Reino Unido ou Suíça.
3. **Marcar editorias sensíveis** como "Sem anúncios nesta editoria" e matérias pontuais como "Sem anúncios".
4. Publicar **conteúdo próprio e relevante** em volume suficiente: conteúdo de baixo valor ou copiado é um dos motivos mais comuns de reprovação.
5. Pagamentos e "Conte sobre você" do AdSense ficam por sua conta: o sistema nunca mexe nisso.

## Como atualizar

Painel › Atualizações (versão 1.9.26). A migração cria/atualiza as páginas obrigatórias sem apagar o que você já escreveu.
