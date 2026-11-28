<?php

namespace App\Console\Commands;

use App\Services\Import\Word\Hallazgo;
use App\Services\Import\Word\ValidadorDeWord;
use Illuminate\Console\Command;
use Throwable;

/**
 * Revisa un .docx antes de importarlo.
 *
 * Se corre tantas veces como haga falta: no toca la base ni el archivo. La
 * idea es ver el árbol que saldría, corregir el Word y volver a correrlo.
 */
class ValidarWord extends Command
{
    protected $signature = 'contenido:validar-word
        {archivo : Ruta del .docx a revisar}
        {--arbol : Muestra solo el árbol de secciones y páginas}';

    protected $description = 'Revisa si un documento de Word cumple el mínimo para importarse, y muestra la estructura que produciría.';

    public function handle(ValidadorDeWord $validador): int
    {
        $archivo = (string) $this->argument('archivo');

        try {
            $revision = $validador->revisar($archivo);
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->line('  <options=bold>'.$revision->titulo.'</>'
            .($revision->tituloPropio ? '' : ' <fg=gray>(del nombre del archivo)</>'));

        $this->mostrarArbol($revision->arbol);

        if (! $this->option('arbol')) {
            $this->mostrarHallazgos($revision);
        }

        $img = $revision->imagenes;
        $this->newLine();
        $this->line("  <fg=gray>Capturas: {$img['aprovechables']} aprovechables de {$img['distintas']} distintas"
            ." ({$img['total']} en el archivo; el resto se repiten o no son imágenes).</>");

        $this->newLine();

        if (! $revision->sirve()) {
            $this->line('  <fg=red;options=bold>Todavía no se puede importar.</> Corrige lo marcado como ERROR y vuelve a correrlo.');
            $this->newLine();

            return self::FAILURE;
        }

        $this->line('  <fg=green;options=bold>Listo para convertir.</> '
            .count($revision->arbol).' secciones, '.$revision->totalDePaginas().' páginas.');
        $this->newLine();

        return self::SUCCESS;
    }

    /** @param  array<int, array{nombre: string, paginas: array<int, array<string, mixed>>}>  $arbol */
    private function mostrarArbol(array $arbol): void
    {
        $this->newLine();

        if (! $arbol) {
            $this->line('  <fg=yellow>No se pudo armar ninguna sección.</>');

            return;
        }

        foreach ($arbol as $seccion) {
            $this->line('  <fg=cyan;options=bold>'.$seccion['nombre'].'</>');

            if (! $seccion['paginas']) {
                $this->line('    <fg=yellow>· sin páginas dentro</>');

                continue;
            }

            foreach ($seccion['paginas'] as $pagina) {
                $partes = [];

                foreach ([
                    'parrafos' => 'párrafos', 'pasos' => 'pasos',
                    'notas' => 'notas', 'capturas' => 'capturas', 'tablas' => 'tablas',
                ] as $clave => $etiqueta) {
                    if ($pagina[$clave] > 0) {
                        $partes[] = $pagina[$clave].' '.$etiqueta;
                    }
                }

                $this->line('    · '.$pagina['titulo']
                    .'  <fg=gray>'.($partes ? implode(', ', $partes) : 'vacía').'</>');
            }
        }
    }

    private function mostrarHallazgos(\App\Services\Import\Word\RevisionDelDocumento $revision): void
    {
        foreach ([
            'error' => ['ERROR', 'red'],
            'aviso' => ['AVISO', 'yellow'],
            'sugerencia' => ['MEJORA', 'gray'],
        ] as $nivel => [$etiqueta, $color]) {
            $hallazgos = $revision->deNivel($nivel);

            if (! $hallazgos) {
                continue;
            }

            $this->newLine();

            foreach ($hallazgos as $h) {
                $this->line("  <fg={$color};options=bold>{$etiqueta}</>  ".$h->mensaje);

                /*
                 * La ubicación va en su propio renglón: sin ella, «hay 2
                 * títulos vacíos» obliga a recorrer el documento entero.
                 */
                $pistas = array_filter([
                    $h->ubicacion(),
                    $h->donde === null
                        ? null
                        : (str_contains($h->donde, '«') ? $h->donde : '«'.$h->donde.'»'),
                ]);

                if ($pistas) {
                    $this->line('         <fg=gray>'.implode('  ·  ', $pistas).'</>');
                }
            }
        }
    }
}
