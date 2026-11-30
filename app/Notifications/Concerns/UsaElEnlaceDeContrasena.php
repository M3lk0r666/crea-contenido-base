<?php

namespace App\Notifications\Concerns;

/**
 * Lo que comparten la invitación de alta y el restablecimiento.
 *
 * Son el mismo mecanismo —un token de «password_reset_tokens» validado por
 * Fortify— y solo cambia el texto. Tener el enlace escrito dos veces era
 * invitar a que un día se arreglara en una y no en la otra.
 */
trait UsaElEnlaceDeContrasena
{
    private function enlace(object $notifiable): string
    {
        return url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], absolute: false));
    }

    /** «24 horas», ya en palabras, porque va dentro de una frase. */
    private function vigencia(): string
    {
        $horas = max(1, (int) round(((int) config('auth.passwords.users.expire')) / 60));

        return $horas.' '.($horas === 1 ? 'hora' : 'horas');
    }
}
