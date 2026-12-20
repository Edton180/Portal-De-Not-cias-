<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Mail;

use App\Models\NewsletterSubscriber;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class NewsletterConfirmation extends Mailable implements ShouldQueue
{
    use Queueable;

    public function __construct(public NewsletterSubscriber $subscriber) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Confirme sua inscrição na newsletter do '.setting('site.name'));
    }

    public function content(): Content
    {
        return new Content(view: 'emails.newsletter-confirm');
    }
}
