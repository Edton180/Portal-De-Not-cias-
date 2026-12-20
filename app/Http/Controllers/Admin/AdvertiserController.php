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
use App\Models\Advertiser;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AdvertiserController extends Controller
{
    public function index(): View
    {
        return view('admin.advertisers.index', ['advertisers' => Advertiser::withCount('ads')->withSum('ads', 'impressions')->withSum('ads', 'clicks')->orderBy('name')->get()]);
    }

    public function create(): View
    {
        return view('admin.advertisers.form', ['advertiser' => new Advertiser]);
    }

    public function store(Request $request): RedirectResponse
    {
        Advertiser::create($this->validated($request));

        return redirect()->route('admin.advertisers.index')->with('success', 'Anunciante cadastrado.');
    }

    public function edit(Advertiser $advertiser): View
    {
        return view('admin.advertisers.form', ['advertiser' => $advertiser]);
    }

    public function update(Request $request, Advertiser $advertiser): RedirectResponse
    {
        $advertiser->update($this->validated($request));

        return redirect()->route('admin.advertisers.index')->with('success', 'Anunciante atualizado.');
    }

    public function destroy(Advertiser $advertiser): RedirectResponse
    {
        $advertiser->delete();

        return redirect()->route('admin.advertisers.index')->with('success', 'Anunciante excluído (os anúncios continuam, sem anunciante).');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'contact_name' => ['nullable', 'string', 'max:150'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'document' => ['nullable', 'string', 'max:20'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }
}
