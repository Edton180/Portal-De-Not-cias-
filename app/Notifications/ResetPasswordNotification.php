<?php

declare(strict_types=1);

/*
 * Portal de Notícias
 * Propriedade de Edton Kaik Braz Da Conceição - Todos os direitos reservados.
 * Desenvolvido por Edton Braz - https://www.linkedin.com/in/edton-braz-8b61732a0
 * Uso sujeito ao arquivo LICENSE na raiz do projeto.
 */

namespace App\Notifications;

use App\Mail\SimpleMail;
use Illuminate\Auth\Notifications\ResetPassword;

/** Recuperação de senha em português, com o visual do portal. */
class ResetPasswordNotification extends ResetPassword
{
    public function toMail($notifiable): SimpleMail
    {
        $url = route('password.reset', ['token' => $this->token, 'email' => $notifiable->getEmailForPasswordReset()]);

        return (new SimpleMail(
            subjectLine: 'Criar nova senha · '.setting('site.name'),
            heading: 'Criar nova senha',
            lines: ['Recebemos um pedido para criar uma nova senha de acesso ao painel do '.setting('site.name').'.', 'O link vale por 60 minutos.'],
            buttonText: 'Criar nova senha',
            buttonUrl: $url,
            footnote: 'Se você não pediu, ignore este e-mail: sua senha continua a mesma.',
        ))->to($notifiable->email);
    }
}
