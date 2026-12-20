<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Support;

use App\Mail\SimpleMail;
use Illuminate\Support\Facades\Mail;
use Throwable;

/** Avisos por e-mail para a redação, enviados depois que a página já respondeu ao leitor. */
final class Notifier
{
    /** @param array<string, string> $details */
    public static function newsroom(string $subject, string $heading, array $details, string $link, ?string $replyTo = null, ?array $to = null): void
    {
        $to ??= MailConfig::notifyList();
        if ($to === []) {
            return;
        }
        dispatch(function () use ($to, $subject, $heading, $details, $link, $replyTo) {
            try {
                Mail::to($to)->send(new SimpleMail(
                    subjectLine: $subject.' · '.setting('site.name'),
                    heading: $heading,
                    details: $details,
                    buttonText: 'Abrir no painel',
                    buttonUrl: $link,
                    replyToAddress: $replyTo,
                ));
            } catch (Throwable $e) {
                report($e);
            }
        })->afterResponse();
    }
}
