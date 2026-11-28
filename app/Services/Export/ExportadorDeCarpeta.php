<?php

namespace App\Services\Export;

use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * El contenido del documento como carpeta de archivos de texto.
 *
 * Para cuando el cliente pide el fuente, o para no quedar atrapado: una
 * carpeta de .md con sus imágenes la abre cualquiera, en cualquier máquina,
 * sin este sistema ni ninguna base de datos.
 *
 * Produce exactamente el formato que lee `ImportadorDeCarpeta`, para que
 * exportar y volver a importar devuelva el mismo documento. Esa ida y vuelta
 * está probada: es lo que impide que los dos lados se desincronicen.
 */
class ExportadorDeCarpeta
{
    /** Devuelve la ruta del ZIP dentro del disco «builds». */
    public function aZip(Project $project, string $rutaDestino, bool $incluirBorradores = true): string
    {
        $temporal = tempnam(sys_get_temp_dir(), 'export');

        if ($temporal === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de la exportación.');
        }

        $zip = new ZipArchive;

        if ($zip->open($temporal, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($temporal);

            throw new RuntimeException('No se pudo armar el ZIP de la exportación.');
        }

        $zip->addFromString('guia.txt', $this->guia($project));
        $zip->addFromString('LEEME.txt', $this->instrucciones($project));

        foreach ($project->sections()->with(['categories', 'pages.category', 'featuredPages'])->get() as $seccion) {
            $carpeta = 'contenido/'.$seccion->slug;

            $zip->addFromString($carpeta.'/_plataforma.txt', $this->plataforma($seccion));

            $posicion = 0;

            foreach ($this->paginasDe($seccion, $incluirBorradores) as $pagina) {
                $posicion += 10;
                $numero = str_pad((string) $posicion, 3, '0', STR_PAD_LEFT);

                $zip->addFromString(
                    $carpeta.'/'.$numero.'-'.$pagina->slug.'.md',
                    $this->pagina($pagina)
                );
            }
        }

        foreach (Media::where('project_id', $project->id)->get() as $medio) {
            if (Storage::disk('public')->exists($medio->disk_path)) {
                $zip->addFromString($medio->path, $medio->contenido());
            }
        }

        $zip->close();

        Storage::disk('builds')->put($rutaDestino, (string) file_get_contents($temporal));

        @unlink($temporal);

        return $rutaDestino;
    }

    /** @return \Illuminate\Support\Collection<int, Page> */
    private function paginasDe($seccion, bool $incluirBorradores)
    {
        return $seccion->pages
            ->filter(fn (Page $p) => $incluirBorradores || ! $p->esBorrador())
            ->sortBy('position')
            ->values();
    }

    private function guia(Project $project): string
    {
        $secciones = $project->sections()->orderBy('position')->pluck('slug')->implode(', ');

        return $this->claves([
            'titulo' => $project->name,
            'subtitulo' => $project->subtitle,
            'version' => $project->version,
            'archivo_salida' => $project->output_filename,
            'pie' => $project->settings['pie'] ?? null,
            'plataformas' => $secciones,
        ]);
    }

    private function plataforma($seccion): string
    {
        return $this->claves([
            'nombre' => $seccion->name,
            'descripcion' => $seccion->description,
            'ejemplo' => $seccion->search_placeholder,
            'estado' => $seccion->estaActiva() ? 'activa' : 'preparacion',
            'categorias' => $seccion->categories->sortBy('position')->pluck('name')->implode(' | '),
            'frecuentes' => $seccion->featuredPages->pluck('slug')->implode(', '),
        ]);
    }

    private function pagina(Page $pagina): string
    {
        $encabezado = $this->claves([
            'titulo' => $pagina->title,
            'categoria' => $pagina->category?->name,
            'ruta' => $pagina->portal_path,
            'resumen' => $pagina->summary,
            'etiquetas' => $pagina->tags,
            'estado' => $pagina->esBorrador() ? 'borrador' : 'publicada',
            'actualizado' => $pagina->reviewed_at?->format('Y-m-d'),
        ]);

        return "---\n".$encabezado."---\n".trim((string) $pagina->body_md)."\n";
    }

    /** @param array<string, string|null> $datos */
    private function claves(array $datos): string
    {
        $lineas = '';

        foreach ($datos as $clave => $valor) {
            // Una clave vacía no se escribe: al releer daría una cadena vacía
            // en vez de «sin dato», que no es lo mismo.
            if (filled($valor)) {
                $lineas .= $clave.': '.str_replace(["\r", "\n"], ' ', (string) $valor)."\n";
            }
        }

        return $lineas;
    }

    private function instrucciones(Project $project): string
    {
        return implode("\n", [
            'Contenido de «'.$project->name.'»',
            str_repeat('=', 20),
            '',
            'Esta carpeta trae el contenido en archivos de texto:',
            '',
            '  guia.txt        Datos del documento y el orden de las secciones.',
            '  contenido/      Una carpeta por sección, con sus páginas en Markdown.',
            '  imagenes/       Las capturas que usan las páginas.',
            '  documentos/     Los archivos que se descargan desde el documento.',
            '',
            'Los .md se abren con cualquier editor de texto. Las rutas de las',
            'imágenes dentro del texto apuntan a las carpetas de aquí al lado.',
            '',
            'Esta carpeta es el contenido, no el documento terminado: para leerlo',
            'como lo ve el usuario final, abre el archivo HTML que se entrega aparte.',
            '',
        ]);
    }
}
