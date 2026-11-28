<?php

namespace App\Notifications;

use App\Services\Ajustes\AjustesDelSistema;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * El correo que recibe alguien a quien se le acaba de dar de alta.
 *
 * No lleva contraseña: lleva un enlace para que la persona ponga la suya.
 * Mandar una contraseña por correo es mandarla en claro a un buzón que no
 * controlamos, y además obliga a cambiarla después.
 *
 * El enlace es el mismo mecanismo que «olvidé mi contraseña» —un token en
 * `password_reset_tokens`, validado por Fortify—, así que no hay una
 * segunda puerta de entrada que mantener ni que auditar. Lo único que
 * cambia es el texto: a quien entra por primera vez no se le habla de
 * «restablecer».
 *
 * Si el enlace caduca, la persona usa «olvidé mi contraseña» y entra igual.
 */
class InvitacionDeAcceso extends Notification
{
    public function __construct(private readonly string $token) {}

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
            ->subject("Tu acceso a {$empresa}")
            ->greeting("Hola, {$notifiable->name}.")
            ->line("Se te dio de alta en el sistema de documentación de {$empresa}.")
            ->line('Para entrar, primero elige tu contraseña:')
            ->action('Elegir mi contraseña', $this->enlace($notifiable))
            ->line("El enlace sirve durante {$horas} ".($horas === 1 ? 'hora' : 'horas').'.')
            ->line('Si se te pasa, entra a la pantalla de acceso y usa «olvidé mi contraseña» '
                .'con este mismo correo.')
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
