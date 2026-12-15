<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use App\Models\Category;
use App\Models\Post;
use App\Models\Tag;
use App\Services\RssFeed;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Organiza matérias antigas (importadas sem editoria ou sem tags): sugere a editoria pelo
 * assunto e liga as tags de região/tema que aparecem no texto. Nunca remove nada: só preenche.
 */
final class Organizador
{
    /** Palavras que indicam cada editoria (chave = nome da editoria sem acento). */
    public const SINONIMOS = [
        'politica' => ['prefeito', 'prefeita', 'vereador', 'vereadora', 'camara', 'eleicao', 'eleito', 'deputado', 'senador', 'governador', 'partido', 'candidato', 'mandato', 'legislativo'],
        'policia' => ['preso', 'presa', 'prisao', 'policia militar', 'policia civil', 'homicidio', 'trafico', 'assalto', 'roubo', 'delegacia', 'apreendido', 'suspeito', 'furto', 'pm'],
        'policial' => ['preso', 'presa', 'prisao', 'policia militar', 'policia civil', 'homicidio', 'trafico', 'assalto', 'roubo', 'delegacia', 'apreendido', 'suspeito', 'furto', 'pm'],
        'esportes' => ['futebol', 'campeonato', 'atleta', 'torneio', 'copa', 'gol', 'jogo', 'treinador', 'clube'],
        'esporte' => ['futebol', 'campeonato', 'atleta', 'torneio', 'copa', 'gol', 'jogo', 'treinador', 'clube'],
        'economia' => ['inflacao', 'imposto', 'salario', 'mercado', 'banco', 'dolar', 'pix', 'receita federal', 'tarifa', 'empresa', 'emprego'],
        'saude' => ['hospital', 'vacina', 'vacinacao', 'doenca', 'sus', 'medico', 'tratamento', 'anvisa', 'paciente', 'dengue'],
        'educacao' => ['escola', 'aluno', 'alunos', 'professor', 'universidade', 'enem', 'vestibular', 'matricula', 'inscricoes', 'estudantes', 'faculdade'],
        'cultura' => ['festival', 'teatro', 'danca', 'musica', 'exposicao', 'carnaval', 'arte', 'artista', 'folclore'],
        'entretenimento' => ['famoso', 'famosa', 'cantor', 'cantora', 'ator', 'atriz', 'novela', 'reality', 'show', 'filme', 'celebridade'],
        'tecnologia' => ['aplicativo', 'internet', 'celular', 'inteligencia artificial', 'software', 'tecnologia', 'app'],
        'mundo' => ['eua', 'estados unidos', 'reino unido', 'china', 'russia', 'europa', 'ucrania', 'israel', 'internacional'],
    ];

    /** @var Collection<int, Category> */
    private Collection $categorias;

    /** @var array<string, Tag> nome normalizado => tag existente */
    private array $tags = [];

    /** @var list<string> nomes de regiões (cidades etc.) informados pelo usuário */
    private array $regioes;

    /** @param list<string> $regioes */
    public function __construct(array $regioes = [])
    {
        $this->categorias = Category::query()->where('is_active', true)->get();
        foreach (Tag::query()->get() as $t) {
            if (mb_strlen($t->name) >= 3) {
                $this->tags[trim(self::norm($t->name))] = $t;
            }
        }
        $this->regioes = array_values(array_filter(array_map(fn ($r) => trim((string) $r), $regioes), fn ($r) => mb_strlen($r) >= 3));
    }

    /** Texto sem acento, minúsculo, só letras e números, cercado de espaços (para achar palavras inteiras). */
    public static function norm(string $s): string
    {
        return ' '.trim((string) preg_replace('/[^a-z0-9]+/', ' ', strtolower(Str::ascii($s)))).' ';
    }

    /** @return array<string, int> pontos por editoria (id => pontos) */
    public function pontos(Post $p): array
    {
        $titulo = self::norm(trim(($p->kicker ? $p->kicker.' ' : '').$p->title));
        $corpo = self::norm(Str::limit(strip_tags((string) ($p->excerpt.' '.$p->subtitle.' '.$p->body)), 1800, ''));
        $out = [];
        foreach ($this->categorias as $c) {
            $nome = trim(self::norm($c->name));
            $termos = [[$nome, 4]];
            foreach (self::SINONIMOS[$nome] ?? [] as $s) {
                $termos[] = [$s, 3];
            }
            $pts = 0;
            $corpoPts = 0;
            foreach ($termos as [$t, $peso]) {
                $needle = ' '.$t.' ';
                $pts += substr_count($titulo, $needle) > 0 ? $peso : 0;
                $corpoPts += min(2, substr_count($corpo, $needle));
            }
            $out[$c->id] = $pts + min(6, $corpoPts);
        }

        return $out;
    }

    /**
     * @return array{categoria: ?Category, troca: bool, tags: array<string, string>, pontos: int}
     *               tags: slug => nome das tags a ligar
     */
    public function analisar(Post $p, bool $trocar = false): array
    {
        $pontos = $this->pontos($p);
        arsort($pontos);
        $melhorId = array_key_first($pontos);
        $melhor = $melhorId !== null ? (int) ($pontos[$melhorId]) : 0;
        $categoria = null;
        $troca = false;
        if ($melhorId !== null) {
            if (! $p->category_id && $melhor >= 3) {
                $categoria = $this->categorias->firstWhere('id', $melhorId);
            } elseif ($trocar && $p->category_id && (int) $melhorId !== (int) $p->category_id && $melhor >= 6 && $melhor >= ($pontos[$p->category_id] ?? 0) + 4) {
                $categoria = $this->categorias->firstWhere('id', $melhorId);
                $troca = $categoria !== null;
            }
        }

        $titulo = self::norm($p->title);
        $texto = $titulo.self::norm(Str::limit(strip_tags((string) ($p->excerpt.' '.$p->subtitle.' '.$p->body)), 3000, ''));
        $jaTem = $p->relationLoaded('tags') ? $p->tags->pluck('slug')->all() : $p->tags()->pluck('slug')->all();
        $achadas = [];
        $candidatas = [];
        foreach ($this->tags as $norm => $tag) {
            $candidatas[$tag->name] = $norm;
        }
        foreach ($this->regioes as $r) {
            $candidatas[$r] = trim(self::norm($r));
        }
        foreach ($candidatas as $nome => $norm) {
            $needle = ' '.$norm.' ';
            $noTexto = substr_count($texto, $needle);
            if ($noTexto === 0) {
                continue;
            }
            $slug = Str::slug($nome);
            if (in_array($slug, $jaTem, true) || isset($achadas[$slug])) {
                continue;
            }
            $achadas[$slug] = [$nome, (str_contains($titulo, $needle) ? 10 : 0) + $noTexto];
        }
        uasort($achadas, fn ($a, $b) => $b[1] <=> $a[1]);
        $tags = [];
        foreach (array_slice($achadas, 0, 6, true) as $slug => [$nome]) {
            $tags[$slug] = $nome;
        }

        return ['categoria' => $categoria, 'troca' => $troca, 'tags' => $tags, 'pontos' => $melhor];
    }

    /**
     * Varre um lote de matérias (da mais nova para a mais antiga, a partir do cursor).
     *
     * @return array{linhas: list<array{post: Post, sugestao: array}>, cursor: ?int, fim: bool, varridas: int}
     */
    public function lote(string $escopo, ?int $depois, bool $trocar, int $mostrar = 40, int $varrer = 400): array
    {
        $q = Post::query()->with(['category', 'tags'])->orderByDesc('id');
        if ($depois) {
            $q->where('id', '<', $depois);
        }
        if ($escopo === 'sem_editoria') {
            $q->whereNull('category_id');
        } elseif ($escopo === 'sem_tags') {
            $q->doesntHave('tags');
        }
        $linhas = [];
        $cursor = $depois;
        $varridas = 0;
        $fim = true;
        foreach ($q->limit($varrer)->get() as $p) {
            $varridas++;
            $cursor = $p->id;
            $s = $this->analisar($p, $trocar);
            if ($s['categoria'] || $s['tags']) {
                $linhas[] = ['post' => $p, 'sugestao' => $s];
            }
            if (count($linhas) >= $mostrar) {
                $fim = false;
                break;
            }
        }
        if ($varridas >= $varrer) {
            $fim = false;
        }

        return ['linhas' => $linhas, 'cursor' => $cursor, 'fim' => $fim, 'varridas' => $varridas];
    }

    /** Grava a sugestão: preenche (ou troca) a editoria e liga as tags, sem apagar nada. */
    public function aplicar(Post $p, array $s): void
    {
        if ($s['categoria'] ?? null) {
            Post::query()->whereKey($p->id)->toBase()->update(['category_id' => $s['categoria']->id]);
        }
        $ids = [];
        foreach ($s['tags'] ?? [] as $slug => $nome) {
            $ids[] = Tag::firstOrCreate(['slug' => $slug], ['name' => $nome])->id;
        }
        if ($ids) {
            $p->tags()->syncWithoutDetaching($ids);
        }
    }

    public static function terminou(): void
    {
        RssFeed::bump();
    }
}
