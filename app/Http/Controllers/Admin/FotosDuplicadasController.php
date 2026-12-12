<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\LimpezaFotos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Contracts\View\View;

class FotosDuplicadasController extends Controller
{
    public function index(LimpezaFotos $limpeza): View
    {
        return view('admin.fotos.index', ['rodadas' => $limpeza->rodadas(8), 'simulou' => $limpeza->simulacaoRecente()]);
    }

    public function iniciar(Request $request, LimpezaFotos $limpeza): JsonResponse
    {
        $modo = $request->input('modo') === 'aplicar' ? 'aplicar' : 'simulacao';
        if ($modo === 'aplicar' && ! $request->boolean('confirmo_backup')) {
            return response()->json(['erro' => 'Marque a caixa confirmando que o backup do banco e dos arquivos já foi baixado.'], 422);
        }
        try {
            $rodada = $limpeza->nova($modo);
        } catch (\Throwable $e) {
            return response()->json(['erro' => $e->getMessage()], 422);
        }
        ActivityLog::record('import', 'Iniciou a '.($modo === 'aplicar' ? 'limpeza' : 'simulação da limpeza').' de fotos repetidas ('.$rodada.')');

        return response()->json(['rodada' => $rodada]);
    }

    public function passo(string $rodada, LimpezaFotos $limpeza): JsonResponse
    {
        abort_unless(LimpezaFotos::valida($rodada) && $limpeza->relatorio($rodada), 404);
        sem_limite_de_tempo(120);
        aumentar_memoria('512M');
        $rel = $limpeza->passo($rodada, 25);
        if ($rel['fim'] && $rel['modo'] === 'aplicar') {
            ActivityLog::record('import', "Limpou fotos repetidas ({$rodada}): {$rel['fotos_removidas']} foto(s) em {$rel['com_duplicacao']} matéria(s)");
        }

        return response()->json($rel);
    }

    public function desfazer(string $rodada, LimpezaFotos $limpeza): JsonResponse
    {
        abort_unless(LimpezaFotos::valida($rodada) && $limpeza->relatorio($rodada), 404);
        try {
            $r = $limpeza->desfazer($rodada);
        } catch (\Throwable $e) {
            return response()->json(['erro' => $e->getMessage()], 422);
        }
        ActivityLog::record('import', "Desfez a limpeza de fotos repetidas ({$rodada}): {$r['restauradas']} matéria(s)");

        return response()->json($r);
    }
}
