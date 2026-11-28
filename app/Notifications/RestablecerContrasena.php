<?php

namespace App\Notifications;

use App\Services\Ajustes\AjustesDelSistema;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * «Olvidé mi contraseña», en español y con el nombre de la empresa.
 *
 * Laravel trae una igual, pero en inglés y firmada con APP_NAME. Esto no
 * cambia el mecanismo —el token y su validación siguen siendo los de
 * Fortify—, solo lo que lee la persona.
 */
class RestablecerContrasena extends Notification
{
    /**
     * Público, como el de la notificación que trae Laravel: quien recibe la
     * notificación —Fortify, una prueba— necesita poder leer el token.
     */
    public function __construct(public readonly string $token) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $empresa = app(AjustesDelSistema::class)->obtener('empresa_nombre', config('app.name'));
        $horas = max(1, (int) round(((int) config('auth.passwords.users.expire')) / 60));

        return (new MailMessage)
            ->subject("Restablecer tu contraseña de {$empresa}")
            ->greeting("Hola, {$notifiable->name}.")
            ->line('Alguien pidió restablecer la contraseña de esta cuenta.')
            ->action('Elegir una contraseña nueva', $this->enlace($notifiable))
            ->line("El enlace sirve durante {$horas} ".($horas === 1 ? 'hora' : 'horas').'.')
            ->line('Si no fuiste tú, puedes ignorar este correo: tu contraseña no cambia '
                .'mientras nadie abra ese enlace.')
            ->salutation("— {$empresa}");
    }

    private function enlace(object $notifiable): string
    {
        return url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], absolute: false));
    }
}
