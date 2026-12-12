<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace Database\Seeders;

use App\Enums\PostStatus;
use App\Enums\PostType;
use App\Enums\Role;
use App\Models\Ad;
use App\Models\Advertiser;
use App\Models\Category;
use App\Models\Comment;
use App\Models\ContactMessage;
use App\Models\LiveUpdate;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\NewsletterSubscriber;
use App\Models\NewsTip;
use App\Models\Post;
use App\Models\Tag;
use App\Models\User;
use App\Services\NewsFeed;
use App\Support\HomePresets;
use App\Support\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Dados FICTÍCIOS para conhecer o portal e gerar as capturas de tela da documentação.
 * Uso: php artisan db:seed --class=DemoSeeder (ou a opção "dados de demonstração" do instalador).
 */
class DemoSeeder extends Seeder
{
    private string $font;

    public function run(): void
    {
        $this->font = base_path('vendor/dompdf/dompdf/lib/fonts/DejaVuSans-Bold.ttf');
        $this->call(DefaultContentSeeder::class);

        $users = $this->users();
        $regiao = Category::firstOrCreate(['slug' => 'regiao'], ['name' => 'Região', 'color' => '#0f766e', 'position' => 0, 'description' => 'Notícias das cidades da região.']);
        foreach (['Tucuruí', 'Breu Branco', 'Novo Repartimento', 'Goianésia do Pará', 'Jacundá', 'Marabá', 'Belém'] as $i => $city) {
            Category::firstOrCreate(['slug' => Str::slug($city)], ['name' => $city, 'parent_id' => $regiao->id, 'position' => $i + 1, 'color' => '#0f766e']);
        }

        $tags = collect(['Eleições 2026', 'Saúde pública', 'Chuvas', 'Rodovia BR-422', 'Hidrelétrica', 'Futebol paraense', 'Educação', 'Segurança', 'Economia local', 'Cultura popular'])
            ->map(fn ($t) => Tag::firstOrCreate(['slug' => Str::slug($t)], ['name' => $t]));

        $palette = ['#c4170c', '#0b57d0', '#0f7a3e', '#ff6a00', '#13294b', '#7c3aed', '#0e7490', '#b45309', '#be185d', '#334155'];
        $cats = Category::all()->keyBy('slug');
        $news = $this->headlines();
        $now = now();

        foreach ($news as $i => [$slugCat, $kicker, $title, $subtitle]) {
            $cat = $cats[$slugCat] ?? $cats->first();
            $type = match (true) {
                $i === 3 => PostType::Live,
                in_array($i, [8, 17, 26, 33], true) => PostType::Video,
                in_array($i, [12, 21, 30, 38], true) => PostType::Opinion,
                default => PostType::News,
            };
            $author = $type === PostType::Opinion ? $users['columnist'] : $users[['reporter', 'reporter2', 'editor'][$i % 3]];
            $cover = $this->image("capa-{$i}", 1600, 900, $palette[$i % count($palette)], $cat->name, $title);
            $post = Post::create([
                'type' => $type->value,
                'status' => PostStatus::Published->value,
                'user_id' => $author->id,
                'editor_id' => $users['editor']->id,
                'category_id' => $cat->id,
                'kicker' => $kicker,
                'title' => $title,
                'subtitle' => $subtitle,
                'slug' => Post::uniqueSlug($title),
                'body' => $this->body($title),
                'cover_path' => $cover,
                'cover_caption' => 'Imagem ilustrativa gerada para a demonstração do portal.',
                'cover_credit' => 'Redação',
                'video_url' => $type === PostType::Video ? 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' : null,
                'location' => $cat->parent_id ? $cat->name.' (PA)' : null,
                'is_headline' => $i < 5,
                'is_featured' => $i >= 5 && $i < 11,
                'is_breaking' => $i < 2,
                'is_sponsored' => $i === 19,
                'sponsor_name' => $i === 19 ? 'Loja Exemplo' : null,
                'allow_comments' => true,
                'reading_time' => 3,
                'views' => random_int(150, 9000),
                'published_at' => $now->copy()->subMinutes(12 + $i * 47),
            ]);
            $post->tags()->sync($tags->random(2)->pluck('id'));
            DB::table('post_views_daily')->insert(['post_id' => $post->id, 'day' => now()->toDateString(), 'views' => random_int(20, 900)]);

            if ($type === PostType::Live) {
                foreach (['Equipes chegam ao local e começam a avaliar a situação.', 'Defesa Civil confirma que não há feridos até o momento.', 'Trânsito segue em meia pista no trecho; motoristas devem evitar a região.', 'Prefeitura divulga telefone para informações: 199.'] as $n => $text) {
                    LiveUpdate::create(['post_id' => $post->id, 'user_id' => $users['reporter']->id, 'title' => $n === 1 ? 'Sem feridos' : null, 'body' => $text, 'is_pinned' => $n === 1, 'created_at' => now()->subMinutes(40 - $n * 10)]);
                }
            }
            if ($i % 4 === 0) {
                Comment::create(['post_id' => $post->id, 'name' => 'Maria Leitora', 'email' => 'maria@example.com', 'body' => 'Ótima matéria, obrigado pela informação!', 'status' => 'approved']);
                Comment::create(['post_id' => $post->id, 'name' => 'João', 'email' => 'joao@example.com', 'body' => 'Alguém sabe se vale também para o bairro novo?', 'status' => 'pending']);
            }
        }

        // rascunhos e revisão, para mostrar o fluxo da redação
        foreach ([['draft', 'Pauta: balanço da safra de açaí na região'], ['review', 'Câmara analisa projeto de ciclovia na orla']] as [$status, $title]) {
            Post::create(['type' => 'news', 'status' => $status, 'user_id' => $users['reporter']->id, 'category_id' => $cats['economia']->id, 'title' => $title, 'slug' => Post::uniqueSlug($title), 'body' => $this->body($title), 'reading_time' => 2]);
        }

        $this->ads();

        foreach (['ana@example.com', 'carlos@example.com', 'bia@example.com'] as $n => $email) {
            NewsletterSubscriber::firstOrCreate(['email' => $email], ['token' => Str::random(48), 'confirmed_at' => $n < 2 ? now() : null]);
        }
        ContactMessage::create(['name' => 'Pedro Alves', 'email' => 'pedro@example.com', 'subject' => 'Correção', 'message' => 'Na matéria sobre a feira, o horário correto é 7h, não 8h.']);
        NewsTip::create(['name' => 'Leitor do bairro Jardim', 'phone' => '(94) 99999-0000', 'title' => 'Árvore caída na rua principal', 'message' => 'Uma árvore caiu depois da chuva e está bloqueando a rua desde cedo.', 'location' => 'Bairro Jardim', 'allow_name' => false]);

        Settings::flush();
        if (setting('site.name') === Settings::DEFAULTS['site.name']) {
            Settings::set(['site.name' => 'Portal Exemplo']);
        }
        Settings::set([
            'site.tagline' => 'Notícias da região, do Pará e do mundo',
            'site.email' => 'redacao@example.com',
            'site.whatsapp' => '(94) 99999-0000',
            'site.editor_in_chief' => 'Nome do Editor',
            'social.facebook' => 'https://facebook.com/',
            'social.instagram' => 'https://instagram.com/',
            'social.youtube' => 'https://youtube.com/',
            'social.tiktok' => 'https://tiktok.com/',
            'social.x' => 'https://x.com/',
        ]);

        // menu com submenu de região, como nos portais regionais
        if (MenuItem::where('location', 'header')->count() === 0) {
            $pos = 1;
            $reg = MenuItem::create(['location' => 'header', 'label' => 'Região', 'category_id' => $regiao->id, 'position' => $pos++]);
            foreach ($regiao->children as $k => $child) {
                MenuItem::create(['location' => 'header', 'parent_id' => $reg->id, 'label' => $child->name, 'category_id' => $child->id, 'position' => $k + 1]);
            }
            foreach (Category::whereNull('parent_id')->where('slug', '!=', 'regiao')->where('show_in_menu', true)->orderBy('position')->take(9)->get() as $c) {
                MenuItem::create(['location' => 'header', 'label' => $c->name, 'category_id' => $c->id, 'position' => $pos++]);
            }
            MenuItem::create(['location' => 'header', 'label' => 'Vídeos', 'url' => '/videos', 'position' => $pos++]);
        }
        NewsFeed::flushCaches();
        HomePresets::apply('completo');
    }

    /** @return array<string, User> */
    private function users(): array
    {
        $make = fn (string $key, string $name, string $email, Role $role, string $job, string $bio) => [$key => User::firstOrCreate(['email' => $email], [
            'name' => $name, 'slug' => Str::slug($name), 'password' => 'demo1234', 'role' => $role, 'job_title' => $job, 'bio' => $bio,
        ])];

        return array_merge(
            $make('editor', 'Carla Mendes', 'editora@example.com', Role::Editor, 'Editora-chefe', 'Jornalista há 15 anos, coordena a redação e a cobertura de política.'),
            $make('reporter', 'Rafael Souza', 'reporter@example.com', Role::Reporter, 'Repórter', 'Repórter de cidades e polícia.'),
            $make('reporter2', 'Juliana Lima', 'reporter2@example.com', Role::Reporter, 'Repórter', 'Cobre economia, educação e saúde.'),
            $make('columnist', 'Prof. Antônio Ribeiro', 'colunista@example.com', Role::Columnist, 'Colunista', 'Historiador e professor, escreve sobre a Amazônia e o desenvolvimento regional.'),
            $make('commercial', 'Equipe Comercial', 'comercial@example.com', Role::Commercial, 'Comercial', ''),
        );
    }

    private function ads(): void
    {
        $adv = Advertiser::firstOrCreate(['name' => 'Loja Exemplo'], ['contact_name' => 'Fulano', 'email' => 'contato@example.com']);
        $adv2 = Advertiser::firstOrCreate(['name' => 'Supermercado Modelo'], ['contact_name' => 'Beltrano']);
        $banner = function (string $name, string $position, int $w, int $h, string $color, string $text, $advertiser, array $extra = []) {
            $path = $this->image('banner-'.Str::slug($name), $w, $h, $color, 'Publicidade', $text, 'banners');
            $ad = Ad::create(array_merge([
                'advertiser_id' => $advertiser->id, 'name' => $name, 'position' => $position, 'type' => 'image',
                'image_path' => $path, 'link_url' => 'https://example.com', 'width' => $w, 'height' => $h,
                'impressions' => random_int(2000, 40000), 'clicks' => random_int(10, 600),
            ], $extra));
            for ($d = 13; $d >= 0; $d--) {
                DB::table('ad_stats_daily')->insert(['ad_id' => $ad->id, 'day' => now()->subDays($d)->toDateString(), 'impressions' => random_int(300, 3000), 'clicks' => random_int(2, 60)]);
            }
        };
        $banner('Super banner topo', 'header_top', 970, 90, '#0f172a', 'Seu anúncio aqui · 970x90', $adv);
        $banner('Carrossel 1 - Ofertas', 'home_carousel', 1200, 250, '#b91c1c', 'Ofertas da semana', $adv2);
        $banner('Carrossel 2 - Inauguração', 'home_carousel', 1200, 250, '#0b57d0', 'Inauguração: venha conhecer', $adv);
        $banner('Carrossel 3 - Delivery', 'home_carousel', 1200, 250, '#15803d', 'Peça pelo WhatsApp', $adv2);
        $banner('Retângulo lateral', 'sidebar_top', 300, 250, '#7c3aed', 'Anuncie · 300x250', $adv);
        $banner('Meia página lateral', 'sidebar_sticky', 300, 600, '#ea580c', '300x600', $adv2);
        $banner('Dentro da matéria', 'article_inside', 336, 280, '#0e7490', 'Anúncio no texto', $adv);
        $banner('Billboard home', 'home_after_headline', 970, 250, '#be185d', 'Billboard 970x250', $adv2);
        $banner('Celular rodapé', 'mobile_sticky', 320, 50, '#111827', 'Anúncio celular 320x50', $adv, ['device' => 'mobile']);
        Ad::create(['name' => 'Exemplo AdSense (configure o ID)', 'position' => 'article_after', 'type' => 'adsense', 'adsense_slot' => '1234567890', 'adsense_format' => 'auto', 'is_active' => false]);
        Ad::create(['name' => 'Exemplo Taboola/Outbrain (código)', 'position' => 'article_after', 'type' => 'html', 'html' => '<div style="padding:20px;border:1px dashed #999">Cole aqui o código da rede de anúncios</div>', 'is_active' => false]);
    }

    /** Imagem de demonstração gerada na hora (degradê + texto), gravada como se fosse enviada. */
    private function image(string $name, int $w, int $h, string $hex, string $label, string $text, string $folder = 'demo'): string
    {
        $img = imagecreatetruecolor($w, $h);
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');
        for ($y = 0; $y < $h; $y++) {
            $f = $y / max(1, $h);
            $c = imagecolorallocate($img, (int) ($r * (1 - $f * .55)), (int) ($g * (1 - $f * .55)), (int) ($b * (1 - $f * .55)));
            imageline($img, 0, $y, $w, $y, $c);
        }
        $white = imagecolorallocatealpha($img, 255, 255, 255, 0);
        $soft = imagecolorallocatealpha($img, 255, 255, 255, 100);
        for ($k = 0; $k < 6; $k++) {
            imagefilledellipse($img, random_int(0, $w), random_int(0, $h), random_int((int) ($h * .3), (int) ($h * 1.2)), random_int((int) ($h * .3), (int) ($h * 1.2)), $soft);
        }
        if (is_file($this->font)) {
            $size = max(10, (int) ($h * ($h > 200 ? .055 : .22)));
            imagettftext($img, (int) ($size * .7), 0, (int) ($w * .05), (int) ($h * .18 + $size), $white, $this->font, mb_strtoupper($label));
            $lines = explode("\n", wordwrap($text, $h > 200 ? 38 : 60, "\n"));
            foreach (array_slice($lines, 0, 3) as $n => $line) {
                imagettftext($img, $size, 0, (int) ($w * .05), (int) ($h * ($h > 200 ? .45 : .62) + $n * $size * 1.5), $white, $this->font, $line);
            }
        }
        $dir = public_path('uploads/'.$folder);
        @mkdir($dir, 0755, true);
        $file = $name.'-'.Str::lower(Str::random(4));
        imagejpeg($img, "$dir/$file.jpg", 82);
        if ($folder === 'demo') {
            foreach (config('portal.image_sizes') as $size => $target) {
                $ratio = $h / $w;
                $v = imagecreatetruecolor($target, (int) ($target * $ratio));
                imagecopyresampled($v, $img, 0, 0, 0, 0, $target, (int) ($target * $ratio), $w, $h);
                imagewebp($v, "$dir/$file-$size.webp", 80);
            }
        }
        Media::create(['path' => "$folder/$file.jpg", 'original_name' => "$file.jpg", 'mime' => 'image/jpeg', 'size' => (int) filesize("$dir/$file.jpg"), 'width' => $w, 'height' => $h, 'alt' => $text]);

        return "$folder/$file.jpg";
    }

    private function body(string $title): string
    {
        $p = [
            'A informação foi confirmada à reportagem na manhã desta segunda-feira. De acordo com os responsáveis, as medidas começam a valer nos próximos dias e devem beneficiar milhares de moradores.',
            'Segundo a nota oficial, o planejamento levou em conta pedidos da população feitos nas últimas audiências públicas. Os detalhes serão publicados no diário oficial.',
            'Moradores ouvidos pela reportagem aprovaram a novidade, mas cobram rapidez. "Esperamos há muito tempo, agora é ver acontecer", disse uma comerciante do centro.',
            'Especialistas lembram que o acompanhamento da execução é fundamental para que os resultados apareçam. O tema deve voltar a ser discutido em reunião marcada para o próximo mês.',
            'A reportagem procurou os órgãos envolvidos para comentar os próximos passos e aguarda retorno. O espaço segue aberto.',
            'Quem tiver dúvidas pode procurar o atendimento presencial ou os canais oficiais de comunicação. O horário de funcionamento é das 8h às 14h.',
        ];

        return '<p>'.implode('</p><p>', array_slice($p, 0, 3)).'</p><h2>O que muda</h2><ul><li>Atendimento ampliado em todos os bairros</li><li>Novo canal de informações pelo WhatsApp</li><li>Prazo de 90 dias para a primeira etapa</li></ul><p>'.implode('</p><p>', array_slice($p, 3)).'</p><blockquote>"É um passo importante para a cidade", afirmou o secretário responsável.</blockquote>';
    }

    /** @return list<array{string, string, string, string}> */
    private function headlines(): array
    {
        return [
            ['tucurui', 'Infraestrutura', 'Prefeitura anuncia pavimentação de 40 ruas em bairros da cidade', 'Obras começam em dezembro e devem durar seis meses, segundo o cronograma divulgado'],
            ['policia', 'Segurança', 'Operação integrada reforça policiamento no fim de ano', 'Mais de 200 agentes vão atuar em pontos de grande movimento até janeiro'],
            ['politica', 'Eleições 2026', 'Câmara aprova orçamento do próximo ano com foco em saúde e educação', 'Texto segue para sanção do prefeito; emendas somam 18% do total'],
            ['regiao', 'Ao vivo', 'Chuva forte alaga ruas e Defesa Civil monitora áreas de risco', 'Acompanhe as atualizações da cobertura em tempo real'],
            ['esportes', 'Futebol', 'Time da cidade vence de virada e garante vaga na semifinal', 'Gol decisivo saiu nos acréscimos e levou a torcida à loucura'],
            ['economia', 'Empregos', 'Feira de empregos oferece mais de 500 vagas nesta semana', 'Candidatos devem levar documento com foto e carteira de trabalho'],
            ['saude', 'Saúde pública', 'Campanha de vacinação é ampliada para todas as idades', 'Postos funcionam em horário estendido até sexta-feira'],
            ['educacao', 'Educação', 'Escolas da rede municipal recebem novos laboratórios de informática', 'Investimento beneficia cerca de 6 mil alunos'],
            ['cultura', 'Vídeo', 'Festival de música regional reúne artistas de várias cidades', 'Veja como foi a primeira noite do evento na orla'],
            ['breu-branco', 'Breu Branco', 'Moradores de Breu Branco ganham nova unidade de saúde', 'Unidade terá atendimento de clínico geral, pediatria e odontologia'],
            ['brasil', 'Brasil', 'Governo federal anuncia novas regras para o programa habitacional', 'Faixa de renda foi ampliada e juros ficam menores'],
            ['mundo', 'Mundo', 'Cúpula internacional discute metas para proteger a Amazônia', 'Líderes de 40 países participam do encontro'],
            ['politica', 'Opinião', 'O que a região precisa cobrar dos próximos governantes', 'Infraestrutura, saúde e emprego seguem no topo da lista'],
            ['tecnologia', 'Tecnologia', 'Internet de alta velocidade chega a comunidades ribeirinhas', 'Projeto leva conexão a escolas e postos de saúde'],
            ['entretenimento', 'Famosos', 'Cantora paraense lança álbum gravado no interior do estado', 'Disco mistura carimbó, brega e música eletrônica'],
            ['novo-repartimento', 'Novo Repartimento', 'Estrada vicinal é recuperada e reduz tempo de viagem pela metade', 'Agricultores comemoram a melhora para escoar a produção'],
            ['maraba', 'Marabá', 'Marabá recebe evento de inovação com startups da região', 'Programação gratuita tem palestras e oficinas'],
            ['esportes', 'Vídeo', 'Veja os gols da rodada do campeonato regional', 'Resumo com os melhores momentos dos jogos do fim de semana'],
            ['economia', 'Comércio', 'Comércio projeta aumento de 12% nas vendas de fim de ano', 'Lojistas apostam em promoções e horário estendido'],
            ['economia', 'Patrocinado', 'Loja Exemplo inaugura espaço com ofertas especiais', 'Conteúdo patrocinado: conheça as novidades da loja'],
            ['saude', 'Saúde', 'Hospital regional amplia número de leitos de UTI', 'Ampliação deve reduzir a espera por transferências'],
            ['cultura', 'Opinião', 'A cultura popular como motor da economia local', 'Festas e tradições geram renda e identidade'],
            ['policia', 'Polícia', 'Polícia prende suspeito de furtos no centro comercial', 'Câmeras de segurança ajudaram na identificação'],
            ['educacao', 'Concursos', 'Inscrições para concurso da educação terminam nesta semana', 'São 320 vagas para professores e técnicos'],
            ['jacunda', 'Jacundá', 'Jacundá realiza mutirão de limpeza dos igarapés', 'Ação reuniu voluntários e escolas da cidade'],
            ['brasil', 'Economia', 'Inflação desacelera e alimentos ficam mais baratos no mês', 'Índice foi o menor dos últimos dois anos'],
            ['entretenimento', 'Vídeo', 'Bastidores do maior festival de quadrilhas juninas da região', 'Grupos ensaiam o ano inteiro para a disputa'],
            ['tecnologia', 'Inovação', 'Estudantes criam aplicativo para monitorar o nível dos rios', 'Ferramenta avisa moradores sobre risco de enchente'],
            ['goianesia-do-para', 'Goianésia do Pará', 'Goianésia do Pará inaugura praça com academia ao ar livre', 'Espaço tem iluminação em LED e área para crianças'],
            ['mundo', 'Clima', 'Relatório aponta recorde de temperatura no planeta', 'Cientistas alertam para eventos extremos mais frequentes'],
            ['politica', 'Opinião', 'Transparência pública não é favor, é obrigação', 'Portais de dados abertos precisam ser fáceis de usar'],
            ['esportes', 'Esportes', 'Atletas da cidade conquistam medalhas em torneio estadual', 'Delegação volta com 14 medalhas, sendo 5 de ouro'],
            ['saude', 'Bem-estar', 'Caminhada na orla vira hábito e reúne centenas aos domingos', 'Grupo oferece orientação gratuita de educadores físicos'],
            ['cultura', 'Vídeo', 'Artesãos mostram técnicas tradicionais de cerâmica', 'Conheça o trabalho passado de geração em geração'],
            ['belem', 'Belém', 'Belém se prepara para receber grande evento internacional', 'Obras de mobilidade estão na reta final'],
            ['economia', 'Agro', 'Produção de cacau bate recorde e anima produtores da região', 'Preço em alta e clima favorável explicam o resultado'],
            ['educacao', 'Educação', 'Universidade abre inscrições para cursos gratuitos', 'Há opções presenciais e a distância'],
            ['policia', 'Trânsito', 'Novo semáforo é instalado em cruzamento movimentado', 'Mudança atende a um pedido antigo dos moradores'],
            ['politica', 'Opinião', 'O papel do jornalismo local na democracia', 'Sem imprensa local, quem fiscaliza o poder perto de nós?'],
            ['concursos-e-empregos', 'Oportunidade', 'Empresa de energia abre processo seletivo com 80 vagas', 'Há vagas para nível médio, técnico e superior'],
        ];
    }
}
