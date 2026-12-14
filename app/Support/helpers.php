<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

use App\Support\Settings;
use App\Support\Theme;
use Illuminate\Support\Carbon;

if (! function_exists('setting')) {
    /** Lê uma configuração do portal (tela Configurações), com o valor padrão quando não existe. */
    function setting(string $key, mixed $default = null): mixed
    {
        return Settings::get($key, $default);
    }
}

if (! function_exists('media_url')) {
    /**
     * Endereço público de uma imagem enviada. Para "thumb", "medium" e "large" usa a versão reduzida
     * gerada no envio (arquivo-<tamanho>.webp), quando existe.
     */
    function media_url(?string $path, string $size = 'large'): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }
        $path = ltrim($path, '/');
        if ($size !== 'original') {
            $variant = preg_replace('/\.[a-z0-9]+$/i', '', $path).'-'.$size.'.webp';
            if (is_file(public_path('uploads/'.$variant))) {
                return asset('uploads/'.$variant);
            }
        }

        return asset('uploads/'.$path);
    }
}

if (! function_exists('favicon_version')) {
    /** Código que muda quando o ícone muda OU quando o sistema é atualizado: obriga o navegador a buscar o ícone de novo (ele guarda ícones por muito tempo). */
    function favicon_version(): string
    {
        return substr(md5((string) setting('site.favicon').'|'.config('portal.version')), 0, 8);
    }
}

if (! function_exists('theme')) {
    /** Valor do tema ativo (cores, fontes, formato da página inicial...). */
    function theme(?string $key = null, mixed $default = null): mixed
    {
        $theme = Theme::current();

        return $key === null ? $theme : data_get($theme, $key, $default);
    }
}

if (! function_exists('date_br')) {
    /** "29/11/2026 10h44" ou "há 5 minutos" para as últimas horas, como nos grandes portais. */
    function date_br(?DateTimeInterface $date, bool $relative = true): string
    {
        if ($date === null) {
            return '';
        }
        $c = Carbon::instance($date)->timezone(config('app.timezone'));
        if ($relative && $c->diffInMinutes(now(), true) < 60 * 12 && ! $c->isFuture()) {
            $min = (int) $c->diffInMinutes(now(), true);
            if ($min < 1) {
                return 'agora';
            }
            if ($min < 60) {
                return 'há '.$min.' '.($min === 1 ? 'minuto' : 'minutos');
            }
            $h = intdiv($min, 60);

            return 'há '.$h.' '.($h === 1 ? 'hora' : 'horas');
        }

        return $c->format('d/m/Y').' '.$c->format('H\hi');
    }
}

if (! function_exists('date_long_br')) {
    /** "domingo, 29 de novembro de 2026". */
    function date_long_br(?DateTimeInterface $date = null): string
    {
        $c = Carbon::instance($date ?? now())->timezone(config('app.timezone'));
        $days = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
        $months = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];

        return $days[$c->dayOfWeek].', '.$c->day.' de '.$months[$c->month - 1].' de '.$c->year;
    }
}

if (! function_exists('number_br')) {
    function number_br(int|float $n, int $decimals = 0): string
    {
        return number_format($n, $decimals, ',', '.');
    }
}

if (! function_exists('is_bot_request')) {
    function is_bot_request(): bool
    {
        $ua = (string) request()->userAgent();

        return $ua === '' || (bool) preg_match(config('portal.bot_pattern'), $ua);
    }
}

if (! function_exists('is_mobile_request')) {
    function is_mobile_request(): bool
    {
        return (bool) preg_match('/Mobile|Android.+Mobile|iPhone|iPod|Opera Mini|IEMobile|webOS|BlackBerry/i', (string) request()->userAgent());
    }
}

if (! function_exists('whatsapp_url')) {
    /** Link do WhatsApp; números brasileiros sem o 55 ganham o código do país. */
    function whatsapp_url(?string $number, ?string $text = null): string
    {
        $digits = preg_replace('/\D/', '', (string) $number);
        if (strlen($digits) <= 11) {
            $digits = '55'.$digits;
        }

        return 'https://wa.me/'.$digits.($text ? '?text='.rawurlencode($text) : '');
    }
}

if (! function_exists('sem_limite_de_tempo')) {
    /**
     * Aumenta o tempo máximo da requisição, quando a hospedagem deixa.
     * Em hospedagem compartilhada (HostGator, Hostinger...) set_time_limit pode estar desativada:
     * no PHP 8, chamar uma função desativada é erro fatal, mesmo com @.
     */
    function sem_limite_de_tempo(int $segundos = 0): void
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit($segundos);
        }
    }
}

if (! function_exists('aumentar_memoria')) {
    /** Aumenta o limite de memória, quando a hospedagem deixa (ini_set pode estar desativada). */
    function aumentar_memoria(string $limite = '1024M'): void
    {
        if (function_exists('ini_set')) {
            @ini_set('memory_limit', $limite);
        }
    }
}

if (! function_exists('tempo_atras')) {
    /** "há 12 minutos", "há 3 horas", "há 5 dias", "há 2 meses": tempo exato desde a data. */
    function tempo_atras(?DateTimeInterface $date): string
    {
        if ($date === null) {
            return 'nunca';
        }
        $s = max(0, (int) Carbon::instance($date)->diffInSeconds(now(), true));
        $plural = static fn (int $n, string $um, string $mais): string => 'há '.$n.' '.($n === 1 ? $um : $mais);
        if ($s < 60) {
            return 'agora mesmo';
        }
        if ($s < 3600) {
            return $plural(intdiv($s, 60), 'minuto', 'minutos');
        }
        if ($s < 86400) {
            return $plural(intdiv($s, 3600), 'hora', 'horas');
        }
        if ($s < 86400 * 60) {
            return $plural(intdiv($s, 86400), 'dia', 'dias');
        }
        if ($s < 86400 * 365) {
            return $plural(intdiv($s, 86400 * 30), 'mês', 'meses');
        }

        return $plural(intdiv($s, 86400 * 365), 'ano', 'anos');
    }
}
