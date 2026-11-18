<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Aviso exibido no sistema (sino do cabeçalho) e enviado por e-mail. */
class AvisoNotification extends Notification
{
    public function __construct(
        private string $titulo,
        private string $mensagem,
        private string $url,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toArray(object $notifiable): array
    {
        return ['titulo' => $this->titulo, 'mensagem' => $this->mensagem, 'url' => $this->url];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->titulo)
            ->greeting("Olá, {$notifiable->nome}!")
            ->line($this->mensagem)
            ->action('Abrir no sistema', $this->url)
            ->salutation('Sistema de Achados e Perdidos - IFSC Câmpus Tubarão');
    }
}
