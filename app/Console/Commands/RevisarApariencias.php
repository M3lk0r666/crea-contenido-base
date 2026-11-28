<?php

namespace App\Console\Commands;

use App\Models\Project;
use App\Services\Estilo\CatalogoDeEstilos;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Con qué estilo y qué colores sale hoy cada documento.
 *
 * Existe para una cosa concreta: poder correrlo **antes y después** de una
 * migración que toque la apariencia y comprobar que las columnas salen
 * idénticas. Si cambian, la migración movió algo que no debía, y eso se nota
 * antes de que un cliente reciba un documento distinto.
 */
class RevisarApariencias extends Command
{
    protected $signature = 'contenido:revisar-apariencias';

    protected $description = 'Enseña con qué estilo y colores sale hoy cada documento';

    public function handle(): int
    {
        $catalogo = app(CatalogoDeEstilos::class);

        $this->components->info('Documentos');
        $this->table(
            ['#', 'Documento', 'Cliente', 'Estilo', 'Colores', 'Tipografía'],
            Project::with('client')->orderBy('id')->get()->map(function (Project $proyecto) use ($catalogo) {
                $estilo = $catalogo->resolver($proyecto->estiloEfectivo());

                return [
                    $proyecto->id,
                    Str::limit($proyecto->name, 28),
                    Str::limit($proyecto->client?->name ?? '—', 18),
                    $estilo->id,
                    $this->coloresDe($estilo),
                    $proyecto->tipografiaEfectiva() ?: ($estilo->tipografia() ?? 'la del estilo'),
                ];
            })->all(),
        );

        $this->newLine();
        $this->components->warn(
            'Compara estas columnas antes y después de migrar: tienen que salir iguales.'
        );

        return self::SUCCESS;
    }

    private function coloresDe(\App\Services\Estilo\Estilo $estilo): string
    {
        $colores = array_values($estilo->paleta());

        foreach ($estilo->coloresExtra() as $id => $datos) {
            $colores[] = $id.'='.$datos['omision'];
        }

        return implode(' ', $colores);
    }
}
