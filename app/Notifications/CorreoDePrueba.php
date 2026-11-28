<?php

namespace App\Notifications;

use App\Services\Ajustes\AjustesDelSistema;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * El correo del botón «Probar» de Configuración.
 *
 * Sirve para una sola cosa: saber si el SMTP está bien puesto sin tener que
 * dar de alta a alguien para averiguarlo. Por eso dice de dónde salió y con
 * qué servidor, que es lo que uno necesita leer cuando llegan dos y no sabe
 * cuál es cuál.
 */
class CorreoDePrueba extends Notification
{
    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $empresa = app(AjustesDelSistema::class)->obtener('empresa_nombre', config('app.name'));

        return (new MailMessage)
            ->subject("Prueba de correo de {$empresa}")
            ->greeting('Funciona.')
            ->line("Este mensaje salió del sistema de documentación de {$empresa} "
                .'para comprobar que el correo está bien configurado.')
            ->line('Servidor: '.config('mail.mailers.smtp.host', '(sin definir)')
                .':'.config('mail.mailers.smtp.port', '?'))
            ->line('Remitente: '.config('mail.from.address', '(sin definir)'))
            ->line('Si lo estás leyendo, las invitaciones de alta y los enlaces para '
                .'restablecer contraseñas ya pueden salir.')
            ->salutation("— {$empresa}");
    }
}
