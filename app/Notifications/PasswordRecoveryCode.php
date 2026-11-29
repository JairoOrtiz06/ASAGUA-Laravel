<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;

class PasswordRecoveryCode extends Notification
{
    use Queueable;

    public function __construct(private readonly string $code)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Código de seguridad para cambiar tu contraseña | ASAGUA')
            ->view('emails.password-recovery-code', [
                'name' => $notifiable->nombre ?? 'usuario',
                'code' => $this->code,
                'logoCid' => 'asagua-logo@asagua',
            ])
            ->text('emails.password-recovery-code-text', [
                'name' => $notifiable->nombre ?? 'usuario',
                'code' => $this->code,
                'logoCid' => 'asagua-logo@asagua',
            ])
            ->withSymfonyMessage(function (Email $email): void {
                $logo = (new DataPart(
                    new File(public_path('images/asagua-gota-email.png')),
                    'asagua-gota-email.png',
                    'image/png',
                ))->asInline()->setContentId('asagua-logo@asagua');

                $email->addPart($logo);
            });
    }
}
