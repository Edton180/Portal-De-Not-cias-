<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\URL;
use Throwable;

/**
 * Aplica as configurações feitas no painel (Configurações › Domínio e e-mail) sobre a configuração
 * do Laravel: endereço do site, https e servidor de e-mail (Gmail, Google Workspace, Outlook, SMTP da
 * hospedagem...). Assim o super admin muda tudo pela tela, sem editar o .env.
 */
final class MailConfig
{
    public const PRESETS = [
        'gmail' => ['label' => 'Gmail / Google Workspace', 'host' => 'smtp.gmail.com', 'port' => 587, 'encryption' => 'tls'],
        'outlook' => ['label' => 'Outlook / Microsoft 365', 'host' => 'smtp.office365.com', 'port' => 587, 'encryption' => 'tls'],
        'hostinger' => ['label' => 'Hostinger', 'host' => 'smtp.hostinger.com', 'port' => 465, 'encryption' => 'ssl'],
        'zoho' => ['label' => 'Zoho Mail', 'host' => 'smtp.zoho.com', 'port' => 587, 'encryption' => 'tls'],
        'sendgrid' => ['label' => 'SendGrid', 'host' => 'smtp.sendgrid.net', 'port' => 587, 'encryption' => 'tls'],
        'brevo' => ['label' => 'Brevo (Sendinblue)', 'host' => 'smtp-relay.brevo.com', 'port' => 587, 'encryption' => 'tls'],
        'cpanel' => ['label' => 'E-mail da hospedagem (cPanel)', 'host' => 'mail.seudominio.com.br', 'port' => 465, 'encryption' => 'ssl'],
    ];

    public static function apply(): void
    {
        try {
            // antes da instalação o APP_URL ainda é o de exemplo (http://localhost): nada é forçado, vale o endereço aberto pelo visitante
            $instalado = Installation::isComplete();
            $url = trim((string) setting('site.url'));
            if (! $instalado) {
                // nada a forçar
            } elseif ($url !== '' && preg_match('#^https?://#', $url) && ! app()->runningUnitTests()) {
                Config::set('app.url', rtrim($url, '/'));
                URL::forceRootUrl(rtrim($url, '/'));
            } elseif (! app()->runningUnitTests() && preg_match('#^https?://#', (string) config('app.url'))) {
                // Sem endereço no painel, usa o APP_URL do .env, e nunca o Host enviado pelo visitante.
                URL::forceRootUrl(rtrim((string) config('app.url'), '/'));
            }
            if ((bool) setting('site.force_https') && ! app()->runningUnitTests()) {
                URL::forceScheme('https');
            }
            // CSS, JS, imagens e ícones sempre do MESMO endereço em que a página foi aberta. Sem isso, com o "Endereço do site" (ou
            // APP_URL) apontando para outro domínio (teste no computador, www, domínio temporário), o navegador carregava
            // o visual e o favicon do outro site, que pode estar numa versão antiga.
            if (! app()->runningInConsole() || app()->runningUnitTests()) {
                $origin = request()->getSchemeAndHttpHost();
                if ((bool) setting('site.force_https')) {
                    $origin = preg_replace('#^http://#', 'https://', $origin);
                }
                URL::useAssetOrigin($origin);
            }

            $mailer = (string) setting('mail.mailer');
            if ($mailer === 'smtp' && setting('mail.host')) {
                $enc = (string) setting('mail.encryption', 'tls');
                Config::set('mail.default', 'smtp');
                Config::set('mail.mailers.smtp', array_merge((array) config('mail.mailers.smtp'), [
                    'transport' => 'smtp',
                    'scheme' => $enc === 'ssl' ? 'smtps' : 'smtp',
                    'host' => (string) setting('mail.host'),
                    'port' => (int) setting('mail.port', 587),
                    'username' => (string) setting('mail.username'),
                    'password' => self::password(),
                    'timeout' => 20,
                ]));
            } elseif (in_array($mailer, ['log', 'sendmail'], true)) {
                Config::set('mail.default', $mailer);
            }
            if (setting('mail.from_address')) {
                Config::set('mail.from.address', (string) setting('mail.from_address'));
            }
            Config::set('mail.from.name', (string) (setting('mail.from_name') ?: setting('site.name')));
        } catch (Throwable) {
            // portal ainda não instalado
        }
    }

    public static function password(): string
    {
        $stored = (string) setting('mail.password');
        if ($stored === '') {
            return '';
        }
        try {
            return Crypt::decryptString($stored);
        } catch (Throwable) {
            return '';
        }
    }

    /** E-mails que recebem os avisos da redação (sugestões de pauta e contato). */
    public static function notifyList(): array
    {
        $list = (string) (setting('mail.notify_to') ?: setting('site.email'));

        return array_values(array_filter(array_map('trim', preg_split('/[,;\s]+/', $list) ?: []), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL)));
    }
}
