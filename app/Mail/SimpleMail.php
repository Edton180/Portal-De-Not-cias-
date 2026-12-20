<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-mail do portal com o visual padrão: título, parágrafos, botão opcional e linhas de detalhes.
 * Usado no alerta de login, na recuperação de senha, nos avisos à redação e no e-mail de teste.
 */
class SimpleMail extends Mailable
{
    use Queueable;

    /**
     * @param  list<string>  $lines
     * @param  array<string, string>  $details
     */
    public function __construct(
        public string $subjectLine,
        public string $heading,
        public array $lines = [],
        public ?string $buttonText = null,
        public ?string $buttonUrl = null,
        public array $details = [],
        public ?string $footnote = null,
        public ?string $replyToAddress = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine, replyTo: $this->replyToAddress ? [$this->replyToAddress] : []);
    }

    public function content(): Content
    {
        return new Content(view: 'emails.simple');
    }
}
