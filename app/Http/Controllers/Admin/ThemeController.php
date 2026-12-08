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
use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Temas prontos e personalização: cores, fontes, cabeçalho, formato da página inicial e CSS próprio. */
class ThemeController extends Controller
{
    public function index(): View
    {
        $custom = (array) setting('theme.custom', []);
        $themes = collect(config('themes.themes'))->map(fn ($t, $key) => Theme::build($key, $custom) + ['customized' => ! empty($custom[$key])]);

        return view('admin.themes.index', ['themes' => $themes, 'active' => setting('theme.active', 'aurora')]);
    }

    public function activate(string $theme): RedirectResponse
    {
        abort_unless(array_key_exists($theme, config('themes.themes')), 404);
        Settings::set(['theme.active' => $theme]);
        Theme::reset();
        ActivityLog::record('update', 'Ativou o tema '.config("themes.themes.$theme.name"));

        return back()->with('success', 'Tema "'.config("themes.themes.$theme.name").'" ativado. Veja como ficou no site.');
    }

    public function edit(string $theme): View
    {
        abort_unless(array_key_exists($theme, config('themes.themes')), 404);

        return view('admin.themes.edit', [
            'key' => $theme,
            'theme' => Theme::build($theme, (array) setting('theme.custom', [])),
            'original' => config("themes.themes.$theme"),
            'customCss' => setting('theme.custom_css'),
        ]);
    }

    public function update(Request $request, string $theme): RedirectResponse
    {
        abort_unless(array_key_exists($theme, config('themes.themes')), 404);
        $rules = [
            'layout' => ['required', Rule::in(array_keys(config('themes.layouts')))],
            'header' => ['required', Rule::in(array_keys(config('themes.headers')))],
            'font_heading' => ['required', Rule::in(array_keys(config('themes.fonts')))],
            'font_body' => ['required', Rule::in(array_keys(config('themes.fonts')))],
            'radius' => ['required', 'integer', 'min:0', 'max:24'],
            'custom_css' => ['nullable', 'string', 'max:50000', 'not_regex:/<\/?\s*(style|script)/i'],
        ];
        foreach (array_keys(config('themes.color_labels')) as $c) {
            $rules["colors.$c"] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
        }
        $data = $request->validate($rules);

        $custom = (array) setting('theme.custom', []);
        $custom[$theme] = [
            'layout' => $data['layout'],
            'header' => $data['header'],
            'font_heading' => $data['font_heading'],
            'font_body' => $data['font_body'],
            'radius' => $data['radius'].'px',
            'colors' => $data['colors'],
        ];
        Settings::set(['theme.custom' => $custom, 'theme.custom_css' => $data['custom_css'] ?? null]);
        Theme::reset();

        return back()->with('success', 'Personalização salva.');
    }

    public function reset(string $theme): RedirectResponse
    {
        $custom = (array) setting('theme.custom', []);
        unset($custom[$theme]);
        Settings::set(['theme.custom' => $custom]);
        Theme::reset();

        return back()->with('success', 'O tema voltou ao original.');
    }
}
