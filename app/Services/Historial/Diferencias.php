<?php

namespace App\Services\Historial;

/**
 * Compara dos textos línea por línea.
 *
 * Se escribe aquí en vez de traer un paquete: son pocas líneas, no cambia
 * nunca y evita una dependencia más en un sistema que ya se instala en un
 * servidor ajeno.
 *
 * El resultado está pensado para quien redacta, no para quien lee diffs:
 * cada línea viene marcada como igual, agregada o quitada.
 */
class Diferencias
{
    /** Líneas iguales que se muestran alrededor de un cambio. */
    private const CONTEXTO = 2;

    /**
     * @return array<int, array{tipo: string, antes: ?int, ahora: ?int, texto: string}>
     */
    public function entre(?string $antes, ?string $ahora): array
    {
        $viejas = $this->lineas($antes);
        $nuevas = $this->lineas($ahora);

        $comunes = $this->subsecuenciaComun($viejas, $nuevas);

        $resultado = [];
        $i = 0;
        $j = 0;

        foreach ($comunes as $linea) {
            while ($i < count($viejas) && $viejas[$i] !== $linea) {
                $resultado[] = ['tipo' => 'quitada', 'antes' => $i + 1, 'ahora' => null, 'texto' => $viejas[$i]];
                $i++;
            }

            while ($j < count($nuevas) && $nuevas[$j] !== $linea) {
                $resultado[] = ['tipo' => 'agregada', 'antes' => null, 'ahora' => $j + 1, 'texto' => $nuevas[$j]];
                $j++;
            }

            $resultado[] = ['tipo' => 'igual', 'antes' => $i + 1, 'ahora' => $j + 1, 'texto' => $linea];
            $i++;
            $j++;
        }

        while ($i < count($viejas)) {
            $resultado[] = ['tipo' => 'quitada', 'antes' => $i + 1, 'ahora' => null, 'texto' => $viejas[$i]];
            $i++;
        }

        while ($j < count($nuevas)) {
            $resultado[] = ['tipo' => 'agregada', 'antes' => null, 'ahora' => $j + 1, 'texto' => $nuevas[$j]];
            $j++;
        }

        return $resultado;
    }

    /**
     * Lo mismo, pero sin las partes que no cambiaron.
     *
     * Un documento de cincuenta líneas donde se tocó una no debe obligar a
     * recorrerlo entero para encontrarla.
     *
     * @return array<int, array{tipo: string, antes: ?int, ahora: ?int, texto: string}>
     */
    public function resumidas(?string $antes, ?string $ahora): array
    {
        $todas = $this->entre($antes, $ahora);
        $interesa = [];

        foreach ($todas as $posicion => $linea) {
            if ($linea['tipo'] === 'igual') {
                continue;
            }

            for ($k = $posicion - self::CONTEXTO; $k <= $posicion + self::CONTEXTO; $k++) {
                if (isset($todas[$k])) {
                    $interesa[$k] = true;
                }
            }
        }

        if (! $interesa) {
            return [];
        }

        ksort($interesa);

        $resumen = [];
        $anterior = null;

        foreach (array_keys($interesa) as $posicion) {
            // Un salto entre bloques se marca para que no parezca texto corrido.
            if ($anterior !== null && $posicion > $anterior + 1) {
                $resumen[] = ['tipo' => 'salto', 'antes' => null, 'ahora' => null, 'texto' => '…'];
            }

            $resumen[] = $todas[$posicion];
            $anterior = $posicion;
        }

        return $resumen;
    }

    /** @return array{agregadas: int, quitadas: int} */
    public function resumen(?string $antes, ?string $ahora): array
    {
        $cuenta = ['agregadas' => 0, 'quitadas' => 0];

        foreach ($this->entre($antes, $ahora) as $linea) {
            if ($linea['tipo'] === 'agregada') {
                $cuenta['agregadas']++;
            } elseif ($linea['tipo'] === 'quitada') {
                $cuenta['quitadas']++;
            }
        }

        return $cuenta;
    }

    /** @return array<int, string> */
    private function lineas(?string $texto): array
    {
        $texto = str_replace(["\r\n", "\r"], "\n", (string) $texto);

        return $texto === '' ? [] : explode("\n", $texto);
    }

    /**
     * Subsecuencia común más larga: las líneas que sobreviven al cambio, en
     * orden. Lo que queda fuera es lo que se agregó o se quitó.
     *
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     * @return array<int, string>
     */
    private function subsecuenciaComun(array $a, array $b): array
    {
        $n = count($a);
        $m = count($b);

        if ($n === 0 || $m === 0) {
            return [];
        }

        // Tabla de longitudes; con textos de este tamaño es de sobra.
        $tabla = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));

        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $tabla[$i][$j] = $a[$i] === $b[$j]
                    ? $tabla[$i + 1][$j + 1] + 1
                    : max($tabla[$i + 1][$j], $tabla[$i][$j + 1]);
            }
        }

        $comunes = [];
        $i = 0;
        $j = 0;

        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $comunes[] = $a[$i];
                $i++;
                $j++;
            } elseif ($tabla[$i + 1][$j] >= $tabla[$i][$j + 1]) {
                $i++;
            } else {
                $j++;
            }
        }

        return $comunes;
    }
}
