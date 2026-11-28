<?php

namespace App\Services\Markdown;

use Illuminate\Support\Str;

/**
 * Los tipos de nota que entiende el sistema.
 *
 * Es la única lista: la usa el renderizador para clasificar las citas, el
 * editor para ofrecerlas y cada estilo para darles forma. El tipo viaja con
 * el contenido —«advertencia» es «advertencia» en cualquier estilo—, así que
 * esta lista es un compromiso: quitar un tipo obliga a tocar contenido ya
 * escrito. Agregar uno nuevo, en cambio, no rompe nada.
 *
 * Las palabras de «alias» existen por lo que ya está escrito: «Importante:»
 * y «Atención:» se escribieron durante meses y siguen valiendo.
 *
 * Se comparan contra el principio del texto completo de la cita, así que hay
 * que mantenerlas cortas y poco comunes: un alias como «verificar» convertiría
 * en Comprobación cualquier cita que empiece con esa palabra.
 */
class TiposDeNota
{
    /**
     * @var array<string, array{etiqueta: string, alias: array<int, string>, ayuda: string, icono: string}>
     */
    public const TIPOS = [
        'consejo' => [
            'etiqueta' => 'Consejo',
            'alias' => ['consejo', 'tip', 'sugerencia'],
            'ayuda' => 'Un atajo o una buena práctica. No es obligatorio seguirlo.',
            'icono' => 'ri-lightbulb-line',
        ],
        'recuerda' => [
            'etiqueta' => 'Recuerda',
            'alias' => ['recuerda', 'recordatorio'],
            'ayuda' => 'Algo que ya se dijo antes y conviene tener presente aquí.',
            'icono' => 'ri-bookmark-line',
        ],
        'advertencia' => [
            'etiqueta' => 'Advertencia',
            'alias' => ['advertencia', 'importante', 'atencion', 'cuidado'],
            'ayuda' => 'Si se hace mal, algo se rompe o se pierde. Es lo más fuerte.',
            'icono' => 'ri-error-warning-line',
        ],
        'tecnico' => [
            'etiqueta' => 'Detalle técnico',
            'alias' => ['detalle tecnico', 'detalle', 'tecnico', 'nota tecnica'],
            'ayuda' => 'Para quien quiera el fondo del asunto. Se puede saltar.',
            'icono' => 'ri-tools-line',
        ],
        'pendiente' => [
            'etiqueta' => 'Pendiente',
            'alias' => ['pendiente', 'por confirmar', 'falta'],
            'ayuda' => 'Queda por confirmar o por escribir. Sale en el documento.',
            'icono' => 'ri-draft-line',
        ],
        'comprobacion' => [
            'etiqueta' => 'Comprobación',
            'alias' => ['comprobacion', 'comprueba'],
            'ayuda' => 'Cómo saber que lo anterior salió bien. Se hace, no solo se lee.',
            'icono' => 'ri-checkbox-circle-line',
        ],
        'profundizar' => [
            'etiqueta' => 'Para profundizar',
            'alias' => ['para profundizar', 'profundizar'],
            'ayuda' => 'Lecturas o contexto adicional para quien quiera ir más lejos.',
            'icono' => 'ri-book-open-line',
        ],
        'paso-importante' => [
            'etiqueta' => 'Paso importante',
            'alias' => ['paso importante', 'paso clave'],
            'ayuda' => 'El paso del que depende el resto. Si falla, lo que sigue no sirve.',
            'icono' => 'ri-flag-line',
        ],
    ];

    /** El que se usa cuando la cita no empieza con ninguna palabra conocida. */
    public const INFORMATIVA = 'info';

    /**
     * Clasifica una cita por cómo empieza.
     *
     * Se compara sin acentos ni mayúsculas, porque nadie escribe igual dos
     * veces y el tipo de nota no debería depender de una tilde.
     */
    public static function desdeElTexto(string $texto): string
    {
        $limpio = Str::lower(Str::ascii(trim($texto)));

        foreach (self::TIPOS as $id => $tipo) {
            foreach ($tipo['alias'] as $palabra) {
                if (str_starts_with($limpio, Str::ascii($palabra))) {
                    return $id;
                }
            }
        }

        return self::INFORMATIVA;
    }

    public static function etiqueta(string $id): string
    {
        return self::TIPOS[$id]['etiqueta'] ?? 'Nota';
    }

    /** Lo que se inserta en el editor al elegir un tipo. */
    public static function markdown(string $id): string
    {
        return "\n> **".self::etiqueta($id).":** ";
    }

    /**
     * Para el selector del editor.
     *
     * @return array<int, array{id: string, etiqueta: string, ayuda: string, icono: string, markdown: string}>
     */
    public static function paraElEditor(): array
    {
        $opciones = [];

        foreach (self::TIPOS as $id => $tipo) {
            $opciones[] = [
                'id' => $id,
                'etiqueta' => $tipo['etiqueta'],
                'ayuda' => $tipo['ayuda'],
                'icono' => $tipo['icono'],
                'markdown' => self::markdown($id),
            ];
        }

        return $opciones;
    }
}
