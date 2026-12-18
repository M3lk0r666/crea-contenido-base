<?php

namespace App\Services\Correo;

use App\Services\Correo\Transporte\TransporteSmtpCifrado;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Throwable;

/**
 * Traduce un fallo del transporte SMTP a datos estructurados y seguros
 * (fase 6.7.3.1, T-55).
 *
 * **Por qué no se muestra el mensaje de la excepción.** Symfony lo arma con
 * lo que tiene a mano: «Failed to authenticate … with username "…"» lleva el
 * usuario, y la respuesta del servidor va entera dentro, así que un servidor
 * que repita lo recibido devuelve la credencial AUTH PLAIN en base64
 * (usuario y contraseña, decodificables). Reemplazar el texto de la
 * contraseña no basta: puede llegar codificada, partida o dentro de una URL.
 *
 * Por eso nada de aquí copia texto del mensaje: solo se lee para clasificar,
 * y lo que sale son valores de una lista cerrada (categoría, etapa,
 * modalidad, recomendación) más el código SMTP de tres cifras.
 *
 * Solo se informa lo que el mensaje deja identificar; si no encaja en nada,
 * es «inesperado», sin inventar diagnóstico.
 */
class DiagnosticoDeCorreo
{
    /** Categoría => [etapa, recomendación]. */
    public const CATEGORIAS = [
        'configuracion-incompleta' => ['configuracion', 'Completa servidor, usuario y contraseña, enciende «Usar este correo» y guarda.'],
        'dns' => ['conexion', 'El nombre del servidor no se resuelve: revisa que esté bien escrito.'],
        'tiempo-agotado' => ['conexion', 'El servidor no respondió a tiempo: revisa servidor, puerto y que la red permita la salida.'],
        'servidor-no-disponible' => ['conexion', 'Nadie atiende en ese servidor y puerto: revisa el puerto y que el servidor esté en línea.'],
        'conexion' => ['conexion', 'No se pudo abrir la conexión: revisa servidor, puerto y red.'],
        'cifrado-no-establecido' => ['tls', 'El servidor SMTP no permite establecer la conexión cifrada requerida. El envío se canceló por seguridad: no se envió la contraseña ni el mensaje. Revisa servidor, puerto y modo con tu proveedor.'],
        'saludo-rechazado' => ['conexion', 'El servidor no acepta el saludo SMTP (EHLO ni HELO): revisa que servidor y puerto sean los de envío de correo.'],
        'starttls-no-disponible' => ['tls', 'El servidor no ofrece STARTTLS en ese puerto. Revisa el puerto o usa TLS implícito (465) si tu proveedor lo admite. No se envió la contraseña.'],
        'negociacion-tls' => ['tls', 'Falló la negociación del cifrado: revisa puerto y modo (STARTTLS o TLS implícito). No se envió la contraseña.'],
        'certificado-nombre' => ['tls', 'El certificado no corresponde al nombre del servidor: escribe el nombre exacto que figura en el certificado. No se envió la contraseña.'],
        'certificado' => ['tls', 'El certificado no es válido o no es de confianza (caducado, autofirmado o de una autoridad desconocida). No se envió la contraseña.'],
        'autenticacion' => ['autenticacion', 'El servidor rechazó usuario o contraseña: revísalos (o la contraseña de aplicación) y guarda de nuevo.'],
        'mensaje-rechazado' => ['envio', 'El servidor rechazó el mensaje: revisa el remitente y los permisos de la cuenta para enviar como él.'],
        'inesperado' => ['desconocida', 'Respuesta no reconocida. Revisa el registro del sistema con el administrador del servidor.'],
    ];

    /** Cómo se dice cada categoría en pantalla. */
    public const ETIQUETAS = [
        'configuracion-incompleta' => 'Configuración incompleta',
        'dns' => 'El nombre del servidor no existe (DNS)',
        'tiempo-agotado' => 'Tiempo de espera agotado',
        'servidor-no-disponible' => 'Servidor no disponible',
        'conexion' => 'Error de conexión',
        'cifrado-no-establecido' => 'No se pudo establecer la conexión cifrada',
        'saludo-rechazado' => 'El servidor rechazó el saludo SMTP',
        'starttls-no-disponible' => 'El servidor no ofrece STARTTLS',
        'negociacion-tls' => 'Falló la negociación TLS',
        'certificado-nombre' => 'El certificado no corresponde al servidor',
        'certificado' => 'Certificado no válido o no confiable',
        'autenticacion' => 'Autenticación rechazada',
        'mensaje-rechazado' => 'Mensaje rechazado por el servidor',
        'inesperado' => 'Respuesta inesperada',
    ];

    /** Cómo se dice cada modalidad de seguridad en pantalla. */
    public const MODALIDADES = [
        'tls-implicito' => 'TLS implícito (cifrado desde el inicio)',
        'starttls-obligatorio' => 'STARTTLS obligatorio',
        'sin-cifrado-obligatorio' => 'Sin cifrado obligatorio',
        '-' => '—',
    ];

    /**
     * @return array{categoria:string, etiqueta:string, etapa:string, codigo:?string, modalidad:string, recomendacion:string}
     */
    public static function desde(Throwable $error, ?array $mailer = null): array
    {
        $categoria = self::categoria($error);
        [$etapa, $recomendacion] = self::CATEGORIAS[$categoria];

        return [
            'categoria' => $categoria,
            'etiqueta' => self::ETIQUETAS[$categoria],
            'etapa' => $etapa,
            'codigo' => self::codigo($error),
            'modalidad' => SeguridadDelTransporte::modalidad($mailer ?? (array) Config::get('mail.mailers.'.Config::get('mail.default'), [])),
            'recomendacion' => $recomendacion,
        ];
    }

    /** Lo mismo, pero para el caso en que no hay nada configurado. */
    public static function incompleta(): array
    {
        [$etapa, $recomendacion] = self::CATEGORIAS['configuracion-incompleta'];

        return ['categoria' => 'configuracion-incompleta', 'etiqueta' => self::ETIQUETAS['configuracion-incompleta'], 'etapa' => $etapa, 'codigo' => null, 'modalidad' => '-', 'recomendacion' => $recomendacion];
    }

    /**
     * Registro estructurado, sin mensaje ni traza: nada de lo que va aquí
     * sale del texto de la excepción.
     */
    public static function registrar(Throwable $error, string $flujo, ?array $mailer = null): array
    {
        $diagnostico = self::desde($error, $mailer);

        Log::warning('Fallo del correo saliente', $diagnostico + [
            'flujo' => $flujo,
            'excepcion' => $error::class,
        ]);

        return $diagnostico;
    }

    /** ¿Es un fallo del transporte de correo? */
    public static function esDeCorreo(Throwable $error): bool
    {
        for ($e = $error; $e; $e = $e->getPrevious()) {
            if ($e instanceof TransportExceptionInterface) {
                return true;
            }
        }

        return false;
    }

    private static function categoria(Throwable $error): string
    {
        $texto = mb_strtolower($error->getMessage());
        $codigo = self::codigo($error);

        return match (true) {
            str_contains($error->getMessage(), TransporteSmtpCifrado::MARCA) => 'cifrado-no-establecido',
            str_contains($texto, 'tls required but neither') => 'starttls-no-disponible',
            self::saludoRechazado($error) => 'saludo-rechazado',
            str_contains($texto, 'did not match expected') => 'certificado-nombre',
            str_contains($texto, 'certificate verify failed') || str_contains($texto, 'certificate has expired')
                || str_contains($texto, 'self-signed') || str_contains($texto, 'self signed')
                || str_contains($texto, 'unable to get local issuer') => 'certificado',
            str_contains($texto, 'unable to connect with starttls') || str_contains($texto, 'ssl operation failed')
                || str_contains($texto, 'wrong version number') || str_contains($texto, 'handshake') => 'negociacion-tls',
            str_contains($texto, 'getaddrinfo') || str_contains($texto, 'php_network_getaddresses')
                || str_contains($texto, 'name or service not known') || str_contains($texto, 'no such host')
                || str_contains($texto, 'host desconocido') => 'dns',
            // Linux y Windows (en inglés y en español) lo dicen distinto.
            str_contains($texto, 'timed out') || str_contains($texto, 'timeout')
                || str_contains($texto, 'did not properly respond') || str_contains($texto, 'no respondió') => 'tiempo-agotado',
            str_contains($texto, 'connection refused') || str_contains($texto, 'actively refused')
                || str_contains($texto, 'denegó expresamente') || str_contains($texto, 'econnrefused') => 'servidor-no-disponible',
            str_contains($texto, 'connection could not be established') || str_contains($texto, 'unable to connect') => 'conexion',
            str_contains($texto, 'failed to authenticate') || in_array($codigo, ['530', '534', '535'], true) => 'autenticacion',
            $codigo !== null && $codigo[0] === '5' => 'mensaje-rechazado',
            default => 'inesperado',
        };
    }

    /**
     * EHLO y HELO rechazados: Symfony lanza el error del HELO. Se reconoce por
     * la conversación de depuración de la excepción (solo se lee, nunca se
     * muestra): el último comando enviado fue HELO.
     */
    private static function saludoRechazado(Throwable $error): bool
    {
        if (! method_exists($error, 'getDebug')) {
            return false;
        }

        preg_match_all('/^\[[^\]]*\] > ([A-Z]+)/m', (string) $error->getDebug(), $m);

        return end($m[1]) === 'HELO' && in_array(substr((string) self::codigo($error), 0, 1), ['4', '5'], true);
    }

    /** Código SMTP de tres cifras, si el fallo trae uno (el último que respondió el servidor). */
    private static function codigo(Throwable $error): ?string
    {
        $codigo = (int) $error->getCode();

        if ($codigo >= 200 && $codigo <= 599) {
            return (string) $codigo;
        }

        return preg_match_all('/got code "(\d{3})"/', $error->getMessage(), $m) ? end($m[1]) : null;
    }
}
