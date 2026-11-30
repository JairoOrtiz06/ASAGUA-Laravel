<?php

namespace App\Notifications;

use App\Models\EventoBitacora;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Part\DataPart;
use Symfony\Component\Mime\Part\File;

class EventoImportanteSistema extends Notification
{
    public function __construct(private readonly EventoBitacora $evento) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $data = [
            'name' => $notifiable->nombre ?: 'Administrador',
            'title' => $this->evento->titulo,
            'description' => $this->evento->descripcion,
            'actorName' => $this->evento->actor_nombre,
            'actorUsername' => $this->evento->actor_usuario,
            'eventDate' => $this->evento->created_at->format('d/m/Y H:i:s'),
            'bitacoraUrl' => route('admin.bitacora.index'),
            'logoCid' => 'asagua-logo@asagua',
        ];

        return (new MailMessage)
            ->subject('Actividad importante en ASAGUA: '.$this->evento->titulo)
            ->view(['html' => 'emails.evento-importante', 'text' => 'emails.evento-importante-text'], $data)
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
