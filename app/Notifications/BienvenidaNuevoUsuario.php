<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;

class BienvenidaNuevoUsuario extends Notification
{
    use Queueable;

    public function __construct(private readonly string $contrasenaInicial)
    {
    }

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $nombre = trim(($notifiable->nombre ?? '').' '.($notifiable->apellido ?? ''));
        $data = [
            'name' => $nombre !== '' ? $nombre : 'usuario',
            'role' => $notifiable->rol,
            'username' => $notifiable->usuario,
            'password' => $this->contrasenaInicial,
            'loginUrl' => rtrim(config('app.url'), '/').route('login', absolute: false),
            'logoCid' => 'asagua-logo@asagua',
        ];

        return (new MailMessage)
            ->subject('Te damos la bienvenida a ASAGUA')
            ->view(['html' => 'emails.bienvenida', 'text' => 'emails.bienvenida-text'], $data)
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
