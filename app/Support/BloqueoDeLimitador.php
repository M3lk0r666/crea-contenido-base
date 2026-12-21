<?php

namespace App\Support;

use Illuminate\Contracts\Cache\Lock;
use Illuminate\Contracts\Cache\LockProvider;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Fase 8.0.3 (H-8.0.3-05) · Bloqueo por clave para que los limitadores del
 * inicio de sesión sean atómicos entre procesos.
 *
 * El RateLimiter de Laravel comprueba y suma en pasos separados, y su
 * increment() (add + increment + put) puede perder sumas si dos procesos
 * escriben a la vez. Toda lectura-decisión-escritura de una clave de
 * limitador del inicio de sesión pasa por aquí, con un Cache::lock propio de
 * esa clave:
 *
 *  - el nombre del bloqueo es «bloqueo:<clave>», y la clave ya es HMAC (T-70):
 *    ni correo ni IP; cada propósito tiene su clave, así que no hay un bloqueo
 *    global ni entre cuentas o IP distintas;
 *  - se espera como máximo ESPERA segundos (sin esperas indefinidas); si no se
 *    consigue, NO se continúa sin protección: se lanza LimitadorOcupado y quien
 *    llama responde 429 (Retry-After 1);
 *  - el bloqueo vive como máximo VIDA segundos (por si el proceso muere con él
 *    tomado) y se libera siempre en finally, también ante excepciones;
 *  - es reentrante dentro del mismo proceso (el contador se suma y se reinicia
 *    dentro de la misma operación protegida sin bloquearse a sí mismo);
 *  - con la caché en la base, tomar o soltar el bloqueo (`cache_locks`) puede
 *    chocar con otro proceso: MariaDB responde «deadlock» (1213) o «lock wait
 *    timeout» (1205) y SQLite «database is locked». Eso no es un error del
 *    portal sino un intento fallido: se reintenta dentro de la misma espera
 *    (en la estabilización, sin esto, 1 de 100 ráfagas terminó en un 500).
 *    Cualquier otro error de la base se propaga.
 *
 * Usa el almacén de los limitadores (`cache.limiter`, si no el de omisión):
 * base de datos (tabla `cache_locks`, ya existente), archivos o array (este
 * último, solo dentro de un proceso). Si el almacén no admite bloqueos, falla
 * en lugar de seguir sin protección.
 */
final class BloqueoDeLimitador
{
    /** Espera máxima para conseguir el bloqueo (s). Con 5 solicitudes admitidas por minuto y clave, sobra. */
    public const ESPERA = 5;

    /**
     * Vida máxima del bloqueo (s). Cubre la operación protegida más larga (validar la contraseña
     * con bcrypt, preparar la sesión y responder: décimas de segundo) con amplio margen, y es
     * corta para que un proceso caído no deje la clave tomada más que unos segundos.
     */
    public const VIDA = 15;

    /** Pausa entre intentos mientras se espera (ms). */
    public const PAUSA_MS = 20;

    /** @var array<string, true> claves tomadas por este proceso */
    private static array $tomados = [];

    /**
     * @template T
     *
     * @param  callable(): T  $operacion
     * @return T
     *
     * @throws LimitadorOcupado
     */
    public static function ejecutar(string $clave, callable $operacion): mixed
    {
        if (isset(self::$tomados[$clave])) {
            return $operacion();
        }

        $almacen = Cache::store(config('cache.limiter'))->getStore();
        if (! $almacen instanceof LockProvider) {
            throw new RuntimeException('El almacén de caché de los limitadores no admite bloqueos.');
        }

        $bloqueo = $almacen->lock('bloqueo:'.$clave, self::VIDA);
        if (! self::tomar($bloqueo, (int) config('auth.bloqueo_de_limitador.espera', self::ESPERA))) {
            // Diagnóstico sin la clave: solo el propósito (la parte anterior a «:»).
            Log::warning('Limitador ocupado: no se obtuvo el bloqueo a tiempo', ['proposito' => self::proposito($clave)]);
            throw new LimitadorOcupado(self::proposito($clave));
        }

        self::$tomados[$clave] = true;
        try {
            return $operacion();
        } finally {
            unset(self::$tomados[$clave]);
            self::soltar($bloqueo, $clave);
        }
    }

    /** Intenta tomar el bloqueo hasta $espera segundos (0: un solo intento). */
    private static function tomar(Lock $bloqueo, int $espera): bool
    {
        $limite = microtime(true) + max(0, $espera);
        while (true) {
            try {
                if ($bloqueo->get()) {
                    return true;
                }
            } catch (QueryException $e) {
                if (! self::esConflictoTransitorio($e)) {
                    throw $e;
                }
            }
            if (microtime(true) >= $limite) {
                return false;
            }
            usleep(self::PAUSA_MS * 1000);
        }
    }

    /**
     * Suelta el bloqueo; ante un conflicto transitorio lo reintenta unas veces. Si aun así no
     * se puede, lo deja expirar solo (VIDA) y lo registra sin la clave, sin tapar el resultado
     * ni la excepción de la operación protegida.
     */
    private static function soltar(Lock $bloqueo, string $clave): void
    {
        for ($i = 0; $i < 5; $i++) {
            try {
                $bloqueo->release();

                return;
            } catch (QueryException $e) {
                if (! self::esConflictoTransitorio($e)) {
                    throw $e;
                }
                usleep(self::PAUSA_MS * 1000);
            }
        }
        Log::warning('Limitador: el bloqueo no se pudo soltar; expirará solo', ['proposito' => self::proposito($clave), 'vida' => self::VIDA]);
    }

    /** Conflictos de concurrencia de la base que solo piden reintentar. */
    public static function esConflictoTransitorio(QueryException $e): bool
    {
        $codigo = (int) ($e->errorInfo[1] ?? 0);

        return ($e->errorInfo[0] ?? $e->getCode()) === '40001'
            || in_array($codigo, [1213, 1205], true)
            || str_contains(strtolower($e->getMessage()), 'database is locked');
    }

    public static function proposito(string $clave): string
    {
        // Las claves de las solicitudes son md5 (el ThrottleRequests de Laravel): sin «:».
        return str_contains($clave, ':') ? strtok($clave, ':') : 'login-solicitudes';
    }
}
