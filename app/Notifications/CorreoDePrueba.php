<?php

namespace App\Notifications;

use App\Services\Ajustes\AjustesDelSistema;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * El correo del botón «Probar» de Configuración.
 *
 * Sirve para una sola cosa: saber si el SMTP está bien puesto sin tener que
 * dar de alta a alguien para averiguarlo. Por eso lleva la tabla con lo que
 * se usó para mandarlo, que es justo lo que uno necesita leer cuando llegan
 * dos pruebas seguidas y no sabe cuál es cuál.
 *
 * El aspecto sale de «resources/views/correo».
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
            ->view(
                ['html' => 'correo.prueba', 'text' => 'correo.texto.prueba'],
                ['empresa' => $empresa, 'datos' => $this->datos()]
            );
    }

    /**
     * Lo que se usó para enviarlo, ya resuelto.
     *
     * Se lee de la configuración viva y no de los ajustes guardados a
     * propósito: lo que importa aquí es con qué salió de verdad este
     * mensaje, que es lo que se está comprobando.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    /**
     * El cifrado en los términos en que se eligió en pantalla.
     *
     * Laravel 12 llama «scheme» a esto y lo guarda como «smtp» o «smtps»,
     * que no es lo que nadie eligió ni lo que ayuda a diagnosticar. Se
     * traduce de vuelta: smtps es SSL directo y smtp con STARTTLS es lo que
     * en la pantalla se llama TLS.
     */
    private function cifrado(): string
    {
        return config('mail.mailers.smtp.scheme') === 'smtps' ? 'SSL' : 'TLS';
    }

    private function datos(): array
    {
        return [
            ['Servidor', (string) config('mail.mailers.smtp.host', '(sin definir)')
                .':'.(string) config('mail.mailers.smtp.port', '?')],
            ['Cifrado', $this->cifrado()],
            ['Usuario', (string) (config('mail.mailers.smtp.username') ?: '(sin usuario)')],
            ['Remitente', (string) (config('mail.from.address') ?: '(sin definir)')],
        ];
    }
}
