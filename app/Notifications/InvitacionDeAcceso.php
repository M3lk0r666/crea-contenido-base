<?php

namespace App\Notifications;

use App\Notifications\Concerns\UsaElEnlaceDeContrasena;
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
 *
 * El aspecto sale de «resources/views/correo»: ver ese marco antes de
 * cambiar nada aquí.
 */
class InvitacionDeAcceso extends Notification
{
    use UsaElEnlaceDeContrasena;

    public function __construct(public readonly string $token) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $empresa = app(AjustesDelSistema::class)->obtener('empresa_nombre', config('app.name'));

        return (new MailMessage)
            ->subject("Tu acceso a {$empresa}")
            ->view(
                ['html' => 'correo.invitacion', 'text' => 'correo.texto.invitacion'],
                [
                    'nombre' => $notifiable->name,
                    'empresa' => $empresa,
                    'enlace' => $this->enlace($notifiable),
                    'vigencia' => $this->vigencia(),
                ]
            );
    }
}
