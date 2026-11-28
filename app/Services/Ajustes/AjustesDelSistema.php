<?php

namespace App\Services\Ajustes;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * Datos de la empresa que entrega los documentos (Netjer): nombre, contacto
 * y logo. Se leen en cada vista previa y en cada construcción, así que viven
 * en caché hasta que alguien los cambia.
 */
class AjustesDelSistema
{
    private const CACHE = 'ajustes.sistema';

    /** Los ajustes que el panel permite capturar, con su valor por omisión. */
    public const CAMPOS = [
        'empresa_nombre' => '',
        'empresa_sitio' => '',
        'empresa_correo' => '',
        'empresa_telefono' => '',
        'empresa_logo' => '',
        'pie_documento' => '',

        /*
         * Correo saliente. Vive aquí y no en el .env para que cambiar el
         * buzón sea entrar al portal y no al servidor. Lo aplica
         * ConfiguradorDeCorreo justo antes de cada envío.
         */
        'correo_activo' => '0',
        'correo_servidor' => 'smtp.office365.com',
        'correo_puerto' => '587',
        'correo_cifrado' => 'tls',
        'correo_usuario' => '',
        'correo_clave' => '',
        'correo_remitente' => '',
        'correo_remitente_nombre' => '',
    ];

    /**
     * El único ajuste que se guarda cifrado.
     *
     * Es la contraseña de un buzón real: con ella se puede mandar correo
     * en nombre de la empresa. En claro quedaría legible en cualquier
     * respaldo de la base y en cualquier volcado de la tabla.
     */
    private const CIFRADO = 'correo_clave';

    /**
     * @return array<string, string>
     *
     * Lo de la caché se completa con los valores por omisión antes de
     * devolverlo, y no al revés.
     *
     * El motivo: la caché guarda el arreglo entero y es «para siempre». Un
     * campo agregado a CAMPOS después de que la caché se llenó no estaría
     * en ella, y quien lo leyera se encontraría con una clave que no
     * existe —que es justo lo que pasó al agregar los ajustes de correo—.
     * Rellenando aquí, agregar un ajuste nunca obliga a limpiar la caché.
     *
     * El `array_intersect_key` hace lo simétrico: un campo que se quite de
     * CAMPOS deja de salir aunque siga en la caché o en la base.
     */
    public function todos(): array
    {
        $enCache = Cache::rememberForever(self::CACHE, function (): array {
            $guardados = Setting::pluck('value', 'key')->all();

            return array_map(
                fn ($clave) => (string) ($guardados[$clave] ?? self::CAMPOS[$clave]),
                array_combine(array_keys(self::CAMPOS), array_keys(self::CAMPOS))
            );
        });

        return array_merge(self::CAMPOS, array_intersect_key($enCache, self::CAMPOS));
    }

    public function obtener(string $clave, string $porOmision = ''): string
    {
        $valor = $this->todos()[$clave] ?? '';

        return $valor !== '' ? $valor : $porOmision;
    }

    /** @param  array<string, string|null>  $valores */
    public function guardar(array $valores): void
    {
        foreach ($valores as $clave => $valor) {
            if (! array_key_exists($clave, self::CAMPOS)) {
                continue;
            }

            $valor = (string) $valor;

            /*
             * La contraseña en blanco significa «déjala como está», no
             * «bórrala»: la pantalla nunca la muestra, así que guardar el
             * formulario sin tocarla no debe perderla.
             */
            if ($clave === self::CIFRADO) {
                if ($valor === '') {
                    continue;
                }

                $valor = Crypt::encryptString($valor);
            }

            Setting::updateOrCreate(['key' => $clave], ['value' => $valor]);
        }

        $this->olvidar();
    }

    /**
     * La contraseña del correo, descifrada.
     *
     * No sale por `todos()` ni por `obtener()`: ahí viaja cifrada, y es lo
     * que conviene, porque esos dos los consume la pantalla. Solo la pide
     * ConfiguradorDeCorreo, y solo para armar el transporte.
     *
     * Si no se puede descifrar —típicamente porque cambió el APP_KEY— se
     * devuelve vacío: el correo se apaga solo y el administrador la vuelve
     * a capturar, que es mejor que reventar en medio de un envío.
     */
    public function claveDeCorreo(): string
    {
        $guardada = $this->obtener(self::CIFRADO);

        if ($guardada === '') {
            return '';
        }

        try {
            return Crypt::decryptString($guardada);
        } catch (\Throwable $error) {
            report($error);

            return '';
        }
    }

    public function olvidar(): void
    {
        Cache::forget(self::CACHE);
    }

    /** El nombre con el que se firma un documento cuando el proyecto no dice otra cosa. */
    public function pieDeDocumento(): string
    {
        return $this->obtener('pie_documento', $this->obtener('empresa_nombre'));
    }
}
