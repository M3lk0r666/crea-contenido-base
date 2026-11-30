<?php

namespace App\Services\Duplicar;

use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Services\Markdown\MarkdownRenderer;
use App\Services\Media\BibliotecaDeMedios;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Copiar lo ya escrito para no volver a escribirlo.
 *
 * El caso que lo motiva: la misma guía para otra sede. Se duplica el proyecto,
 * se cambian las variables ({{sede}}, extensiones) y queda listo.
 *
 * Los archivos se copian de verdad, no se comparten: dos proyectos que
 * apuntaran a la misma imagen se romperían entre ellos al borrar uno.
 */
class Duplicador
{
    public function __construct(
        private readonly BibliotecaDeMedios $biblioteca,
        private readonly MarkdownRenderer $motor,
    ) {}

    /**
     * @param  array{name: string, client_id?: int|null, variables?: array<string, string>}  $datos
     */
    public function proyecto(Project $origen, array $datos, ?int $usuarioId = null): Project
    {
        return DB::transaction(function () use ($origen, $datos, $usuarioId) {
            $clienteId = $datos['client_id'] ?? $origen->client_id;

            $copia = $origen->replicate([
                'id', 'slug', 'output_filename', 'created_at', 'updated_at',
            ]);

            $copia->client_id = $clienteId;
            $copia->name = $datos['name'];
            $copia->slug = Project::slugUnico($datos['name'], (int) $clienteId);
            $copia->output_filename = Str::slug($datos['name']).'.html';

            /*
             * El autor es quien duplica, no quien escribió el original.
             * «replicate()» se trae el created_by de origen, y dejarlo así
             * diría que la copia la hizo alguien que no la hizo.
             */
            $copia->created_by = $usuarioId;

            if (array_key_exists('variables', $datos)) {
                $copia->settings = array_merge($origen->settings ?? [], ['variables' => $datos['variables']]);
            }

            $copia->save();

            // Quien trabajaba la guía original suele trabajar también la nueva.
            $copia->creators()->sync($origen->creators->pluck('id')->all());

            $medios = $this->copiarMedios($origen, $copia, $usuarioId);

            foreach ($origen->sections()->with(['categories', 'pages', 'featuredPages'])->get() as $seccion) {
                $this->copiarSeccion($seccion, $copia, $medios);
            }

            return $copia->fresh();
        });
    }

    /** Duplica una sección dentro de su mismo proyecto. */
    public function seccion(Section $origen, ?string $nombre = null): Section
    {
        return DB::transaction(function () use ($origen, $nombre) {
            $origen->load(['categories', 'pages', 'featuredPages']);

            return $this->copiarSeccion(
                $origen,
                $origen->project,
                [],
                $nombre ?? $this->nombreDeCopia($origen->name)
            );
        });
    }

    /** Duplica una página dentro de su misma sección. */
    public function pagina(Page $origen, ?string $titulo = null): Page
    {
        $titulo ??= $this->nombreDeCopia($origen->title);

        $copia = $origen->replicate(['id', 'slug', 'created_at', 'updated_at']);
        $copia->title = $titulo;
        $copia->slug = Page::slugUnico($titulo, $origen->section_id);
        $copia->position = ((int) $origen->section->pages()->max('position')) + 1;
        $copia->save();

        return $copia;
    }

    /**
     * Copia una sección completa a un proyecto (el mismo u otro).
     *
     * @param  array<string, string>  $medios  ruta lógica => ruta lógica en el destino
     */
    private function copiarSeccion(Section $origen, Project $destino, array $medios, ?string $nombre = null): Section
    {
        $nombre ??= $origen->name;

        $copiaSeccion = $origen->replicate(['id', 'slug', 'created_at', 'updated_at']);
        $copiaSeccion->project_id = $destino->id;
        $copiaSeccion->name = $nombre;
        $copiaSeccion->slug = Section::slugUnico($nombre, $destino->id);
        $copiaSeccion->save();

        // Las páginas apuntan a su categoría por id: hay que saber cuál es la nueva.
        $categorias = [];

        foreach ($origen->categories as $categoria) {
            $copiaCategoria = $categoria->replicate(['id', 'slug', 'created_at', 'updated_at']);
            $copiaCategoria->section_id = $copiaSeccion->id;
            $copiaCategoria->slug = Category::slugUnico($categoria->name, $copiaSeccion->id);
            $copiaCategoria->save();

            $categorias[$categoria->id] = $copiaCategoria->id;
        }

        $paginas = [];

        foreach ($origen->pages as $pagina) {
            $copiaPagina = $pagina->replicate(['id', 'created_at', 'updated_at']);
            $copiaPagina->section_id = $copiaSeccion->id;
            $copiaPagina->category_id = $categorias[$pagina->category_id] ?? null;
            $copiaPagina->slug = Page::slugUnico($pagina->title, $copiaSeccion->id);
            $copiaPagina->save();

            $paginas[$pagina->id] = $copiaPagina->id;
        }

        // Tareas frecuentes: las mismas páginas, en el proyecto nuevo.
        $frecuentes = $origen->featuredPages
            ->filter(fn (Page $p) => isset($paginas[$p->id]))
            ->mapWithKeys(fn (Page $p) => [
                $paginas[$p->id] => ['position' => $p->pivot->position ?? 0],
            ])
            ->all();

        if ($frecuentes) {
            $copiaSeccion->featuredPages()->sync($frecuentes);
        }

        return $copiaSeccion;
    }

    /**
     * Copia los archivos del proyecto conservando la ruta con la que se
     * escriben en el Markdown, para que el contenido copiado los encuentre.
     *
     * @return array<string, string>
     */
    private function copiarMedios(Project $origen, Project $destino, ?int $usuarioId): array
    {
        $copiados = [];

        foreach (Media::where('project_id', $origen->id)->get() as $medio) {
            if (! Storage::disk('public')->exists($medio->disk_path)) {
                continue;
            }

            $nuevo = $this->copiarArchivo($medio, $destino, $usuarioId);

            if ($nuevo) {
                $copiados[$medio->path] = $nuevo->path;
            }
        }

        return $copiados;
    }

    /** Copia el archivo de un medio al proyecto destino, con su misma ruta lógica. */
    private function copiarArchivo(Media $medio, Project $destino, ?int $usuarioId): ?Media
    {
        $temporal = tempnam(sys_get_temp_dir(), 'medio');

        if ($temporal === false) {
            return null;
        }

        // El nombre temporal conserva la extensión: de ahí sale el tipo.
        $conExtension = $temporal.'.'.pathinfo($medio->path, PATHINFO_EXTENSION);
        @rename($temporal, $conExtension);
        file_put_contents($conExtension, $medio->contenido());

        $nuevo = $this->biblioteca->guardarDesdeArchivo($destino, $conExtension, $medio->path, $usuarioId);

        @unlink($conExtension);

        return $nuevo;
    }

    /**
     * Trae páginas de otro proyecto a una sección.
     *
     * Se copian también las imágenes y los archivos que esas páginas usan; si
     * el proyecto destino ya tiene algo con la misma ruta, se respeta lo que
     * ya estaba en vez de duplicarlo.
     *
     * @param  array<int, Page>  $paginas
     * @return array<int, Page>  las copias creadas
     */
    public function paginasA(array $paginas, Section $destino, ?int $usuarioId = null): array
    {
        return DB::transaction(function () use ($paginas, $destino, $usuarioId) {
            $copias = [];
            $posicion = (int) $destino->pages()->max('position');

            foreach ($paginas as $pagina) {
                $this->copiarMediosUsados($pagina, $destino->project, $usuarioId);

                $copia = $pagina->replicate(['id', 'slug', 'position', 'created_at', 'updated_at']);
                $copia->section_id = $destino->id;
                // La categoría es del proyecto de origen: la copia queda suelta.
                $copia->category_id = null;
                $copia->slug = Page::slugUnico($pagina->title, $destino->id);
                $copia->position = ++$posicion;
                $copia->save();

                $copias[] = $copia;
            }

            return $copias;
        });
    }

    /** Copia al proyecto destino los archivos que la página referencia. */
    private function copiarMediosUsados(Page $pagina, Project $destino, ?int $usuarioId): void
    {
        $resultado = $this->motor->render($pagina->body_md);
        $rutas = array_unique(array_merge($resultado->imagenes, $resultado->adjuntos));

        if (! $rutas) {
            return;
        }

        $yaEstan = Media::where('project_id', $destino->id)->pluck('path')->all();
        $origen = Media::where('project_id', $pagina->section->project_id)
            ->get()
            ->keyBy('path');

        foreach ($rutas as $ruta) {
            $ruta = $this->biblioteca->normalizar($ruta);

            if (in_array($ruta, $yaEstan, true)) {
                continue;
            }

            $medio = $origen[$ruta] ?? null;

            if (! $medio || ! Storage::disk('public')->exists($medio->disk_path)) {
                continue;
            }

            $this->copiarArchivo($medio, $destino, $usuarioId);
            $yaEstan[] = $ruta;
        }
    }

    private function nombreDeCopia(string $nombre): string
    {
        return Str::limit($nombre, 180, '').' (copia)';
    }
}
