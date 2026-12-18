<?php

namespace App\Services\Correo\Transporte;

use Symfony\Component\Mailer\Exception\UnsupportedSchemeException;
use Symfony\Component\Mailer\Transport\Dsn;

/**
 * Crea el transporte SMTP de cada mailer con el transporte protegido
 * TransporteSmtpCifrado (fase 6.7.3.1a, T-57).
 *
 * Se registra con el mecanismo de extensión de Laravel (`Mail::extend('smtp')`,
 * en AppServiceProvider), así que vale para el mailer del portal, el del
 * `.env`, MAIL_URL y los que use un failover o un roundrobin: todos piden su
 * transporte «smtp» por el mismo creador.
 *
 * **Qué replica.** Lo mismo que hacen `EsmtpTransportFactory::create()` de
 * Symfony Mailer 7.4 y `MailManager::createSmtpTransport()` /
 * `configureSmtpTransport()` de Laravel 12, con dos diferencias a propósito:
 *
 * 1. Crea TransporteSmtpCifrado (subclase de `EsmtpTransport`, mismo
 *    constructor) con el cifrado obligatorio cuando el mailer tiene
 *    `require_tls` o es `smtps`.
 * 2. Nunca aplica `verify_peer=false` (R-73; SeguridadDelTransporte ya lo
 *    quita de la configuración).
 *
 * No hay cliente SMTP propio: el diálogo, STARTTLS, la autenticación y el
 * envío siguen siendo los de Symfony.
 *
 * **Al actualizar Symfony Mailer o Laravel** revisar que la firma del
 * constructor de `EsmtpTransport`, `executeCommand()` y las opciones que lee
 * `EsmtpTransportFactory::create()` sigan iguales, y repetir la matriz de
 * INSTALACION 5.10 (`SeguridadSmtpLocalTest`).
 */
class FabricaDeTransporteSmtp
{
    public function crear(array $config): TransporteSmtpCifrado
    {
        $puerto = (int) ($config['port'] ?? 0);
        $esquema = ($config['scheme'] ?? null) ?: ($puerto === 465 ? 'smtps' : 'smtp');

        if (! in_array($esquema, ['smtp', 'smtps'], true)) {
            throw new UnsupportedSchemeException(new Dsn($esquema, (string) ($config['host'] ?? '')), 'smtp', ['smtp', 'smtps']);
        }

        // Igual que EsmtpTransportFactory: auto_tls vacío o ausente = encendido.
        $autoTls = ($config['auto_tls'] ?? '') === '' || filter_var($config['auto_tls'], FILTER_VALIDATE_BOOL);
        $exigeTls = filter_var($config['require_tls'] ?? false, FILTER_VALIDATE_BOOL);
        $tls = $esquema === 'smtps' ? true : ($autoTls ? null : false);

        $transporte = (new TransporteSmtpCifrado((string) ($config['host'] ?? 'localhost'), $puerto, $tls))
            ->exigirCifrado($esquema === 'smtps' || $exigeTls);
        $flujo = $transporte->getStream();
        $transporte->setAutoTls($autoTls);
        $transporte->setRequireTls($exigeTls);

        if (filled($config['peer_fingerprint'] ?? null)) {
            $opciones = $flujo->getStreamOptions();
            $opciones['ssl']['peer_fingerprint'] = $config['peer_fingerprint'];
            $flujo->setStreamOptions($opciones);
        }

        if (filled($config['source_ip'] ?? null)) {
            $flujo->setSourceIp($config['source_ip']);
        }

        if (isset($config['timeout'])) {
            $flujo->setTimeout((float) $config['timeout']);
        }

        if (filled($config['username'] ?? null)) {
            $transporte->setUsername((string) $config['username']);
        }

        if (filled($config['password'] ?? null)) {
            $transporte->setPassword((string) $config['password']);
        }

        if (filled($config['local_domain'] ?? null)) {
            $transporte->setLocalDomain((string) $config['local_domain']);
        }

        if (isset($config['max_per_second'])) {
            $transporte->setMaxPerSecond((float) $config['max_per_second']);
        }

        if (isset($config['restart_threshold'])) {
            $transporte->setRestartThreshold((int) $config['restart_threshold'], (int) ($config['restart_threshold_sleep'] ?? 0));
        }

        if (isset($config['ping_threshold'])) {
            $transporte->setPingThreshold((int) $config['ping_threshold']);
        }

        return $transporte;
    }
}
