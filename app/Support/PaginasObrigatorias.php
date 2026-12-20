<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */
namespace App\Support;

use App\Models\Page;
use Illuminate\Support\Facades\Cache;

/**
 * Páginas institucionais que o Google AdSense e a LGPD exigem (privacidade, termos, quem somos, expediente).
 * Cria as que faltam e troca só os textos de exemplo que nunca foram editados; texto escrito pelo dono do portal não é apagado.
 */
class PaginasObrigatorias
{
    public const MARCA_GOOGLE = '<!-- bloco-google-adsense -->';

    /** Frases que a política de privacidade precisa ter (Google AdSense). */
    public const FRASES_GOOGLE = ['aboutads.info', 'adssettings.google.com', 'policies.google.com/technologies/partner-sites', 'visitas anteriores'];

    /** Textos de exemplo antigos que significam "página ainda não preenchida". */
    private const TEXTOS_DE_EXEMPLO = ['Edite este texto em', 'nome do responsável', 'nomes dos repórteres', 'e-mail e telefone'];

    public static function garantir(): void
    {
        $site = trim((string) setting('site.name')) ?: 'este portal';

        foreach (self::modelos($site) as $slug => [$titulo, $corpo, $rodape, $pos]) {
            $pagina = Page::where('slug', $slug)->first();
            if (! $pagina) {
                Page::create(['title' => $titulo, 'slug' => $slug, 'body' => $corpo, 'is_published' => true, 'show_in_footer' => $rodape, 'position' => $pos]);

                continue;
            }
            $texto = (string) $pagina->body;
            $exemplo = trim(strip_tags($texto)) === '' || collect(self::TEXTOS_DE_EXEMPLO)->contains(fn (string $t): bool => str_contains($texto, $t));
            if ($exemplo || self::ehSementeAntiga($slug, $texto)) {
                $pagina->update(['body' => $corpo, 'is_published' => true]);
            } elseif ($slug === 'politica-de-privacidade' && ! self::temFrasesGoogle($texto)) {
                $pagina->update(['body' => rtrim($texto)."\n".self::blocoGoogle()]);
            }
        }
        Cache::forget('footer.pages');
        Cache::forget('footer.legal');
    }

    /** Links legais que aparecem no rodapé de todas as páginas, só os das páginas que existem e estão publicadas. */
    public static function linksDoRodape(): array
    {
        return Cache::remember('footer.legal', 300, function (): array {
            $rotulos = ['politica-de-privacidade' => 'Política de privacidade', 'termos-de-uso' => 'Termos de uso', 'quem-somos' => 'Quem somos'];
            $ok = Page::whereIn('slug', array_keys($rotulos))->where('is_published', true)->pluck('slug')->all();

            return array_filter($rotulos, fn (string $r, string $slug): bool => in_array($slug, $ok, true), ARRAY_FILTER_USE_BOTH);
        });
    }

    public static function temFrasesGoogle(string $texto): bool
    {
        $t = mb_strtolower($texto);
        foreach (self::FRASES_GOOGLE as $f) {
            if (! str_contains($t, $f)) {
                return false;
            }
        }

        return true;
    }

    /** Os textos curtos que a instalação antiga criava sozinha. */
    private static function ehSementeAntiga(string $slug, string $texto): bool
    {
        $antigos = [
            'politica-de-privacidade' => '<h2>Quais dados coletamos</h2><p>Coletamos o nome e o e-mail informados em comentários',
            'termos-de-uso' => '<p>O conteúdo deste portal é protegido por direitos autorais. A reprodução é permitida com citação da fonte',
            'quem-somos' => '<p>Somos um portal de notícias independente, comprometido com a informação apurada',
        ];

        return isset($antigos[$slug]) && str_starts_with(trim($texto), $antigos[$slug]) && mb_strlen(strip_tags($texto)) < 700;
    }

    /** Bloco que o Google exige na política de privacidade de quem usa o AdSense. */
    public static function blocoGoogle(): string
    {
        return self::MARCA_GOOGLE.'<h2>Publicidade, cookies de terceiros e o Google</h2>'
            .'<p>Fornecedores terceiros, incluindo o Google, usam cookies para veicular anúncios com base nas visitas anteriores do usuário a este e a outros sites. O uso de cookies de publicidade permite que o Google e os seus parceiros veiculem anúncios para você com base na sua visita a este e/ou a outros sites na internet.</p>'
            .'<p>Você pode desativar a publicidade personalizada nas <a href="https://adssettings.google.com" target="_blank" rel="noopener">Configurações de anúncios do Google</a> (adssettings.google.com). Também é possível desativar o uso de cookies de fornecedores terceiros para publicidade personalizada em <a href="https://www.aboutads.info" target="_blank" rel="noopener">www.aboutads.info</a>.</p>'
            .'<p>Para saber como o Google usa dados quando você usa sites ou apps dos nossos parceiros, leia <a href="https://policies.google.com/technologies/partner-sites" target="_blank" rel="noopener">Como o Google usa dados quando você usa sites ou apps dos nossos parceiros</a> (policies.google.com/technologies/partner-sites).</p>'
            .'<p>Além do Google, outras redes e fornecedores de anúncios podem veicular publicidade neste site. Eles podem usar cookies, web beacons, endereço IP e outros identificadores para exibir e medir anúncios; consulte as políticas de privacidade de cada fornecedor para saber como desativar a publicidade personalizada.</p>';
    }

    /** @return array<string, array{0: string, 1: string, 2: bool, 3: int}> slug => [título, corpo, mostrar no rodapé, posição] */
    public static function modelos(string $site): array
    {
        $s = e($site);
        $dpo = trim((string) setting('privacy.dpo_email'));
        $contato = $dpo !== '' ? 'pelo e-mail <a href="mailto:'.e($dpo).'">'.e($dpo).'</a> ou pela página <a href="/contato">Fale conosco</a>' : 'pela página <a href="/contato">Fale conosco</a>';

        $privacidade = '<p>Esta política explica como o <strong>'.$s.'</strong> trata os dados de quem visita o site, em linha com a Lei Geral de Proteção de Dados (Lei 13.709/2018, LGPD).</p>'
            .'<h2>Quem é o responsável</h2><p>O responsável pelo tratamento dos dados é a empresa ou pessoa que edita o '.$s.', identificada na página <a href="/pagina/expediente">Expediente</a> e no rodapé do site. Dúvidas, pedidos e reclamações: '.$contato.'.</p>'
            .'<h2>Quais dados coletamos</h2><ul><li><strong>Informados por você:</strong> nome e e-mail em comentários, na newsletter, em "Envie sua notícia" e no "Fale conosco", além do conteúdo da mensagem e de anexos enviados.</li><li><strong>Coletados automaticamente:</strong> endereço IP, tipo de navegador e aparelho, páginas visitadas, data e hora do acesso e a página de origem, obtidos por cookies, web beacons (pixels) e registros do servidor.</li></ul>'
            .'<h2>Para que usamos</h2><p>Responder mensagens, publicar comentários aprovados, enviar a newsletter a quem pediu, receber sugestões de pauta, medir a audiência, manter a segurança do site, prevenir spam e fraudes e exibir publicidade, que ajuda a financiar o jornalismo. As bases legais são o consentimento, o legítimo interesse (segurança e medição) e a execução do que você solicitou.</p>'
            .'<h2>Cookies</h2><p>Usamos cookies necessários (funcionamento e segurança), de medição de audiência e de publicidade. Os que não são necessários só são ativados depois do seu consentimento na barra de cookies, e você pode mudar a escolha a qualquer momento em "Preferências de cookies", no rodapé de todas as páginas, ou apagando os cookies no navegador.</p>'
            .self::blocoGoogle()
            .'<h2>Com quem compartilhamos</h2><p>Com fornecedores que nos ajudam a operar o site (hospedagem, e-mail, medição de audiência, anúncios e vídeos incorporados como YouTube, Instagram, TikTok e Facebook), que tratam os dados conforme as próprias políticas. Não vendemos seus dados pessoais. Podemos informar dados a autoridades quando a lei exigir.</p>'
            .'<h2>Por quanto tempo guardamos</h2><p>Pelo tempo necessário para cumprir as finalidades acima e as obrigações legais. Mensagens, comentários e inscrições ficam guardados até você pedir a exclusão.</p>'
            .'<h2>Seus direitos (LGPD)</h2><p>Você pode pedir confirmação do tratamento, acesso, correção, anonimização, portabilidade, eliminação dos dados tratados com consentimento, informação sobre compartilhamento e a revogação do consentimento. Faça o pedido '.$contato.'. Também pode reclamar à Autoridade Nacional de Proteção de Dados (ANPD).</p>'
            .'<h2>Crianças e adolescentes</h2><p>O '.$s.' é um portal de notícias para o público geral e não é direcionado a crianças. Não coletamos conscientemente dados de menores de 18 anos sem o consentimento de um responsável, e não veiculamos publicidade personalizada para quem sabemos ser menor. Se você é responsável e acredita que um menor nos enviou dados, fale conosco para excluí-los.</p>'
            .'<h2>Localização</h2><p>Não pedimos nem usamos a localização precisa do seu aparelho sem aviso claro e consentimento prévio.</p>'
            .'<h2>Segurança</h2><p>Usamos conexão segura (HTTPS), controle de acesso e cópias de segurança. Nenhum sistema é totalmente imune, mas agimos para proteger seus dados e avisamos em caso de incidente relevante.</p>'
            .'<h2>Mudanças nesta política</h2><p>Podemos atualizar este texto. A versão em vigor é sempre a desta página. Última atualização: '.now()->translatedFormat('d \d\e F \d\e Y').'.</p>';

        $termos = '<p>Ao usar o <strong>'.$s.'</strong> você concorda com estes termos.</p>'
            .'<h2>Conteúdo e direitos autorais</h2><p>Os textos, fotos, vídeos e marcas publicados pelo '.$s.' são protegidos por direitos autorais. É permitido citar trechos curtos com o nome do portal e link para a matéria original. Reprodução integral, venda ou uso comercial exigem autorização por escrito. Conteúdos de terceiros trazem a indicação do autor ou da fonte e pertencem a seus donos.</p>'
            .'<h2>Compromisso editorial</h2><p>Buscamos publicar informação apurada e de interesse público. Se encontrar um erro, fale conosco que corrigimos e registramos a correção. Pedidos de retirada de conteúdo por violação de direitos serão analisados com rapidez.</p>'
            .'<h2>Comentários e mensagens</h2><p>Os comentários são moderados antes de aparecer. Não publicamos conteúdo ilegal, ofensivo, discriminatório, que incite violência ou ódio, que viole direitos autorais ou de privacidade, spam ou propaganda. O autor do comentário é responsável pelo que escreve, e podemos recusar ou remover qualquer comentário.</p>'
            .'<h2>Publicidade</h2><p>O site exibe anúncios, identificados como publicidade, e pode ter conteúdo patrocinado, sempre sinalizado. Não somos responsáveis pelo conteúdo dos anúncios de terceiros nem pelos sites para onde eles levam. Não clique em anúncios para ajudar o portal: isso é proibido pelas regras das redes de anúncio.</p>'
            .'<h2>Links e embeds</h2><p>Links e conteúdos incorporados (YouTube, redes sociais) levam a serviços de terceiros, com termos e privacidade próprios.</p>'
            .'<h2>Limite de responsabilidade</h2><p>As notícias têm caráter informativo e não substituem orientação profissional (médica, jurídica ou financeira). O site pode ficar indisponível por manutenção ou falhas fora do nosso controle.</p>'
            .'<h2>Privacidade</h2><p>O tratamento de dados está descrito na <a href="/pagina/politica-de-privacidade">Política de privacidade</a>.</p>'
            .'<h2>Lei aplicável</h2><p>Estes termos seguem as leis do Brasil.</p>';

        $sobre = '<p>O <strong>'.$s.'</strong> é um portal de notícias independente, dedicado à informação apurada, plural e de interesse público para a sua região. Nossa equipe produz reportagens, coberturas ao vivo e vídeos próprios, e identifica a fonte do que não é de produção própria.</p>'
            .'<h2>O que publicamos</h2><p>Notícias locais e regionais, política, economia, segurança, saúde, educação, esportes, cultura e serviços, com apuração e checagem antes da publicação. Opinião e conteúdo patrocinado são sempre identificados.</p>'
            .'<h2>Correções</h2><p>Se encontrar uma informação incorreta, escreva pelo <a href="/contato">Fale conosco</a>. Corrigimos e registramos a mudança.</p>'
            .'<h2>Fale com a redação</h2><p>Sugestões de pauta em <a href="/envie-sua-noticia">Envie sua notícia</a> e contato geral, inclusive propostas comerciais, em <a href="/contato">Fale conosco</a>.</p>';

        $local = trim((string) setting('site.address'));
        $editor = trim((string) setting('site.editor_in_chief'));
        $cnpj = trim((string) setting('site.cnpj'));
        $exped = '<p>Informações de identificação do '.$s.'.</p><ul>'
            .($editor !== '' ? '<li><strong>Editor-chefe:</strong> '.e($editor).'</li>' : '')
            .($cnpj !== '' ? '<li><strong>CNPJ:</strong> '.e($cnpj).'</li>' : '')
            .($local !== '' ? '<li><strong>Endereço:</strong> '.e($local).'</li>' : '')
            .'<li><strong>Contato da redação:</strong> <a href="/contato">Fale conosco</a></li><li><strong>Sugestões de pauta:</strong> <a href="/envie-sua-noticia">Envie sua notícia</a></li></ul>'
            .'<h2>Responsabilidade editorial</h2><p>O conteúdo assinado expressa a opinião de quem o escreve. Conteúdo de terceiros e material patrocinado são identificados. Pedidos de correção, direito de resposta ou remoção seguem o que está descrito em <a href="/pagina/termos-de-uso">Termos de uso</a>.</p>';

        return [
            'politica-de-privacidade' => ['Política de privacidade', $privacidade, true, 4],
            'termos-de-uso' => ['Termos de uso', $termos, true, 5],
            'quem-somos' => ['Quem somos', $sobre, true, 1],
            'expediente' => ['Expediente', $exped, true, 2],
        ];
    }
}
