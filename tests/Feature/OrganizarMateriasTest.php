<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */
namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Category;
use App\Models\Tag;
use Tests\TestCase;

class OrganizarMateriasTest extends TestCase
{
    public function test_materia_antiga_sem_editoria_vai_para_a_editoria_e_ganha_tags(): void
    {
        $pol = Category::firstOrCreate(['slug' => 'politica'], ['name' => 'Política']);
        $pm = Category::firstOrCreate(['slug' => 'policia'], ['name' => 'Polícia']);
        Tag::create(['name' => 'Tucuruí', 'slug' => 'tucurui']);
        $a = $this->makePost(['title' => 'Vereador de Tucuruí propõe projeto na Câmara', 'category_id' => null]);
        $b = $this->makePost(['title' => 'Homem é preso após assalto em Marabá', 'category_id' => null]);
        $this->actingAs($this->user(Role::SuperAdmin));

        $this->post(route('admin.organizar.auto'), ['escopo' => 'sem_editoria', 'regioes' => 'Marabá'])->assertRedirect();

        $this->assertSame($pol->id, $a->fresh()->category_id);
        $this->assertSame($pm->id, $b->fresh()->category_id);
        $this->assertTrue($a->fresh()->tags->pluck('slug')->contains('tucurui'));
        $this->assertTrue($b->fresh()->tags->pluck('slug')->contains('maraba'));
    }

    public function test_nao_troca_editoria_existente_sem_pedir_e_nao_apaga_tags(): void
    {
        $pol = Category::firstOrCreate(['slug' => 'politica'], ['name' => 'Política']);
        $esp = Category::firstOrCreate(['slug' => 'esportes'], ['name' => 'Esportes']);
        $tag = Tag::create(['name' => 'Antiga', 'slug' => 'antiga']);
        $p = $this->makePost(['title' => 'Prefeito e vereador na Câmara discutem política', 'category_id' => $esp->id]);
        $p->tags()->attach($tag->id);
        $this->actingAs($this->user(Role::SuperAdmin));

        $this->post(route('admin.organizar.auto'), ['escopo' => 'todas'])->assertRedirect();
        $this->assertSame($esp->id, $p->fresh()->category_id);
        $this->assertTrue($p->fresh()->tags->pluck('slug')->contains('antiga'));

        $this->post(route('admin.organizar.auto'), ['escopo' => 'todas', 'trocar' => 1])->assertRedirect();
        $this->assertSame($pol->id, $p->fresh()->category_id);
    }

    public function test_tela_abre_e_mostra_previa(): void
    {
        Category::firstOrCreate(['slug' => 'saude'], ['name' => 'Saúde']);
        $this->makePost(['title' => 'Hospital começa vacinação contra dengue', 'category_id' => null]);
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->get(route('admin.organizar.index'))->assertOk()->assertSee('Organizar matérias');
        $this->get(route('admin.organizar.index', ['ver' => 1, 'escopo' => 'sem_editoria']))->assertOk()->assertSee('Hospital começa')->assertSee('Saúde');
    }

    public function test_home_nao_repete_mais_lidas_na_lateral_quando_ha_bloco_de_mais_lidas(): void
    {
        \App\Models\HomeSection::query()->delete();
        \App\Models\HomeSection::create(['type' => 'latest', 'title' => 'Últimas', 'position' => 1, 'is_active' => true, 'options' => ['count' => 3]]);
        $this->makePost(['title' => 'Matéria um para a home']);
        $sem = $this->get('/')->assertOk()->getContent();
        $this->assertSame(1, substr_count($sem, 'class="box most-read"'));

        \App\Models\HomeSection::create(['type' => 'most_read', 'title' => 'Mais lidas', 'position' => 2, 'is_active' => true, 'options' => ['count' => 3]]);
        $com = $this->get('/')->assertOk()->getContent();
        $this->assertSame(0, substr_count($com, 'class="box most-read"'));
    }

    public function test_formulario_de_anuncio_tem_previa_do_banner(): void
    {
        $this->actingAs($this->user(Role::SuperAdmin));
        $this->get(route('admin.ads.create'))->assertOk()->assertSee('data-ad-prev', false)->assertSee('Leaderboard (728x90)');
    }
}
