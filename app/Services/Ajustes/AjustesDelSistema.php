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
        /*
         * Quién emite: 1 o 2. Cambiarlo cambia de golpe el logo, el nombre,
         * el color y el pie, en el portal y en lo que se entrega.
         */
        'emisor_activo' => '1',

        // Emisor 1
        'emisor1_nombre' => '',
        'emisor1_sitio' => '',
        'emisor1_correo' => '',
        'emisor1_telefono' => '',
        'emisor1_logo' => '',
        'emisor1_color' => '#0B57D0',
        'emisor1_pie' => '',

        // Emisor 2
        'emisor2_nombre' => '',
        'emisor2_sitio' => '',
        'emisor2_correo' => '',
        'emisor2_telefono' => '',
        'emisor2_logo' => '',
        'emisor2_color' => '#0B57D0',
        'emisor2_pie' => '',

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

    /** Los emisores que existen. Dos, porque son dos empresas. */
    public const EMISORES = [1, 2];

    /**
     * Las claves de identidad y su campo dentro del emisor.
     *
     * **Esta tabla es la que evita tocar medio sistema.** El logo, el nombre
     * y el color se leen desde doce sitios —los dos armadores, la barra
     * lateral, la pantalla de acceso, los tres correos, el pie del
     * documento—, y todos piden «empresa_nombre» o «empresa_logo». En vez de
     * cambiarlos uno por uno, esos nombres se conservan como la forma de
     * leer y aquí se traducen al emisor que esté activo.
     *
     * Así, cuál empresa emite es una decisión que vive en un solo método, y
     * quien lea el código de los armadores no tiene que saber que existen
     * dos empresas para entender lo que hace.
     */
    private const IDENTIDAD = [
        'empresa_nombre' => 'nombre',
        'empresa_sitio' => 'sitio',
        'empresa_correo' => 'correo',
        'empresa_telefono' => 'telefono',
        'empresa_logo' => 'logo',
        'empresa_color' => 'color',
        'pie_documento' => 'pie',
    ];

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

        $todos = array_merge(self::CAMPOS, array_intersect_key($enCache, self::CAMPOS));

        /*
         * Y encima, los nombres de identidad resueltos contra el emisor
         * activo: «empresa_nombre», «empresa_logo», «pie_documento»…
         *
         * No son claves guardadas —lo guardado es «emisor1_nombre»—, pero
         * sí lo que medio sistema espera encontrar. «obtener()» y
         * «guardar()» ya traducían esos nombres; faltaba el tercer modo de
         * acceso, el de arreglo, que es como los lee alguna vista. Sin
         * esto, un «$ajustes['empresa_nombre']» perdido por ahí revienta
         * con «Undefined array key», que es exactamente lo que pasó.
         */
        foreach (self::IDENTIDAD as $alias => $campo) {
            $todos[$alias] = $todos[$this->claveDelEmisor($this->emisorActivo($todos), $campo)] ?? '';
        }

        return $todos;
    }

    public function obtener(string $clave, string $porOmision = ''): string
    {
        // Un dato de identidad no se guarda con ese nombre: se resuelve.
        if (isset(self::IDENTIDAD[$clave])) {
            $clave = $this->claveDelEmisor($this->emisorActivo(), self::IDENTIDAD[$clave]);
        }

        $valor = $this->todos()[$clave] ?? '';

        return $valor !== '' ? $valor : $porOmision;
    }

    /** Cuál de las dos empresas emite ahora mismo. */
    public function emisorActivo(?array $todos = null): int
    {
        // El arreglo se recibe cuando lo llama «todos()»: pedírselo otra vez
        // ahí dentro sería una recursión infinita.
        $elegido = (int) (($todos ?? $this->todos())['emisor_activo'] ?? 1);

        // Un valor raro en la base no debe dejar el portal sin identidad.
        return in_array($elegido, self::EMISORES, true) ? $elegido : self::EMISORES[0];
    }

    /**
     * Los dos emisores tal como los pinta y los guarda la pantalla.
     *
     * @return array<int, array<string, string>>
     */
    public function emisores(): array
    {
        $todos = $this->todos();
        $lista = [];

        foreach (self::EMISORES as $numero) {
            foreach (self::IDENTIDAD as $campo) {
                $lista[$numero][$campo] = $todos[$this->claveDelEmisor($numero, $campo)] ?? '';
            }
        }

        return $lista;
    }

    /** Guarda los datos de un emisor, con los nombres cortos de IDENTIDAD. */
    public function guardarEmisor(int $numero, array $datos): void
    {
        if (! in_array($numero, self::EMISORES, true)) {
            return;
        }

        $valores = [];

        foreach (self::IDENTIDAD as $campo) {
            if (array_key_exists($campo, $datos)) {
                $valores[$this->claveDelEmisor($numero, $campo)] = (string) $datos[$campo];
            }
        }

        $this->guardar($valores);
    }

    private function claveDelEmisor(int $numero, string $campo): string
    {
        return "emisor{$numero}_{$campo}";
    }

    /** @param  array<string, string|null>  $valores */
    public function guardar(array $valores): void
    {
        foreach ($valores as $clave => $valor) {
            /*
             * Escribir es simétrico a leer: «empresa_nombre» va al emisor
             * que esté activo. Sin esto, cualquier código que todavía
             * guarde con el nombre viejo no fallaría —se saltaría la clave
             * en silencio— y el dato se perdería sin que nadie se entere,
             * que es la peor forma de romper algo.
             */
            if (isset(self::IDENTIDAD[$clave])) {
                $clave = $this->claveDelEmisor($this->emisorActivo(), self::IDENTIDAD[$clave]);
            }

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
