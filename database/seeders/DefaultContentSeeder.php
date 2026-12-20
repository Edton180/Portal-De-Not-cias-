<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Database\Seeders;

use App\Models\Category;
use App\Models\HomeSection;
use App\Models\MenuItem;
use App\Models\Page;
use App\Support\HomePresets;
use Illuminate\Database\Seeder;

class DefaultContentSeeder extends Seeder
{
    public const CATEGORIES = [
        ['Política', 'politica', '#1f4e9c'],
        ['Polícia', 'policia', '#b91c1c'],
        ['Esportes', 'esportes', '#15803d'],
        ['Economia', 'economia', '#b45309'],
        ['Saúde', 'saude', '#0e7490'],
        ['Educação', 'educacao', '#6d28d9'],
        ['Cultura', 'cultura', '#be185d'],
        ['Entretenimento', 'entretenimento', '#c2410c'],
        ['Tecnologia', 'tecnologia', '#334155'],
        ['Brasil', 'brasil', '#047857'],
        ['Mundo', 'mundo', '#1e3a8a'],
        ['Concursos e empregos', 'concursos-e-empregos', '#4d7c0f'],
    ];

    public function run(): void
    {
        if (Category::count() === 0) {
            foreach (self::CATEGORIES as $i => [$name, $slug, $color]) {
                Category::create([
                    'name' => $name, 'slug' => $slug, 'color' => $color, 'position' => $i + 1,
                    'description' => 'Notícias de '.mb_strtolower($name).', atualizadas a toda hora.',
                    'show_in_menu' => $i < 10,
                ]);
            }
        }

        if (Page::count() === 0) {
            $pages = [
                ['Quem somos', 'quem-somos', '<p>Somos um portal de notícias independente, comprometido com a informação apurada, plural e de interesse público.</p><p>Edite este texto em <strong>Painel › Páginas</strong>.</p>'],
                ['Expediente', 'expediente', '<p><strong>Editor-chefe:</strong> nome do responsável</p><p><strong>Redação:</strong> nomes dos repórteres</p><p><strong>Comercial:</strong> e-mail e telefone</p>'],
                ['Anuncie', 'anuncie', '<p>Fale com o nosso comercial para anunciar no portal: banners na página inicial, nas matérias, carrossel, conteúdo patrocinado e newsletter.</p><p>Envie uma mensagem pela página <a href="/contato">Fale conosco</a>.</p>'],
                ['Política de privacidade', 'politica-de-privacidade', '<h2>Quais dados coletamos</h2><p>Coletamos o nome e o e-mail informados em comentários, na newsletter, no "Envie sua notícia" e no "Fale conosco", e dados de navegação por cookies.</p><h2>Para que usamos</h2><p>Para responder mensagens, publicar comentários aprovados, enviar a newsletter, medir a audiência e exibir anúncios.</p><h2>Cookies e anúncios</h2><p>Parceiros como o Google podem usar cookies para exibir anúncios com base em visitas anteriores. Você pode recusar os cookies não necessários na barra de cookies ou em "Preferências de cookies", no rodapé.</p><h2>Seus direitos (LGPD)</h2><p>Você pode pedir acesso, correção ou exclusão dos seus dados pelo Fale conosco.</p>'],
                ['Termos de uso', 'termos-de-uso', '<p>O conteúdo deste portal é protegido por direitos autorais. A reprodução é permitida com citação da fonte e link para a matéria original.</p>'],
                ['Trabalhe conosco', 'trabalhe-conosco', '<p>Envie seu currículo e portfólio pela página <a href="/contato">Fale conosco</a>, com o assunto "Trabalhe conosco".</p>'],
            ];
            foreach ($pages as $i => [$title, $slug, $body]) {
                Page::create(['title' => $title, 'slug' => $slug, 'body' => $body, 'position' => $i + 1]);
            }
        }

        // privacidade (com os textos do Google), termos, quem somos e expediente sempre com conteúdo real, nunca texto de exemplo
        \App\Support\PaginasObrigatorias::garantir();

        if (MenuItem::count() === 0) {
            foreach ([['Anuncie', 'anuncie'], ['Expediente', 'expediente']] as $i => [$label, $slug]) {
                MenuItem::create(['location' => 'top', 'label' => $label, 'page_id' => Page::where('slug', $slug)->value('id'), 'position' => $i + 1]);
            }
        }

        if (HomeSection::count() === 0) {
            HomePresets::apply('completo');
        }
    }
}
