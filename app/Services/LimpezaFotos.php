<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Services;

use App\Models\Post;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Limpeza das fotos repetidas dentro das matérias já importadas, em rodadas pequenas (serve para o comando
 * e para a tela do painel, que chama um passo por vez e por isso não esbarra no limite de tempo da hospedagem).
 *
 * Só muda a coluna `body` das matérias. Nenhum arquivo de foto é apagado, nenhuma tabela é recriada e
 * `updated_at` não é mexido. Cada rodada guarda em storage/app/limpeza-fotos/<rodada>/:
 *   relatorio.json  totais e exemplos;
 *   removidas.jsonl uma linha por matéria alterada (id, título, fotos tiradas, SHA-1 de cada uma e do texto antes/depois);
 *   corpos/<id>.html o texto ORIGINAL de cada matéria alterada (serve para desfazer).
 */
final class LimpezaFotos
{
    public const PASTA = 'app/limpeza-fotos';

    public function __construct(private readonly FotosDuplicadas $fotos)
    {
    }

    public static function raiz(): string
    {
        return storage_path(self::PASTA);
    }

    public static function valida(string $rodada): bool
    {
        return (bool) preg_match('/^\d{8}-\d{6}-(simulacao|aplicar)-[a-z0-9]{4}$/', $rodada);
    }

    /** Cria uma rodada nova e devolve o código dela. */
    public function nova(string $modo): string
    {
        if (! in_array($modo, ['simulacao', 'aplicar'], true)) {
            throw new RuntimeException('Modo inválido.');
        }
        if ($modo === 'aplicar' && ! $this->simulacaoRecente()) {
            throw new RuntimeException('Antes de aplicar, rode a simulação inteira e confira o relatório (vale por 3 dias).');
        }
        $rodada = now()->format('Ymd-His').'-'.$modo.'-'.Str::lower(Str::random(4));
        @mkdir(self::raiz().'/'.$rodada.'/corpos', 0755, true);
        $this->salvar($rodada, [
            'rodada' => $rodada, 'modo' => $modo, 'iniciada_em' => now()->toDateTimeString(), 'terminada_em' => null, 'ultimo_id' => 0,
            'examinadas' => 0, 'com_duplicacao' => 0, 'fotos_removidas' => 0, 'nao_confirmadas' => 0, 'diferentes' => 0,
            'materias_com_suspeitas' => 0, 'conflitos' => 0, 'desfeita_em' => null, 'exemplos' => [],
        ]);

        return $rodada;
    }

    /** @return array<string, mixed>|null */
    public function relatorio(string $rodada): ?array
    {
        $arquivo = self::raiz().'/'.$rodada.'/relatorio.json';

        return self::valida($rodada) && is_file($arquivo) ? json_decode((string) file_get_contents($arquivo), true) : null;
    }

    /** Rodadas anteriores, da mais nova para a mais antiga. @return list<array<string, mixed>> */
    public function rodadas(int $max = 10): array
    {
        $out = [];
        foreach (array_reverse(glob(self::raiz().'/*', GLOB_ONLYDIR) ?: []) as $dir) {
            if (count($out) >= $max) {
                break;
            }
            if (($r = $this->relatorio(basename($dir))) !== null) {
                $out[] = $r;
            }
        }

        return $out;
    }

    /** Existe uma simulação terminada nos últimos 3 dias? */
    public function simulacaoRecente(): bool
    {
        foreach ($this->rodadas(30) as $r) {
            if ($r['modo'] === 'simulacao' && $r['terminada_em'] && now()->diffInHours($r['terminada_em']) < 72) {
                return true;
            }
        }

        return false;
    }

    /**
     * Examina (e, no modo "aplicar", limpa) um lote de matérias depois do id informado.
     *
     * @return array<string, mixed> o relatório atualizado, com 'fim' => true quando acabaram as matérias
     */
    public function passo(string $rodada, int $lote = 40, ?int $apenas = null): array
    {
        $rel = $this->relatorio($rodada) ?? throw new RuntimeException('Rodada não encontrada.');
        if ($rel['terminada_em']) {
            return $rel + ['fim' => true];
        }
        $aplicar = $rel['modo'] === 'aplicar';

        $posts = Post::query()->where('id', '>', (int) $rel['ultimo_id'])
            ->when($apenas, fn ($q) => $q->where('id', $apenas))
            ->orderBy('id')->limit(max(1, $lote))->get(['id', 'title', 'body', 'cover_path']);

        foreach ($posts as $post) {
            $rel['ultimo_id'] = $post->id;
            $rel['examinadas']++;
            $r = $this->fotos->limpar((string) $post->body, $post->cover_path);
            $rel['nao_confirmadas'] += count($r['nao_confirmadas']);
            $rel['diferentes'] += count($r['diferentes']);
            $rel['materias_com_suspeitas'] += $r['suspeitas'] ? 1 : 0;
            if (! $r['removidas']) {
                continue;
            }
            $rel['com_duplicacao']++;
            $rel['fotos_removidas'] += count($r['removidas']);
            if (count($rel['exemplos']) < 15) {
                $rel['exemplos'][] = ['id' => $post->id, 'titulo' => Str::limit((string) $post->title, 90), 'fotos_removidas' => count($r['removidas']), 'arquivos' => array_slice(array_column($r['removidas'], 'arquivo'), 0, 3)];
            }
            if (! $aplicar) {
                continue;
            }
            $antes = (string) $post->body;
            // só grava se o texto continua igual ao que foi lido (uma edição feita agora no painel nunca é sobrescrita)
            $gravou = DB::table('posts')->where('id', $post->id)->where('body', $antes)->update(['body' => $r['html']]);
            if (! $gravou) {
                $rel['conflitos']++;

                continue;
            }
            file_put_contents(self::raiz().'/'.$rodada.'/corpos/'.$post->id.'.html', $antes);
            file_put_contents(self::raiz().'/'.$rodada.'/removidas.jsonl', json_encode([
                'materia' => $post->id, 'titulo' => $post->title, 'fotos' => $r['removidas'],
                'texto_antes_sha1' => sha1($antes), 'texto_depois_sha1' => sha1($r['html']),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n", FILE_APPEND);
        }

        $fim = $posts->count() < max(1, $lote);
        if ($fim) {
            $rel['terminada_em'] = now()->toDateTimeString();
            if ($aplicar && $rel['com_duplicacao'] > 0) {
                RssFeed::bump(); // o feed guardado em cache ainda mostra o texto antigo
            }
        }
        $this->salvar($rodada, $rel);

        return $rel + ['fim' => $fim];
    }

    /**
     * Desfaz uma rodada "aplicar": devolve o texto original, mas só das matérias cujo texto continua exatamente
     * como a limpeza deixou (quem editou depois não perde a edição).
     *
     * @return array{restauradas: int, ignoradas: int}
     */
    public function desfazer(string $rodada): array
    {
        $rel = $this->relatorio($rodada) ?? throw new RuntimeException('Rodada não encontrada.');
        if ($rel['modo'] !== 'aplicar' || ! empty($rel['desfeita_em'])) {
            throw new RuntimeException('Só uma limpeza já aplicada, e ainda não desfeita, pode ser desfeita.');
        }
        $restauradas = $ignoradas = 0;
        $log = self::raiz().'/'.$rodada.'/removidas.jsonl';
        foreach (is_file($log) ? (file($log, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: []) : [] as $linha) {
            $l = json_decode($linha, true);
            $original = self::raiz().'/'.$rodada.'/corpos/'.(int) $l['materia'].'.html';
            $atual = DB::table('posts')->where('id', (int) $l['materia'])->value('body');
            if ($atual === null || sha1((string) $atual) !== $l['texto_depois_sha1'] || ! is_file($original)) {
                $ignoradas++;

                continue;
            }
            DB::table('posts')->where('id', (int) $l['materia'])->update(['body' => (string) file_get_contents($original)]);
            $restauradas++;
        }
        $rel['desfeita_em'] = now()->toDateTimeString();
        $rel['restauradas'] = $restauradas;
        $this->salvar($rodada, $rel);
        RssFeed::bump();

        return compact('restauradas', 'ignoradas');
    }

    /** @param array<string, mixed> $rel */
    private function salvar(string $rodada, array $rel): void
    {
        file_put_contents(self::raiz().'/'.$rodada.'/relatorio.json', json_encode($rel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
    }
}
