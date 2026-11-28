<?php

namespace App\Services\Etiquetas;

use App\Models\Page;
use App\Models\Project;
use Illuminate\Support\Str;

/**
 * Las etiquetas con las que se busca dentro del documento.
 *
 * Viven como texto en cada página; no hay tabla aparte. Lo que falta no es
 * una estructura nueva, sino poder verlas juntas: así se descubre que existen
 * «área común», «areas comunes» y «común» para lo mismo, y se unifican.
 */
class EtiquetasDelProyecto
{
    /**
     * Cada etiqueta del proyecto con cuántas páginas la usan.
     *
     * @return array<int, array{etiqueta: string, paginas: int}>
     */
    public function resumen(Project $project): array
    {
        $cuenta = [];

        foreach ($this->paginas($project) as $pagina) {
            foreach (array_unique($pagina->etiquetas()) as $etiqueta) {
                $clave = $this->normalizar($etiqueta);
                $cuenta[$clave] ??= ['paginas' => 0, 'variantes' => []];
                $cuenta[$clave]['paginas']++;
                $cuenta[$clave]['variantes'][$etiqueta] = ($cuenta[$clave]['variantes'][$etiqueta] ?? 0) + 1;
            }
        }

        $resumen = [];

        foreach ($cuenta as $fila) {
            $resumen[] = [
                'etiqueta' => $this->formaDominante($fila['variantes']),
                'paginas' => $fila['paginas'],
            ];
        }

        usort($resumen, fn ($a, $b) => [$b['paginas'], $a['etiqueta']] <=> [$a['paginas'], $b['etiqueta']]);

        return $resumen;
    }

    /**
     * Etiquetas parecidas a una dada, para no inventar variantes de la misma
     * palabra al capturar.
     *
     * @return array<int, string>
     */
    public function sugerencias(Project $project, string $escrito, int $limite = 8): array
    {
        $escrito = $this->normalizar($escrito);

        if ($escrito === '') {
            return array_slice(array_column($this->resumen($project), 'etiqueta'), 0, $limite);
        }

        return collect($this->resumen($project))
            ->filter(fn (array $fila) => str_contains($this->normalizar($fila['etiqueta']), $escrito))
            ->take($limite)
            ->pluck('etiqueta')
            ->all();
    }

    /**
     * Cambia una etiqueta en todas las páginas del proyecto.
     *
     * Con el nombre nuevo vacío, la quita. Devuelve cuántas páginas cambiaron.
     */
    public function renombrar(Project $project, string $actual, string $nueva): int
    {
        $actual = $this->normalizar($actual);
        $nueva = trim($nueva);
        $cambiadas = 0;

        foreach ($this->paginas($project) as $pagina) {
            $etiquetas = $pagina->etiquetas();
            $resultado = [];
            $toco = false;

            foreach ($etiquetas as $etiqueta) {
                if ($this->normalizar($etiqueta) !== $actual) {
                    $resultado[] = $etiqueta;

                    continue;
                }

                $toco = true;

                if ($nueva !== '') {
                    $resultado[] = $nueva;
                }
            }

            if (! $toco) {
                continue;
            }

            // Al renombrar hacia una que ya existía, no debe quedar repetida.
            $limpias = [];

            foreach ($resultado as $etiqueta) {
                $limpias[$this->normalizar($etiqueta)] = $etiqueta;
            }

            $pagina->update(['tags' => implode(', ', array_values($limpias))]);
            $cambiadas++;
        }

        return $cambiadas;
    }

    /**
     * Cuando la misma etiqueta está escrita de varias formas, se muestra la
     * más usada; en empate, la primera por orden alfabético, para que la
     * pantalla no cambie de una recarga a otra.
     *
     * @param  array<string, int>  $variantes
     */
    private function formaDominante(array $variantes): string
    {
        $nombres = array_keys($variantes);
        sort($nombres);

        $mejor = $nombres[0];

        foreach ($nombres as $nombre) {
            if ($variantes[$nombre] > $variantes[$mejor]) {
                $mejor = $nombre;
            }
        }

        return $mejor;
    }

    /** Sin acentos, minúsculas: «Área común» y «area comun» son la misma. */
    public function normalizar(string $etiqueta): string
    {
        return Str::lower(Str::ascii(trim($etiqueta)));
    }

    /** @return \Illuminate\Support\Collection<int, Page> */
    private function paginas(Project $project)
    {
        return $project->pages()->get(['pages.id', 'pages.section_id', 'pages.title', 'pages.slug', 'pages.tags']);
    }
}
