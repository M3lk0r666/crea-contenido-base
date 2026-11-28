<?php

namespace App\Services\Import\Word;

/**
 * Decide qué es sección y qué es página.
 *
 * Vive aparte del validador y del convertidor a propósito: los dos tienen
 * que ver exactamente el mismo árbol. Si cada uno lo calculara por su lado,
 * el comando de validar enseñaría una estructura y el de convertir escribiría
 * otra, que es la clase de desfase más difícil de notar.
 */
class EstructuraDeWord
{
    /**
     * @param  array<int, BloqueDeWord>  $bloques
     * @return array<int, array{nombre: string, paginas: array<int, array{titulo: string, bloques: array<int, BloqueDeWord>}>}>
     */
    public function armar(array $bloques, string $tituloDocumento): array
    {
        $conTexto = array_values(array_filter(
            $bloques,
            fn (BloqueDeWord $b) => $b->tipo === 'titulo' && $b->texto !== '',
        ));

        $dosNiveles = $this->usaDosNiveles($conTexto);

        $secciones = [];
        $seccion = null;
        $pagina = null;

        $cerrarPagina = function () use (&$seccion, &$pagina) {
            if ($pagina !== null && $seccion !== null) {
                $seccion['paginas'][] = $pagina;
                $pagina = null;
            }
        };

        $cerrarSeccion = function () use (&$secciones, &$seccion, $cerrarPagina) {
            $cerrarPagina();

            if ($seccion !== null) {
                $secciones[] = $seccion;
                $seccion = null;
            }
        };

        foreach ($bloques as $bloque) {
            if ($bloque->tipo === 'titulo-documento') {
                continue;
            }

            if ($bloque->tipo === 'titulo' && $bloque->texto !== '') {
                if ($dosNiveles && $bloque->nivel === 1) {
                    $cerrarSeccion();
                    $seccion = ['nombre' => $bloque->texto, 'paginas' => []];

                    continue;
                }

                if (($dosNiveles && $bloque->nivel === 2) || (! $dosNiveles && $bloque->nivel === 1)) {
                    $cerrarPagina();
                    $seccion ??= ['nombre' => $tituloDocumento, 'paginas' => []];
                    $pagina = ['titulo' => $bloque->texto, 'bloques' => []];

                    continue;
                }

                // Nivel más profundo: un apartado dentro de la página.
                if ($pagina !== null) {
                    $pagina['bloques'][] = $bloque;
                }

                continue;
            }

            if ($pagina !== null) {
                $pagina['bloques'][] = $bloque;
            }
        }

        $cerrarSeccion();

        return $secciones;
    }

    /**
     * Si conviene tratar el documento como secciones con páginas dentro.
     *
     * No basta con que existan los dos niveles: la Guía de OneDrive tiene
     * cinco Título 1 y un solo Título 2, así que daba cinco secciones de las
     * cuales cuatro quedaban sin una página y con su contenido tirado. Se usan
     * dos niveles solo si al menos la mitad de los Título 1 traen un Título 2
     * dentro; si no, los Título 1 son las páginas.
     *
     * @param  array<int, BloqueDeWord>  $titulos
     */
    public function usaDosNiveles(array $titulos): bool
    {
        $primerNivel = 0;
        $conHijos = 0;
        $abierto = false;

        foreach ($titulos as $titulo) {
            if ($titulo->nivel === 1) {
                $primerNivel++;
                $abierto = true;

                continue;
            }

            if ($titulo->nivel === 2 && $abierto) {
                $conHijos++;
                $abierto = false;
            }
        }

        return $primerNivel > 0 && $conHijos * 2 >= $primerNivel;
    }
}
