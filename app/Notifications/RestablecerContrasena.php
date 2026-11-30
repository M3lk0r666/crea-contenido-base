<?php

namespace App\Notifications;

use App\Notifications\Concerns\UsaElEnlaceDeContrasena;
use App\Services\Ajustes\AjustesDelSistema;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * «Olvidé mi contraseña», en español y con el nombre de la empresa.
 *
 * Laravel trae una igual, pero en inglés y firmada con APP_NAME. Esto no
 * cambia el mecanismo —el token y su validación siguen siendo los de
 * Fortify—, solo lo que lee la persona.
 *
 * El aspecto sale de «resources/views/correo».
 */
class RestablecerContrasena extends Notification
{
    use UsaElEnlaceDeContrasena;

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

        return (new MailMessage)
            ->subject("Restablecer tu contraseña de {$empresa}")
            ->view(
                ['html' => 'correo.restablecer', 'text' => 'correo.texto.restablecer'],
                [
                    'nombre' => $notifiable->name,
                    'empresa' => $empresa,
                    'enlace' => $this->enlace($notifiable),
                    'vigencia' => $this->vigencia(),
                ]
            );
    }
}
