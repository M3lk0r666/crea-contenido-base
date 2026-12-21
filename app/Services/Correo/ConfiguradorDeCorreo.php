<?php

namespace App\Services\Correo;

use App\Services\Ajustes\AjustesDelSistema;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

/**
 * Vuelca la configuración de correo guardada en el portal al `config('mail')`
 * del proceso, justo antes de que se mande algo.
 *
 * **Por qué no vive en el .env.** Para cambiar el servidor, la cuenta o la
 * contraseña del buzón hay que entrar al servidor, editar un archivo y
 * limpiar la caché de configuración. Guardarlo en la base lo convierte en una
 * pantalla más del portal, que es donde el administrador ya está.
 *
 * **Cuándo se aplica.** No hace falta acordarse de llamarlo: en
 * AppServiceProvider se engancha a la primera resolución de «mail.manager»,
 * que es lo que ocurre justo antes del primer envío de cada proceso. Así
 * cualquier correo nuevo que se agregue al sistema queda cubierto sin tocar
 * nada, y una migración sobre una base vacía nunca consulta esta tabla
 * porque no manda correos.
 *
 * La excepción es el botón «Probar»: ahí el gestor ya está resuelto con lo
 * de antes de guardar, así que ese flujo llama a `aplicar()` a mano —que
 * además purga el gestor— para que la prueba use lo que se acaba de
 * capturar y no lo anterior.
 *
 * **Si no hay nada configurado, no toca nada.** El sistema sigue con lo que
 * diga el .env, que es lo que permite migrar sin prisa y lo que hace que las
 * pruebas automatizadas no dependan de la base.
 */
class ConfiguradorDeCorreo
{
    /** Fase 8.0.3 (P-04): segundos de espera del servidor SMTP del portal. */
    public const TIEMPO_DE_ESPERA = 10;

    public function __construct(private readonly AjustesDelSistema $ajustes) {}

    /** ¿Hay configuración propia y está encendida? */
    public function estaListo(): bool
    {
        return $this->ajustes->obtener('correo_activo') === '1'
            && filled($this->ajustes->obtener('correo_servidor'))
            && filled($this->ajustes->obtener('correo_usuario'))
            && filled($this->ajustes->claveDeCorreo());
    }

    /**
     * Pone la configuración del portal en el proceso.
     *
     * Purga el gestor para que el próximo envío arme el transporte de nuevo:
     * sin eso, un mensaje mandado antes en la misma petición habría dejado
     * cacheado el transporte viejo.
     */
    public function aplicar(): void
    {
        if (! $this->estaListo()) {
            // Sin datos del portal manda el .env, pero con las mismas reglas de seguridad.
            app(SeguridadDelTransporte::class)->proteger();

            return;
        }

        $remitente = $this->ajustes->obtener('correo_remitente')
            ?: $this->ajustes->obtener('correo_usuario');

        $nombre = $this->ajustes->obtener('correo_remitente_nombre')
            ?: $this->ajustes->obtener('empresa_nombre', (string) config('app.name'));

        Config::set([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.transport' => 'smtp',
            'mail.mailers.smtp.host' => $this->ajustes->obtener('correo_servidor'),
            'mail.mailers.smtp.port' => (int) $this->ajustes->obtener('correo_puerto', '587'),
            /*
             * Laravel 12 llama «scheme» a lo que antes era «encryption», y
             * espera «smtp» o «smtps», no «tls». En el puerto 587 el cifrado
             * se negocia con STARTTLS sobre una conexión que empieza en
             * claro, y eso es «smtp»; «smtps» es el puerto 465, cifrado
             * desde el saludo.
             */
            'mail.mailers.smtp.scheme' => $this->esquema(),
            'mail.mailers.smtp.username' => $this->ajustes->obtener('correo_usuario'),
            'mail.mailers.smtp.password' => $this->ajustes->claveDeCorreo(),
            /*
             * Fase 6.7.3.1 (T-54). Una MAIL_URL del .env no pisa lo del
             * portal, y lo del portal siempre exige cifrado: STARTTLS deja
             * de ser oportunista. Lo aplica SeguridadDelTransporte, que es
             * el mismo punto por el que pasa la configuración del .env.
             */
            'mail.mailers.smtp.url' => null,
            /*
             * Fase 8.0.3 (P-04). Un servidor que acepta la conexión y no responde
             * dejaba la petición esperando default_socket_timeout (60 s): más que el
             * tiempo máximo de ejecución de PHP en Apache, y la persona veía un
             * error 500. Con un límite propio, el envío falla a tiempo como
             * «tiempo agotado» y el flujo lo trata como cualquier fallo del correo.
             */
            'mail.mailers.smtp.timeout' => self::TIEMPO_DE_ESPERA,
            'mail.origen_smtp' => SeguridadDelTransporte::ORIGEN_PORTAL,
            'mail.from.address' => $remitente,
            'mail.from.name' => $nombre,
        ]);

        app(SeguridadDelTransporte::class)->proteger();

        Mail::purge('smtp');
    }

    private function esquema(): string
    {
        return $this->ajustes->obtener('correo_cifrado', 'tls') === 'ssl' ? 'smtps' : 'smtp';
    }

    /** Lo que se muestra en la pantalla de configuración. */
    public function resumen(): array
    {
        return [
            'activo' => $this->estaListo(),
            'servidor' => $this->ajustes->obtener('correo_servidor'),
            'puerto' => $this->ajustes->obtener('correo_puerto', '587'),
            'usuario' => $this->ajustes->obtener('correo_usuario'),
            'tieneClave' => filled($this->ajustes->claveDeCorreo()),
        ];
    }
}
