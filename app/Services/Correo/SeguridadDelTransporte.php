<?php

namespace App\Services\Correo;

use Illuminate\Support\Arr;
use Illuminate\Support\ConfigurationUrlParser;
use Illuminate\Support\Facades\Config;

/**
 * Reglas de seguridad del transporte SMTP, en un solo sitio (fase 6.7.3.1, T-54).
 *
 * **El problema.** Symfony Mailer trata STARTTLS como oportunista: si el
 * servidor no lo anuncia, sigue en claro y manda AUTH (usuario y contraseña
 * en base64) y el mensaje completo sin cifrar. Elegir «STARTTLS» en el portal
 * no garantizaba nada.
 *
 * **La solución es nativa.** Symfony ya trae la opción `require_tls`: después
 * del EHLO, y antes de autenticar, corta con «TLS required…» si la conexión
 * no quedó cifrada. Laravel pasa la configuración entera del mailer como
 * opciones del DSN, así que basta con ponerla en `mail.mailers.<nombre>`.
 * No hay cliente SMTP propio, ni cambios en vendor, ni dependencias nuevas.
 *
 * **Qué se aplica, a cada mailer con transporte «smtp»** (el del portal, el
 * del .env y cualquiera que un failover o un roundrobin usen por dentro):
 *
 * 1. Se resuelve `url` (MAIL_URL) aquí y se deja en null. Así una URL del
 *    .env no puede pisar los datos del portal ni colar `verify_peer=0` o
 *    `require_tls=0` por la cadena de consulta.
 * 2. Nunca se desactiva la verificación del certificado: se quita
 *    `verify_peer` (la opción solo sirve para apagarla). Cadena, vigencia y
 *    nombre los comprueba OpenSSL con el almacén de confianza del sistema.
 * 3. Se exige TLS (`require_tls`) y se mantiene `auto_tls` encendido:
 *    - siempre con la configuración del portal;
 *    - siempre que haya usuario (credenciales), salvo en un entorno que no
 *      sea producción y con MAIL_SMTP_PERMITIR_SIN_CIFRADO=true, que es para
 *      servidores de captura de desarrollo.
 *    Un relé interno sin usuario conserva el comportamiento anterior (cifra
 *    si el servidor lo ofrece): exigir TLS ahí es una decisión de
 *    compatibilidad que queda documentada, no aplicada en silencio.
 *
 * Con «smtps» (TLS implícito, normalmente el 465) la conexión ya nace
 * cifrada y validada; `require_tls` no cambia nada y se deja igual.
 *
 * Los transportes simulados (log, array) no se tocan.
 */
class SeguridadDelTransporte
{
    /** Marca en `mail.origen_smtp` cuando el mailer smtp sale del portal. */
    public const ORIGEN_PORTAL = 'portal';

    public function proteger(): void
    {
        $mailers = Config::get('mail.mailers', []);

        if (! is_array($mailers)) {
            return;
        }

        $portal = Config::get('mail.origen_smtp') === self::ORIGEN_PORTAL;

        foreach ($mailers as $nombre => $mailer) {
            if (! is_array($mailer)) {
                continue;
            }

            $mailer = $this->conUrlResuelta($mailer);

            if (($mailer['transport'] ?? null) !== 'smtp') {
                continue;
            }

            unset($mailer['verify_peer']);

            $mailer['require_tls'] = $this->exigeTls($mailer, $portal && $nombre === 'smtp');

            if ($mailer['require_tls']) {
                // Sin auto_tls Symfony no intentaría STARTTLS y fallaría siempre.
                unset($mailer['auto_tls']);
            }

            Config::set("mail.mailers.{$nombre}", $mailer);
        }

        $this->protegerCombinados();
    }

    /**
     * Fase 6.7.3.1a: en un failover o un roundrobin, si algún mailer SMTP
     * exige TLS, lo exigen todos los SMTP del grupo. Así un fallo de TLS no
     * puede pasar el mensaje a un relé del mismo grupo que lo mandaría en
     * claro.
     */
    private function protegerCombinados(): void
    {
        $mailers = (array) Config::get('mail.mailers', []);

        foreach ($mailers as $mailer) {
            if (! is_array($mailer) || ! in_array($mailer['transport'] ?? null, ['failover', 'roundrobin'], true)) {
                continue;
            }

            $smtp = array_values(array_filter((array) ($mailer['mailers'] ?? []),
                fn ($m) => is_string($m) && (($mailers[$m]['transport'] ?? null) === 'smtp')));

            if (! array_filter($smtp, fn ($m) => (bool) (Config::get("mail.mailers.{$m}.require_tls")))) {
                continue;
            }

            foreach ($smtp as $m) {
                $miembro = (array) Config::get("mail.mailers.{$m}");
                $miembro['require_tls'] = true;
                unset($miembro['auto_tls']);
                Config::set("mail.mailers.{$m}", $miembro);
            }
        }
    }

    /** ¿Se permite SMTP sin cifrar con usuario? Solo fuera de producción y a propósito. */
    public static function permiteSinCifrado(): bool
    {
        return (bool) Config::get('mail.smtp_permitir_sin_cifrado', false) && ! app()->isProduction();
    }

    /** Cómo describir la seguridad de un mailer (para mensajes y registros). */
    public static function modalidad(array $mailer): string
    {
        $esquema = $mailer['scheme'] ?? null ?: ((int) ($mailer['port'] ?? 0) === 465 ? 'smtps' : 'smtp');

        return match (true) {
            $esquema === 'smtps' => 'tls-implicito',
            (bool) ($mailer['require_tls'] ?? false) => 'starttls-obligatorio',
            default => 'sin-cifrado-obligatorio',
        };
    }

    private function exigeTls(array $mailer, bool $esDelPortal): bool
    {
        if ($esDelPortal) {
            return true;
        }

        if (filled($mailer['username'] ?? null)) {
            return ! self::permiteSinCifrado();
        }

        return (bool) filter_var($mailer['require_tls'] ?? false, FILTER_VALIDATE_BOOL);
    }

    /** Lo mismo que hace MailManager::getConfig con `url`, pero aquí, para poder revisarlo. */
    private function conUrlResuelta(array $mailer): array
    {
        if (blank($mailer['url'] ?? null)) {
            $mailer['url'] = null;

            return $mailer;
        }

        $mailer = array_merge($mailer, (new ConfigurationUrlParser)->parseConfiguration($mailer));

        if (array_key_exists('driver', $mailer)) {
            $mailer['transport'] = Arr::pull($mailer, 'driver');
        }

        $mailer['url'] = null;

        return $mailer;
    }
}
