<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Versão em português do e-mail de redefinição de senha (o padrão do
 * Laravel vem em inglês). Usada tanto para "esqueci minha senha" quanto
 * para o responsável definir a senha pela primeira vez.
 */
class RedefinirSenhaNotification extends Notification
{
    use Queueable;

    public function __construct(public string $token) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject('Redefinição de senha — Achados e Perdidos IFSC Tubarão')
            ->greeting('Olá, '.$notifiable->nome.'!')
            ->line('Recebemos um pedido para definir/redefinir a senha da sua conta no Sistema de Achados e Perdidos.')
            ->action('Definir nova senha', $url)
            ->line('Este link expira em 60 minutos.')
            ->line('Se você não pediu isso, pode ignorar este e-mail com segurança.');
    }
}
