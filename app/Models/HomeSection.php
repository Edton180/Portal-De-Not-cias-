<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Seção da página inicial. A página inicial é montada em Painel › Página inicial: cada seção pode
 * ser criada, editada, ligada/desligada e arrastada para outra posição.
 */
class HomeSection extends Model
{
    public const TYPES = [
        'headlines' => ['label' => 'Manchetes', 'hint' => 'A notícia principal e as chamadas ao lado. O formato segue o tema ou o escolhido aqui.'],
        'featured' => ['label' => 'Destaques em grade', 'hint' => 'Notícias marcadas como destaque (ou as mais recentes).'],
        'latest' => ['label' => 'Últimas notícias', 'hint' => 'Lista das mais recentes com horário, como "Agora" e "Últimas".'],
        'most_read' => ['label' => 'Mais lidas', 'hint' => 'Ranking numerado das mais lidas dos últimos dias.'],
        'category' => ['label' => 'Bloco de editoria', 'hint' => 'Notícias de uma editoria (e das subeditorias), em vários formatos.'],
        'tag' => ['label' => 'Bloco de assunto (tag)', 'hint' => 'Cobertura especial de um assunto, como "Eleições" ou "COP30".'],
        'videos' => ['label' => 'Vídeos (carrossel)', 'hint' => 'Notícias do tipo vídeo, num carrossel com setas.'],
        'opinion' => ['label' => 'Colunistas / opinião', 'hint' => 'Artigos de opinião com a foto do colunista.'],
        'live' => ['label' => 'Ao vivo agora', 'hint' => 'Coberturas em tempo real em andamento.'],
        'ad' => ['label' => 'Anúncio', 'hint' => 'Mostra uma posição de anúncio (banner, carrossel, AdSense...).'],
        'newsletter' => ['label' => 'Newsletter', 'hint' => 'Caixa para o leitor assinar a newsletter.'],
        'tips' => ['label' => 'Envie sua notícia', 'hint' => 'Chamada para o leitor mandar sugestão de pauta, foto ou vídeo.'],
        'radio' => ['label' => 'Rádio online', 'hint' => 'Player da rádio ao vivo (só aparece se a rádio estiver ativa em Configurações › Rádio, TV e extras).'],
        'tv' => ['label' => 'TV ao vivo', 'hint' => 'A transmissão de TV ao vivo (só aparece se a TV estiver ativa).'],
        'weather' => ['label' => 'Clima', 'hint' => 'Cartão com o link da previsão do tempo da sua cidade (só aparece se o link foi digitado).'],
        'social' => ['label' => 'Redes sociais (Fique por dentro)', 'hint' => 'Números de seguidores das suas redes. Só aparecem as redes com link e número preenchidos.'],
        'whatsapp' => ['label' => 'Você que manda (WhatsApp)', 'hint' => 'Chamada para o leitor enviar fotos e relatos pelo WhatsApp da redação.'],
        'podcast' => ['label' => 'Podcast', 'hint' => 'Links para ouvir o podcast no Spotify, Apple Podcasts, YouTube...'],
        'notifications' => ['label' => 'Ative as notificações', 'hint' => 'Chamada para o canal de notificações (link em Configurações › Rádio, TV e extras).'],
        'html' => ['label' => 'Texto livre', 'hint' => 'Um aviso ou texto com links, imagens e vídeos.'],
    ];

    public const STYLES = [
        'grade' => 'Grade com imagens',
        'destaque' => 'Uma grande + lista',
        'lista' => 'Lista com miniaturas',
        'faixa' => 'Faixa colorida',
        'carrossel' => 'Carrossel',
    ];

    protected $fillable = ['type', 'title', 'category_id', 'options', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['options' => 'array', 'is_active' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function option(string $key, mixed $default = null): mixed
    {
        return data_get($this->options ?? [], $key, $default);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type]['label'] ?? $this->type;
    }

    public function displayTitle(): string
    {
        return (string) ($this->title ?: ($this->type === 'category' ? $this->category?->name : $this->typeLabel()));
    }
}
