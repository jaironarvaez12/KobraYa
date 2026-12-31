<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmpresaRegistrada extends Notification
{
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $login = rtrim(config('app.url'), '/').route('login', absolute: false);

        return (new MailMessage)
            ->subject('Tu cuenta de Roccocode está lista')
            ->greeting('Bienvenido a Roccocode')
            ->line('Registraste correctamente la cuenta de tu empresa.')
            ->line('Puedes entrar con el correo de acceso y la contraseña que elegiste al registrarte.')
            ->action('Iniciar sesión', $login)
            ->salutation('El equipo de Roccocode');
    }
}
