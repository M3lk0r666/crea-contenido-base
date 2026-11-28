<?php

namespace App\Services\Estilo;

/**
 * Las variables CSS con las que se pinta el documento.
 *
 * Antes salían del tema del cliente. Ya no: el entregable es un producto de
 * la casa y cada estilo trae su paleta cerrada, igual que una colección de
 * una editorial. Lo único que queda elegible es la tipografía, y solo en los
 * estilos que no traen la suya incrustada.
 *
 * Los tonos suaves se calculan aquí —mezclando con blanco— en vez de pedirle
 * a nadie que elija ocho colores que combinen. El `:root` de cada estilo trae
 * los mismos valores escritos, para que la hoja se sostenga sola si se abre
 * fuera del sistema; una prueba compara las dos fuentes.
 */
class VariablesDelEstilo
{
    /** Pilas del sistema: el documento se abre sin red, no descarga fuentes. */
    public const TIPOGRAFIAS = [
        'sistema' => [
            'etiqueta' => 'Del sistema (sans)',
            'pila' => 'ui-sans-serif, system-ui, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif',
        ],
        'serif' => [
            'etiqueta' => 'Con serifa',
            'pila' => 'ui-serif, Georgia, Cambria, "Times New Roman", serif',
        ],
        'estrecha' => [
            'etiqueta' => 'Estrecha (cabe más texto)',
            'pila' => '"Segoe UI Semilight", "Helvetica Neue", "Liberation Sans Narrow", Arial, sans-serif',
        ],
    ];

    /**
     * El bloque que se incrusta después de las hojas del estilo.
     *
     * Devuelve cadena vacía si no hay nada que decir: un estilo con sus
     * fuentes propias y su paleta en el CSS no necesita que se le repita.
     */
    public function css(?Estilo $estilo, ?string $tipografia = null): string
    {
        $variables = $this->variables($estilo, $tipografia);

        if ($variables === []) {
            return '';
        }

        $lineas = [];

        foreach ($variables as $nombre => $valor) {
            $lineas[] = "    {$nombre}: {$valor};";
        }

        return ":root {\n".implode("\n", $lineas)."\n}";
    }

    /**
     * @return array<string, string>
     */
    public function variables(?Estilo $estilo, ?string $tipografia = null): array
    {
        if (! $estilo) {
            return [];
        }

        $paleta = $estilo->paleta();

        $variables = [
            '--primario' => $paleta['primario'],
            '--primario-suave' => self::aclarar($paleta['primario'], 0.92),
            '--primario-tenue' => self::aclarar($paleta['primario'], 0.96),
            '--secundario' => $paleta['secundario'],
            '--secundario-suave' => self::aclarar($paleta['secundario'], 0.9),
            '--acento' => $paleta['acento'],
            '--acento-suave' => self::aclarar($paleta['acento'], 0.92),
            // El fondo de la página lleva un dejo del color principal.
            '--fondo' => self::aclarar($paleta['primario'], 0.975),
        ];

        foreach ($estilo->coloresExtra() as $id => $datos) {
            $variables["--{$id}"] = $datos['omision'];
            $variables["--{$id}-suave"] = self::aclarar($datos['omision'], 0.9);
        }

        // Solo se emite si el estilo la mira: los que traen sus fuentes
        // incrustadas pintan con un token propio y esto no los tocaría.
        if ($estilo->usaLaTipografiaDelTema()) {
            $variables['--tipografia'] = self::pila($tipografia ?: $estilo->tipografia());
        }

        return $variables;
    }

    /** La pila de fuentes de ese identificador, o la del sistema. */
    public static function pila(?string $tipografia): string
    {
        return self::TIPOGRAFIAS[$tipografia]['pila'] ?? self::TIPOGRAFIAS['sistema']['pila'];
    }

    public static function existe(?string $tipografia): bool
    {
        return $tipografia !== null && isset(self::TIPOGRAFIAS[$tipografia]);
    }

    /** Mezcla el color con blanco. $cantidad 0.92 = 92% blanco. */
    public static function aclarar(string $hex, float $cantidad): string
    {
        [$r, $g, $b] = self::componentes($hex);

        $mezcla = fn (int $c) => (int) round($c + (255 - $c) * $cantidad);

        return sprintf('#%02X%02X%02X', $mezcla($r), $mezcla($g), $mezcla($b));
    }

    /** @return array{int, int, int} */
    public static function componentes(string $hex): array
    {
        $hex = ltrim(trim($hex), '#');

        if (strlen($hex) === 3) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        if (! preg_match('/^[0-9a-fA-F]{6}$/', $hex)) {
            return [255, 127, 0]; // el naranja de la casa ante un valor inservible
        }

        return [
            (int) hexdec(substr($hex, 0, 2)),
            (int) hexdec(substr($hex, 2, 2)),
            (int) hexdec(substr($hex, 4, 2)),
        ];
    }
}
