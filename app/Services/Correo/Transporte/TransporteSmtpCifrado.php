<?php

namespace App\Services\Correo\Transporte;

use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;
use Symfony\Component\Mailer\Transport\Smtp\Stream\AbstractStream;

/**
 * El transporte ESMTP de Symfony, con un candado: si el cifrado es
 * obligatorio, ningún comando que lleve datos sale hasta que TLS esté
 * establecido de verdad (fase 6.7.3.1a, T-57).
 *
 * **Por qué hace falta.** `require_tls` de Symfony Mailer 7.4 se comprueba
 * dentro de `EsmtpTransport::doEhloCommand()`, después de un EHLO aceptado.
 * Si el servidor rechaza EHLO, Symfony cae a HELO y vuelve antes de esa
 * comprobación: no autentica, pero manda MAIL FROM, RCPT TO, DATA y el
 * mensaje sin cifrar. Un servidor anómalo, o alguien que altere la conexión,
 * podía recibir así en claro una invitación con su enlace de restablecimiento.
 *
 * **Dónde se pone el candado.** En `executeCommand()`, el método público por
 * el que pasan todos los comandos: los del diálogo, los de los
 * autenticadores (AUTH y sus respuestas) y `DATA`, que precede siempre al
 * cuerpo del mensaje. Sin cifrado solo se dejan pasar los comandos que hacen
 * falta para llegar a TLS o para cerrar: EHLO, HELO, STARTTLS, RSET, NOOP y
 * QUIT; ninguno lleva credenciales ni contenido. El diálogo SMTP, STARTTLS y
 * la autenticación siguen siendo los de Symfony: no hay cliente propio.
 *
 * **Qué cuenta como cifrado.** El estado real del socket PHP
 * (`stream_get_meta_data()['crypto']`), que solo existe cuando OpenSSL
 * completó el handshake, con TLS implícito o tras STARTTLS. No sirve
 * `SocketStream::isTLS()`: indica si la conexión se abre como `ssl://`, no
 * si STARTTLS cifró. Cada reconexión abre un socket nuevo, así que nunca se
 * hereda el cifrado de una conexión anterior.
 *
 * **Dependencia de Symfony.** `SocketStream` es `final`, así que el socket se
 * lee con la propiedad protegida `$stream` de `AbstractStream` (estable desde
 * Symfony 4.4, verificado en 7.4.14). Si una versión futura la cambiara, se
 * considera la conexión **no cifrada**: falla cerrado (no se envía), nunca
 * abierto. `SeguridadSmtpLocalTest` lo detecta al actualizar.
 *
 * Sin cifrado obligatorio (relé interno sin usuario, servidor de captura de
 * desarrollo autorizado) se comporta exactamente como `EsmtpTransport`.
 */
class TransporteSmtpCifrado extends EsmtpTransport
{
    /** Texto fijo de la excepción; DiagnosticoDeCorreo lo reconoce por esta marca. */
    public const MARCA = 'TLS required: the SMTP connection is not encrypted, nothing was sent';

    private const PERMITIDOS_SIN_CIFRAR = '/^(EHLO|HELO|STARTTLS|RSET|NOOP|QUIT)( [^\r\n]*)?\r\n$/i';

    private bool $exigeCifrado = false;

    public function exigirCifrado(bool $exigir = true): static
    {
        $this->exigeCifrado = $exigir;

        return $this;
    }

    public function exigeCifrado(): bool
    {
        return $this->exigeCifrado;
    }

    public function executeCommand(string $command, array $codes): string
    {
        if ($this->exigeCifrado && ! preg_match(self::PERMITIDOS_SIN_CIFRAR, $command) && ! $this->cifradoEstablecido()) {
            throw new TransportException(self::MARCA);
        }

        return parent::executeCommand($command, $codes);
    }

    /** ¿OpenSSL completó el handshake en la conexión abierta ahora? */
    public function cifradoEstablecido(): bool
    {
        $socket = self::socketDe($this->getStream());

        return is_resource($socket) && ! empty(stream_get_meta_data($socket)['crypto'] ?? null);
    }

    /** El recurso PHP del socket de Symfony, o null si no se puede leer (= no cifrado). */
    private static function socketDe(AbstractStream $flujo): mixed
    {
        try {
            return (fn () => $this->stream ?? null)->call($flujo);
        } catch (\Throwable) {
            return null;
        }
    }
}
