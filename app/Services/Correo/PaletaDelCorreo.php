<?php

namespace App\Services\Correo;

use App\Services\Ajustes\AjustesDelSistema;

/**
 * Los colores con los que se pintan los correos.
 *
 * Todos salen de uno solo —el color de marca de Configuración—, porque pedir
 * cinco colores para un correo sería pedirle a alguien que haga de
 * diseñador. De ese se derivan la banda, el tinte del aviso y el color de
 * los títulos.
 *
 * **El color del texto sobre la banda se calcula, no se fija.** Si alguien
 * elige un amarillo, el blanco sobre amarillo no se lee; aquí se mide la
 * luminancia y se pone tinta oscura. Vale la pena porque el campo es libre y
 * nadie va a revisar el contraste antes de guardar.
 */
class PaletaDelCorreo
{
    /** Si no hay nada guardado o lo guardado no es un color. */
    public const PREDETERMINADO = '#0B57D0';

    public const TINTA = '#1F2933';

    public const TINTA_SUAVE = '#5B6570';

    public const LINEA = '#E3E8EF';

    public const PAPEL = '#FFFFFF';

    public const FONDO = '#F1F3F6';

    public function __construct(private readonly AjustesDelSistema $ajustes) {}

    /** El color de marca, siempre como #RRGGBB. */
    public function marca(): string
    {
        $color = trim((string) $this->ajustes->obtener('empresa_color', self::PREDETERMINADO));

        return $this->valido($color) ? strtoupper($color) : self::PREDETERMINADO;
    }

    /** El fondo del aviso: la marca casi disuelta en blanco. */
    public function tinte(): string
    {
        return $this->mezclarConBlanco($this->marca(), 0.92);
    }

    /** Una versión más oscura, para el texto sobre el tinte. */
    public function marcaOscura(): string
    {
        return $this->mezclarConNegro($this->marca(), 0.25);
    }

    /** Blanco o tinta, según lo que se lea sobre la banda. */
    public function textoSobreMarca(): string
    {
        return $this->luminancia($this->marca()) > 0.55 ? self::TINTA : '#FFFFFF';
    }

    public function esValido(string $color): bool
    {
        return $this->valido($color);
    }

    private function valido(string $color): bool
    {
        return (bool) preg_match('/^#[0-9A-Fa-f]{6}$/', $color);
    }

    /** @return array{0:int,1:int,2:int} */
    private function canales(string $hex): array
    {
        return [
            (int) hexdec(substr($hex, 1, 2)),
            (int) hexdec(substr($hex, 3, 2)),
            (int) hexdec(substr($hex, 5, 2)),
        ];
    }

    private function mezclarConBlanco(string $hex, float $proporcion): string
    {
        [$r, $v, $a] = $this->canales($hex);

        return sprintf(
            '#%02X%02X%02X',
            (int) round($r + (255 - $r) * $proporcion),
            (int) round($v + (255 - $v) * $proporcion),
            (int) round($a + (255 - $a) * $proporcion),
        );
    }

    private function mezclarConNegro(string $hex, float $proporcion): string
    {
        [$r, $v, $a] = $this->canales($hex);

        return sprintf(
            '#%02X%02X%02X',
            (int) round($r * (1 - $proporcion)),
            (int) round($v * (1 - $proporcion)),
            (int) round($a * (1 - $proporcion)),
        );
    }

    /** Luminancia relativa (WCAG), de 0 negro a 1 blanco. */
    private function luminancia(string $hex): float
    {
        $lineal = array_map(function (int $canal): float {
            $c = $canal / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        }, $this->canales($hex));

        return 0.2126 * $lineal[0] + 0.7152 * $lineal[1] + 0.0722 * $lineal[2];
    }

    /** @return array<string, string> lo que necesitan las vistas del correo */
    public function paraLaVista(): array
    {
        return [
            'marca' => $this->marca(),
            'marcaOscura' => $this->marcaOscura(),
            'tinte' => $this->tinte(),
            'sobreMarca' => $this->textoSobreMarca(),
            'tinta' => self::TINTA,
            'tintaSuave' => self::TINTA_SUAVE,
            'linea' => self::LINEA,
            'papel' => self::PAPEL,
            'fondo' => self::FONDO,
        ];
    }
}
