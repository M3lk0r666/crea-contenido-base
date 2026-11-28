<?php

namespace App\Services\Variables;

use App\Models\Project;

/**
 * Datos que cambian de un documento a otro pero no el procedimiento: la sede,
 * el rango de extensiones, el nombre del responsable.
 *
 * Se escriben en el contenido como {{sede}} y se capturan una vez por
 * proyecto. Así la misma guía sirve para otra sede cambiando una lista corta,
 * en vez de buscar y reemplazar en cincuenta páginas.
 */
class VariablesDelProyecto
{
    /** Lo que se reconoce como variable: {{nombre}} o {{ nombre }}. */
    private const PATRON = '/\{\{\s*([a-zA-Z0-9_.-]+)\s*\}\}/';

    /** @return array<string, string> */
    public function de(Project $project): array
    {
        $variables = $project->settings['variables'] ?? [];

        if (! is_array($variables)) {
            return [];
        }

        $limpias = [];

        foreach ($variables as $nombre => $valor) {
            $nombre = $this->normalizar((string) $nombre);

            if ($nombre !== '') {
                $limpias[$nombre] = (string) $valor;
            }
        }

        return $limpias;
    }

    /**
     * Cambia las variables por su valor.
     *
     * Las que no tengan valor se dejan tal cual: así se ven en la vista previa
     * y el revisor las encuentra, en vez de desaparecer sin avisar.
     *
     * @param  array<string, string>  $valores
     */
    public function aplicar(?string $texto, array $valores): string
    {
        $texto = (string) $texto;

        if ($texto === '' || ! str_contains($texto, '{{')) {
            return $texto;
        }

        return (string) preg_replace_callback(
            self::PATRON,
            function (array $coincidencia) use ($valores): string {
                $nombre = $this->normalizar($coincidencia[1]);

                return array_key_exists($nombre, $valores) && $valores[$nombre] !== ''
                    ? $valores[$nombre]
                    : $coincidencia[0];
            },
            $texto
        );
    }

    /**
     * Variables usadas en un texto que no tienen valor.
     *
     * @param  array<string, string>  $valores
     * @return array<int, string>
     */
    public function faltantes(?string $texto, array $valores): array
    {
        preg_match_all(self::PATRON, (string) $texto, $coincidencias);

        $sinValor = [];

        foreach ($coincidencias[1] ?? [] as $nombre) {
            $nombre = $this->normalizar($nombre);

            if (! array_key_exists($nombre, $valores) || $valores[$nombre] === '') {
                $sinValor[] = $nombre;
            }
        }

        return array_values(array_unique($sinValor));
    }

    /**
     * Las variables que usa un proyecto en todo su contenido, con su valor
     * actual. Sirve para proponerlas al capturar y al duplicar.
     *
     * @return array<string, string>
     */
    public function usadasEn(Project $project): array
    {
        $valores = $this->de($project);
        $usadas = [];

        $textos = $project->pages()
            ->get(['pages.title', 'pages.summary', 'pages.portal_path', 'pages.body_md'])
            ->flatMap(fn ($pagina) => [$pagina->title, $pagina->summary, $pagina->portal_path, $pagina->body_md])
            ->push($project->subtitle)
            ->filter();

        foreach ($textos as $texto) {
            preg_match_all(self::PATRON, (string) $texto, $coincidencias);

            foreach ($coincidencias[1] ?? [] as $nombre) {
                $nombre = $this->normalizar($nombre);
                $usadas[$nombre] = $valores[$nombre] ?? '';
            }
        }

        ksort($usadas);

        return $usadas;
    }

    /** Mayúsculas, acentos y espacios no deben partir una variable en dos. */
    public function normalizar(string $nombre): string
    {
        return mb_strtolower(trim($nombre));
    }
}
