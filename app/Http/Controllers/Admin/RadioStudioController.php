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
use App\Models\RadioPlaylist;
use App\Models\RadioTrack;
use App\Support\AudioDuration;
use App\Support\AutoDj;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Estúdio da rádio própria: biblioteca de músicas, listas de reprodução e o que está no ar. */
class RadioStudioController extends Controller
{
    /** Formatos que todo navegador toca. */
    private const TYPES = ['mp3' => ['audio/mpeg', 'audio/mp3'], 'm4a' => ['audio/mp4', 'audio/x-m4a', 'video/mp4'], 'aac' => ['audio/aac', 'audio/x-aac', 'audio/mp4'], 'ogg' => ['audio/ogg', 'application/ogg'], 'wav' => ['audio/wav', 'audio/x-wav', 'audio/wave', 'audio/vnd.wave']];

    public function index(): View
    {
        $tracks = RadioTrack::orderByDesc('id')->get();
        $playlists = RadioPlaylist::with('tracks')->orderBy('name')->get();
        $now = AutoDj::isOn() ? AutoDj::now() : null;

        return view('admin.radio.index', [
            'tracks' => $tracks,
            'playlists' => $playlists,
            'now' => $now,
            'totalSeconds' => (int) $tracks->where('active', true)->sum('duration'),
            'maxUpload' => min(self::bytes(ini_get('upload_max_filesize')), self::bytes(ini_get('post_max_size'))),
        ]);
    }

    /** Botão "No ar / Sair do ar": liga ou desliga o programa ao vivo sem abrir as configurações. */
    public function toggleLive(Request $request): RedirectResponse
    {
        $on = ! (bool) setting('radio.live_on');
        if ($on && \App\Support\LiveMedia::radioStream() === null && ! setting('radio.live_url') && (string) setting('radio.live_kind') !== 'gravacao') {
            return back()->with('error', 'Antes de entrar no ar, preencha o programa ao vivo em Configurações › Rádio, TV e extras.');
        }
        \App\Support\Settings::set(['radio.live_on' => $on, 'radio.enabled' => $on ? true : (bool) setting('radio.enabled')]);
        if ($on && \App\Support\LiveMedia::radioLive() === null) {
            \App\Support\Settings::set(['radio.live_on' => false]);

            return back()->with('error', 'O programa ao vivo está incompleto (link do YouTube/áudio inválido ou lista sem músicas). Confira em Configurações › Rádio, TV e extras.');
        }

        return back()->with('success', $on ? 'Você está no ar ao vivo.' : 'Programa ao vivo encerrado. A rádio voltou à programação normal.');
    }

    /** Recebe uma música por vez (o painel envia uma a uma, com barra de progresso). */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'max:61440'],
            'duration' => ['nullable', 'numeric', 'min:1', 'max:14400'],
            'title' => ['nullable', 'string', 'max:120'],
            'artist' => ['nullable', 'string', 'max:120'],
        ], ['file.max' => 'Cada música pode ter até 60 MB.', 'file.uploaded' => 'O servidor recusou o arquivo (grande demais para o limite do PHP). Veja o limite na tela.', 'duration.max' => 'A música passa de 4 horas.']);
        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        if (! isset(self::TYPES[$ext]) || ! in_array($mime, self::TYPES[$ext], true)) {
            return response()->json(['message' => 'Formato não aceito. Envie MP3, M4A, AAC, OGG ou WAV.'], 422);
        }

        // o navegador manda a duração; se não conseguiu ler, o servidor calcula
        $duration = (float) $request->input('duration');
        if ($duration < 1) {
            $duration = (float) AudioDuration::seconds($file->getRealPath(), $ext);
        }
        if ($duration < 1) {
            return response()->json(['message' => 'Não consegui descobrir a duração desta música. Tente converter para MP3 e enviar de novo.'], 422);
        }

        $dir = public_path(RadioTrack::DIR);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $name = Str::lower(Str::random(26)).'.'.$ext;
        $file->move($dir, $name);

        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $track = RadioTrack::create([
            'title' => Str::limit(trim((string) $request->input('title')) ?: str_replace(['_', '-'], ' ', $original), 120, ''),
            'artist' => trim((string) $request->input('artist')) ?: null,
            'file' => $name,
            'original_name' => Str::limit($file->getClientOriginalName(), 200, ''),
            'duration' => (int) round($duration),
            'size' => (int) @filesize($dir.'/'.$name),
            'active' => true,
        ]);

        return response()->json(['id' => $track->id, 'title' => $track->title]);
    }

    public function updateTrack(Request $request, RadioTrack $track): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:120'], 'artist' => ['nullable', 'string', 'max:120']]);
        $track->update($data + ['active' => $request->boolean('active')]);

        return back()->with('success', 'Música atualizada.');
    }

    public function destroyTrack(RadioTrack $track): RedirectResponse
    {
        @unlink($track->path());
        $track->delete();

        return back()->with('success', 'Música excluída.');
    }

    public function storePlaylist(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:80']]);
        RadioPlaylist::create($data);

        return back()->with('success', 'Lista criada. Marque as músicas dela e salve.');
    }

    public function updatePlaylist(Request $request, RadioPlaylist $playlist): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'tracks' => ['nullable', 'array'],
            'tracks.*' => ['integer', 'exists:radio_tracks,id'],
            'order' => ['nullable', 'array'],
            'order.*' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);
        $playlist->update(['name' => $data['name'], 'shuffle' => $request->boolean('shuffle')]);
        $sync = [];
        foreach (array_unique(array_map('intval', (array) ($data['tracks'] ?? []))) as $i => $id) {
            $sync[$id] = ['position' => (int) ($data['order'][$id] ?? ($i + 1))];
        }
        $playlist->tracks()->sync($sync);

        return back()->with('success', 'Lista "'.$playlist->name.'" salva.');
    }

    public function destroyPlaylist(RadioPlaylist $playlist): RedirectResponse
    {
        if ((int) setting('radio.playlist') === $playlist->id) {
            Settings::set(['radio.playlist' => null]);
        }
        $playlist->delete();

        return back()->with('success', 'Lista excluída. As músicas continuam na biblioteca.');
    }

    private static function bytes(string $v): int
    {
        $n = (int) $v;
        $u = strtolower(substr(trim($v), -1));

        return match ($u) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }
}
