<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */
namespace App\Support;

use App\Models\Ad;
use App\Models\Category;
use App\Models\Page;
use App\Models\Post;
use App\Services\AdService;

/**
 * Conferência de conformidade com as políticas do Google AdSense, mostrada em Configurações › Anúncios.
 * Cada item vem como ok, atenção (corrija) ou pendente (depende do dono do portal). Não garante aprovação: quem decide é o Google.
 */
class ConformidadeAdsense
{
    /** @return list<array{estado: string, titulo: string, detalhe: string}> */
    public static function verificar(): array
    {
        $itens = [];
        $add = function (string $estado, string $titulo, string $detalhe) use (&$itens): void {
            $itens[] = ['estado' => $estado, 'titulo' => $titulo, 'detalhe' => $detalhe];
        };

        $priv = Page::where('slug', 'politica-de-privacidade')->where('is_published', true)->first();
        if (! $priv) {
            $add('atencao', 'Política de privacidade', 'A página não existe ou está despublicada. Crie em Páginas com o endereço "politica-de-privacidade".');
        } elseif (! PaginasObrigatorias::temFrasesGoogle((string) $priv->body)) {
            $add('atencao', 'Política de privacidade: textos do Google', 'Faltam textos exigidos pelo Google (cookies de terceiros, Configurações de anúncios, aboutads.info, link "partner-sites"). Edite a página ou use o texto padrão em Páginas.');
        } else {
            $add('ok', 'Política de privacidade', 'Publicada, com os textos exigidos pelo Google sobre cookies, anúncios personalizados, Configurações de anúncios, aboutads.info e "partner-sites".');
        }

        foreach (['quem-somos' => 'Quem somos (Sobre)', 'termos-de-uso' => 'Termos de uso', 'expediente' => 'Expediente'] as $slug => $nome) {
            $p = Page::where('slug', $slug)->where('is_published', true)->first();
            $texto = $p ? trim(strip_tags((string) $p->body)) : '';
            if (! $p) {
                $add('atencao', $nome, 'Página não encontrada ou despublicada.');
            } elseif (mb_strlen($texto) < 200 || preg_match('/Edite este texto|nome do responsável|em construção|lorem ipsum/i', $texto)) {
                $add('atencao', $nome, 'A página parece ter texto de exemplo ou é curta demais. Escreva o conteúdo real em Páginas.');
            } else {
                $add('ok', $nome, 'Publicada e com conteúdo.');
            }
        }
        $add('ok', 'Fale conosco e links no rodapé', 'A página de contato e os links de Privacidade, Termos e Quem somos aparecem no rodapé de todas as páginas.');

        $banner = (bool) setting('privacy.cookie_banner', true);
        $add($banner ? 'ok' : 'atencao', 'Aviso de cookies (LGPD)', $banner ? 'Barra de cookies ligada, com "Preferências de cookies" no rodapé.' : 'Ligue a barra de cookies em Configurações › Privacidade.');
        $gate = (bool) setting('ads.require_consent', false);
        $add($gate ? 'ok' : 'pendente', 'Anúncios só depois do consentimento', $gate ? 'Os códigos de anúncio só rodam depois que o leitor aceita os cookies de publicidade.' : 'Está desligado, então os anúncios carregam antes do aceite (a barra de cookies continua informando o leitor). Se o portal tiver leitores na Europa, ou você quiser a opção mais restrita, ligue "Só carregar anúncios depois do consentimento" nesta aba. Isso reduz a receita, por isso a escolha é sua.');
        $add('pendente', 'Mensagem de consentimento para Espaço Econômico Europeu, Reino Unido e Suíça (CMP)', 'Se o portal tiver leitores nesses locais, o Google exige um CMP certificado (TCF). Configure no AdSense em Privacidade e mensagens (mensagem de consentimento do Google, gratuita). Isso é feito na sua conta AdSense, não no código do portal.');

        $client = trim((string) setting('ads.adsense_client'));
        $add($client !== '' ? 'ok' : 'atencao', 'ID de editor do AdSense e ads.txt', $client !== '' ? 'ID salvo; o endereço /ads.txt é gerado sozinho com a linha do Google.' : 'Informe o ID do AdSense (ca-pub-...) para gerar o ads.txt e colocar o código no topo.');

        $proibidos = Ad::query()->whereIn('position', ['popup', 'mobile_sticky'])->where(fn ($q) => $q->whereIn('type', ['adsense', 'admanager', 'auto'])->orWhere('html', 'like', '%adsbygoogle%')->orWhere('html', 'like', '%googlesyndication%')->orWhere('html', 'like', '%googletag%'))->count();
        $add($proibidos === 0 ? 'ok' : 'atencao', 'Sem AdSense em janela sobre o site ou faixa fixa', $proibidos === 0 ? 'Nenhum anúncio do Google em popup ou faixa fixa. O sistema também bloqueia esses anúncios nessas posições.' : $proibidos.' anúncio(s) do Google em popup/faixa fixa: o sistema já não os exibe; mude a posição ou apague.');

        $add('ok', 'Páginas sem conteúdo ficam sem anúncio', 'Páginas institucionais, contato, avisos e agradecimentos, erros, login, busca sem resultado e editorias vazias não recebem anúncios.');
        $semEditoria = Category::where('no_ads', true)->count();
        $semMateria = Post::query()->published()->where('hide_ads', true)->count();
        $add('ok', 'Conteúdo restrito (armas, drogas, bebidas, apostas, violência gráfica, saúde com promessa de cura)', 'Marque "Sem anúncios nesta editoria" na editoria ou "Sem anúncios" na matéria. Hoje: '.$semEditoria.' editoria(s) e '.$semMateria.' matéria(s) sem anúncio. Decida página a página: o Google restringe esses temas, mas a classificação final é dele.');
        $add('ok', 'Comentários', 'Moderação '.(setting('comments.moderation', 'always') === 'always' ? 'antes de publicar' : 'ajustada').', com proteção anti-spam e aceite da política de privacidade no formulário.');
        $add('ok', 'Sem incentivo a clique e sem imitar conteúdo', 'O sistema não altera o código do Google e não pede cliques.');
        $add('pendente', 'Conteúdo original e direitos autorais', 'O sistema não consegue julgar isso: publique texto próprio, identifique fontes e use fotos e vídeos com autorização. Matérias importadas de outros sites precisam ser revisadas por você.');
        $add('pendente', 'Site voltado a crianças (COPPA / TFCD)', 'O portal não é direcionado a crianças. Se um dia houver conteúdo infantil, marque no AdSense a opção de tratamento para crianças e desligue a publicidade personalizada.');
        $add('ok', 'Dados pessoais e localização', 'Nenhum dado pessoal (nome, e-mail, IP) é enviado ao Google em endereços ou parâmetros de anúncio. O site não pede localização precisa.');

        return $itens;
    }
}
