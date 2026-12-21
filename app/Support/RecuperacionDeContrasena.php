<?php

namespace App\Support;

use App\Services\Correo\DiagnosticoDeCorreo;
use Illuminate\Auth\Events\PasswordResetLinkSent;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * «¿Olvidaste tu contraseña?» sin revelar quién tiene cuenta (fase 6.7.5.1,
 * T-60a, T-60b, T-61).
 *
 * - Una sola respuesta pública para toda solicitud válida: con cuenta, sin
 *   cuenta, con el envío aceptado, rechazado o fallido, y durante la espera de
 *   60 s del broker. Lo que pasó por dentro solo queda en el resultado interno
 *   y, si el correo falló, en el registro estructurado de DiagnosticoDeCorreo.
 * - El envío corre dentro del callback del broker de Laravel (su punto de
 *   extensión): la búsqueda de la cuenta, la espera entre tokens y el
 *   «timebox» siguen siendo los del broker.
 * - Solo se atrapan fallos del transporte de correo. Cualquier otro error
 *   (base de datos, programación, configuración) sigue su curso normal.
 */
final class RecuperacionDeContrasena
{
    public const MENSAJE_NEUTRO = 'Si existe una cuenta asociada a este correo, recibirás un enlace para restablecer tu contraseña.';

    public const MENSAJE_LIMITE = 'Has realizado demasiadas solicitudes. Espera un momento antes de intentarlo nuevamente.';

    /** Resultados internos (no se muestran nunca). */
    public const ENVIADO = 'recuperacion.enviado';

    public const ENVIO_RECHAZADO = 'recuperacion.envio-rechazado';

    public const ENVIO_INCIERTO = 'recuperacion.envio-incierto';

    /** Otra solicitud del mismo correo siguió ocupada más del tiempo de espera. */
    public const OCUPADO = 'recuperacion.ocupado';

    /** Segundos que una solicitud espera a otra del mismo correo, y vida máxima del candado. */
    public const ESPERA_CANDADO = 15;

    public const VIDA_CANDADO = 60;

    /** Atributo de la solicitud donde queda el resultado interno (pruebas y diagnóstico). */
    public const ATRIBUTO = 'recuperacion.resultado';

    /**
     * Identificador del correo para los límites: minúsculas, sin espacios y
     * transliterado, como el limitador de inicio de sesión. Es coherente con
     * cómo se busca la cuenta (Fortify pasa el correo a minúsculas y MariaDB
     * compara sin distinguir mayúsculas). Se guarda derivado con HMAC, nunca
     * el correo en claro.
     */
    public static function claveDeCorreo(mixed $correo): string
    {
        // Un valor que no es texto (p. ej. un arreglo) no debe romper el
        // limitador: cuenta como vacío y la validación lo rechaza después.
        // Fase 8.0.3 (T-70): con el secreto propio del propósito («recuperar-correo»,
        // derivado de APP_KEY con HKDF), ya no con APP_KEY directamente.
        return ClavesDeLimitador::clave('recuperar-correo', ClavesDeLimitador::correo($correo));
    }

    /**
     * Ejecuta la solicitud con un candado por correo (fase 6.7.5.1, E.3): el
     * broker de Laravel borra e inserta el token sin transacción, así que dos
     * solicitudes simultáneas del mismo correo chocaban con la clave primaria
     * de password_reset_tokens. El candado vive en la caché configurada
     * (tabla cache_locks con CACHE_STORE=database) y su nombre es derivado,
     * sin el correo en claro.
     */
    public static function enExclusiva(string $correo, callable $solicitud): string
    {
        try {
            return Cache::lock('recuperacion|'.self::claveDeCorreo($correo), self::VIDA_CANDADO)
                ->block(self::ESPERA_CANDADO, $solicitud);
        } catch (LockTimeoutException) {
            return self::OCUPADO;
        }
    }

    /**
     * El callback que recibe el broker en lugar del envío directo: manda el
     * correo y, si el transporte falla, lo registra y decide qué hacer con el
     * token recién creado.
     */
    public static function enviar(CanResetPassword $usuario, string $token, ?Request $solicitud = null): string
    {
        try {
            $usuario->sendPasswordResetNotification($token);
        } catch (Throwable $error) {
            if (! DiagnosticoDeCorreo::esDeCorreo($error)) {
                throw $error;
            }

            $transporte = self::transporte($error);
            $incierto = self::resultadoIncierto($transporte);

            DiagnosticoDeCorreo::registrar($transporte, 'restablecer');

            if (! $incierto) {
                // El mensaje no salió: el token no le sirve a nadie y solo
                // bloquearía 60 s una nueva solicitud. Se borra solo esa fila,
                // comparando el token: si otra solicitud ya lo reemplazó, no se
                // toca el de la otra.
                self::olvidarToken($usuario, $token);
            }

            $resultado = $incierto ? self::ENVIO_INCIERTO : self::ENVIO_RECHAZADO;
            $solicitud?->attributes->set(self::ATRIBUTO, $resultado);

            return $resultado;
        }

        event(new PasswordResetLinkSent($usuario));
        $solicitud?->attributes->set(self::ATRIBUTO, self::ENVIADO);

        return self::ENVIADO;
    }

    /**
     * ¿Pudo el servidor haber aceptado el mensaje? Solo si ya se mandó el
     * punto final de DATA y no llegó ninguna respuesta (conexión cortada o
     * tiempo agotado esperando el 250). Con cualquier código 4xx/5xx, o si el
     * fallo ocurrió antes del punto final, el mensaje no fue aceptado.
     */
    public static function resultadoIncierto(TransportExceptionInterface $error): bool
    {
        $codigo = (int) $error->getCode();

        if ($codigo >= 400 && $codigo <= 599) {
            return false;
        }

        if (preg_match('/got code "\d{3}"/', $error->getMessage())) {
            return false;
        }

        $conversacion = method_exists($error, 'getDebug') ? (string) $error->getDebug() : '';

        // Symfony anota el punto final de DATA como «> .» en la conversación.
        return (bool) preg_match('/\] > \.(\r?\n|$)/', $conversacion);
    }

    /** Borra la fila del token solo si sigue siendo la de esta solicitud. */
    public static function olvidarToken(CanResetPassword $usuario, string $token): void
    {
        $tabla = DB::connection(config('auth.passwords.users.connection'))
            ->table(config('auth.passwords.users.table', 'password_reset_tokens'));

        $fila = (clone $tabla)->where('email', $usuario->getEmailForPasswordReset())->first();

        if ($fila && Hash::check($token, $fila->token)) {
            (clone $tabla)->where('email', $usuario->getEmailForPasswordReset())
                ->where('token', $fila->token)
                ->delete();
        }
    }

    private static function transporte(Throwable $error): TransportExceptionInterface
    {
        for ($e = $error; $e; $e = $e->getPrevious()) {
            if ($e instanceof TransportExceptionInterface) {
                return $e;
            }
        }

        throw $error;
    }
}
