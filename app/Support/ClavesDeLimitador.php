<?php

namespace App\Support;

use Illuminate\Support\Str;
use RuntimeException;

/**
 * Fase 8.0.3 (T-70) · Claves de los limitadores sin datos personales legibles.
 *
 * Cada clave es «propósito:HMAC-SHA256(partes normalizadas)». El secreto de
 * cada propósito se deriva de APP_KEY con HKDF-SHA256 (info =
 * «docs-studio/limitador/<propósito>/v1»), así que:
 *
 *  - el correo y la IP no aparecen en claro en la caché (tabla «cache»,
 *    archivos o memoria) ni se pueden recuperar con un diccionario sin el
 *    secreto (no es un hash simple);
 *  - cada limitador tiene su propio secreto: la misma pareja correo/IP da
 *    claves distintas en el límite de solicitudes y en el contador de fallos;
 *  - la derivación es determinista y no necesita dependencias nuevas.
 *
 * Normalización: el correo, sin espacios alrededor, en minúsculas y
 * transliterado (como hacía la clave anterior de Fortify y como la búsqueda de
 * la cuenta, que Fortify pasa a minúsculas); la IP, en su forma canónica
 * (inet_pton/inet_ntop: «::ffff:…», ceros y mayúsculas de IPv6 no cambian la
 * clave). Un valor que no es texto cuenta como vacío.
 *
 * Rotación: si cambia APP_KEY cambian todas las claves; los contadores en curso
 * dejan de encontrarse (se pierde como mucho una ventana: 1 minuto en el inicio
 * de sesión, 15 en la recuperación) y los anteriores caducan solos por su TTL.
 * No se registran ni el secreto ni las claves.
 */
final class ClavesDeLimitador
{
    public const VERSION = 'v1';

    /** Propósitos admitidos (un secreto por propósito). */
    public const PROPOSITOS = [
        'login-solicitudes',  // límite independiente de solicitudes de inicio de sesión (correo + IP)
        'login-fallos',       // contador de autenticaciones fallidas (correo + IP)
        'recuperar-ip',       // recuperación de contraseña, por IP
        'recuperar-correo',   // recuperación de contraseña, por correo (y su candado)
        'restablecer-ip',     // restablecimiento de contraseña, por IP
    ];

    /** @var array<string, string> */
    private static array $secretos = [];

    private static ?string $deClave = null;

    public static function clave(string $proposito, string ...$partes): string
    {
        return $proposito.':'.hash_hmac('sha256', implode("\x1F", $partes), self::secreto($proposito));
    }

    public static function correoEIp(string $proposito, mixed $correo, ?string $ip): string
    {
        return self::clave($proposito, self::correo($correo), self::ip($ip));
    }

    public static function correo(mixed $correo): string
    {
        return is_string($correo) ? Str::transliterate(Str::lower(trim($correo))) : '';
    }

    public static function ip(?string $ip): string
    {
        $ip = trim((string) $ip);
        $binaria = @inet_pton($ip);

        return $binaria === false ? Str::lower($ip) : (string) inet_ntop($binaria);
    }

    private static function secreto(string $proposito): string
    {
        if (! in_array($proposito, self::PROPOSITOS, true)) {
            throw new RuntimeException("Propósito de limitador desconocido: {$proposito}");
        }

        $clave = (string) config('app.key');
        if ($clave === '') {
            throw new RuntimeException('APP_KEY no está definida: no se pueden derivar las claves de los limitadores.');
        }
        // Si APP_KEY cambia en el mismo proceso (pruebas), se vuelven a derivar.
        if (self::$deClave !== $clave) {
            self::$secretos = [];
            self::$deClave = $clave;
        }

        return self::$secretos[$proposito] ??= hash_hkdf(
            'sha256',
            str_starts_with($clave, 'base64:') ? (string) base64_decode(substr($clave, 7), true) : $clave,
            32,
            'docs-studio/limitador/'.$proposito.'/'.self::VERSION,
        );
    }
}
