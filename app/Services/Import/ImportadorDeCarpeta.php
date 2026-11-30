<?php

namespace App\Services\Import;

use App\Enums\PageStatus;
use App\Enums\SectionStatus;
use App\Models\Category;
use App\Models\Client;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Services\Media\BibliotecaDeMedios;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Trae al sistema una carpeta del generador anterior (el de construir.py):
 * guia.txt, contenido/<seccion>/_plataforma.txt, los .md, imagenes/ y documentos/.
 *
 * No modifica la carpeta de origen.
 */
class ImportadorDeCarpeta
{
    /** @var array<int, string> */
    private array $avisos = [];

    public function __construct(private readonly BibliotecaDeMedios $biblioteca) {}

    /**
     * @param  string  $carpeta  raíz del proyecto antiguo
     * @param  array<int, int>  $creadores  usuarios que podrán trabajar el proyecto
     * @param  string|null  $slugDestino  identificador del proyecto a actualizar; si no, se deriva del título
     * @return array{proyecto: Project, secciones: int, categorias: int, paginas: int, medios: int, avisos: array<int, string>, creadores: int}
     */
    public function importar(
        string $carpeta,
        Client $cliente,
        ?int $usuarioId = null,
        array $creadores = [],
        ?string $slugDestino = null,
    ): array
    {
        $carpeta = rtrim(str_replace('\\', '/', $carpeta), '/');

        if (! is_dir($carpeta.'/contenido')) {
            throw new RuntimeException("No se encontró la carpeta «contenido» dentro de {$carpeta}.");
        }

        $config = $this->leerClaves($carpeta.'/guia.txt');

        return DB::transaction(function () use ($carpeta, $cliente, $config, $usuarioId, $creadores, $slugDestino) {
            $nombre = $config['titulo'] ?? basename($carpeta);
            $slug = Str::slug($nombre);

            // Si ya hay otro proyecto con el mismo nombre pero distinto identificador,
            // conviene saberlo: se van a ver dos entradas iguales en el listado.
            $destino = $slugDestino ?: $slug;

            $parecido = Project::where('client_id', $cliente->id)
                ->where('name', $nombre)
                ->where('slug', '!=', $destino)
                ->first();

            if ($parecido) {
                $this->avisos[] = "Ya existía «{$nombre}» con el identificador «{$parecido->slug}». ".
                    "Se creó uno aparte con «{$destino}»; si querías actualizar el anterior, ".
                    "vuelve a importar con --proyecto={$parecido->slug}.";
            }

            $proyecto = Project::updateOrCreate(
                [
                    'client_id' => $cliente->id,
                    'slug' => $destino,
                ],
                [
                    'name' => $nombre,
                    'subtitle' => $config['subtitulo'] ?? null,
                    'version' => $config['version'] ?? '1.0',
                    'output_filename' => $config['archivo_salida'] ?? null,
                    'settings' => array_filter(['pie' => $config['pie'] ?? null]),
                    // Quien corre la importación es quien lo levantó.
                    'created_by' => $usuarioId,
                ]
            );

            $medios = $this->importarArchivos($carpeta, $proyecto, $usuarioId);
            [$secciones, $categorias, $paginas] = $this->importarContenido($carpeta, $proyecto, $config, $usuarioId);

            // Sin creadores asignados el proyecto solo lo ve un administrador.
            if ($creadores !== []) {
                $proyecto->creators()->syncWithoutDetaching($creadores);
            } elseif ($proyecto->creators()->doesntExist()) {
                $this->avisos[] = 'El proyecto no tiene creadores asignados: por ahora solo lo verán los administradores. '.
                    'Asígnalos en la ficha del proyecto o vuelve a importar con --creadores=correo@ejemplo.';
            }

            return [
                'proyecto' => $proyecto,
                'secciones' => $secciones,
                'categorias' => $categorias,
                'paginas' => $paginas,
                'medios' => $medios,
                'creadores' => $proyecto->creators()->count(),
                'avisos' => $this->avisos,
            ];
        });
    }

    /** Copia imagenes/ y documentos/ conservando su ruta, que es la que usa el Markdown. */
    private function importarArchivos(string $carpeta, Project $proyecto, ?int $usuarioId): int
    {
        $total = 0;

        foreach (['imagenes', 'documentos'] as $base) {
            $raiz = $carpeta.'/'.$base;

            if (! is_dir($raiz)) {
                continue;
            }

            $iterador = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($raiz, \FilesystemIterator::SKIP_DOTS)
            );

            foreach ($iterador as $archivo) {
                /** @var \SplFileInfo $archivo */
                if (! $archivo->isFile() || str_starts_with($archivo->getFilename(), '.')) {
                    continue;
                }

                $relativa = $base.'/'.str_replace('\\', '/', substr($archivo->getPathname(), strlen($raiz) + 1));

                $yaExiste = $proyecto->id && \App\Models\Media::where('project_id', $proyecto->id)
                    ->where('path', $relativa)->exists();

                if ($yaExiste) {
                    continue;
                }

                $this->biblioteca->guardarDesdeArchivo($proyecto, $archivo->getPathname(), $relativa, $usuarioId);
                $total++;
            }
        }

        return $total;
    }

    /** @return array{0: int, 1: int, 2: int} secciones, categorías y páginas creadas */
    private function importarContenido(string $carpeta, Project $proyecto, array $config, ?int $usuarioId): array
    {
        $orden = $this->listaSeparada($config['plataformas'] ?? '', ',');

        if ($orden === []) {
            $orden = array_map('basename', glob($carpeta.'/contenido/*', GLOB_ONLYDIR) ?: []);
        }

        $secciones = $categorias = $paginas = 0;
        $posicionSeccion = 0;

        foreach ($orden as $nombreCarpeta) {
            $ruta = $carpeta.'/contenido/'.$nombreCarpeta;

            if (! is_dir($ruta)) {
                $this->avisos[] = "No existe la carpeta contenido/{$nombreCarpeta}.";

                continue;
            }

            $info = $this->leerClaves($ruta.'/_plataforma.txt');

            $seccion = Section::updateOrCreate(
                ['project_id' => $proyecto->id, 'slug' => $nombreCarpeta],
                [
                    'name' => $info['nombre'] ?? Str::title($nombreCarpeta),
                    'description' => $info['descripcion'] ?? null,
                    'search_placeholder' => $info['ejemplo'] ?? null,
                    'status' => ($info['estado'] ?? 'activa') === 'activa'
                        ? SectionStatus::Activa
                        : SectionStatus::EnPreparacion,
                    'position' => ++$posicionSeccion,
                ]
            );
            $secciones++;

            // Categorías en el orden declarado en _plataforma.txt
            $mapaCategorias = [];
            $posicionCategoria = 0;

            foreach ($this->listaSeparada($info['categorias'] ?? '', '|') as $nombreCategoria) {
                $categoria = Category::updateOrCreate(
                    ['section_id' => $seccion->id, 'slug' => Str::slug($nombreCategoria)],
                    ['name' => $nombreCategoria, 'position' => ++$posicionCategoria]
                );
                $mapaCategorias[$nombreCategoria] = $categoria;
                $categorias++;
            }

            // Páginas: el número del archivo define el orden
            $archivos = glob($ruta.'/*.md') ?: [];
            sort($archivos);
            $posicionPagina = 0;

            foreach ($archivos as $archivo) {
                $datos = $this->leerPagina($archivo);

                if ($datos === null) {
                    $this->avisos[] = basename($archivo).': no tiene encabezado «---». Se omitió.';

                    continue;
                }

                $nombreCategoria = $datos['meta']['categoria'] ?? null;

                if ($nombreCategoria && ! isset($mapaCategorias[$nombreCategoria])) {
                    $mapaCategorias[$nombreCategoria] = Category::updateOrCreate(
                        ['section_id' => $seccion->id, 'slug' => Str::slug($nombreCategoria)],
                        ['name' => $nombreCategoria, 'position' => ++$posicionCategoria]
                    );
                    $categorias++;
                    $this->avisos[] = basename($archivo).": la categoría «{$nombreCategoria}» no estaba en _plataforma.txt; se agregó al final.";
                }

                // 10-alta-usuario.md → alta-usuario
                $identificador = preg_replace('/^\d+[-_ ]*/', '', pathinfo($archivo, PATHINFO_FILENAME));

                Page::updateOrCreate(
                    ['section_id' => $seccion->id, 'slug' => $identificador],
                    [
                        'category_id' => $nombreCategoria ? $mapaCategorias[$nombreCategoria]->id : null,
                        'title' => $datos['meta']['titulo'] ?? $identificador,
                        'summary' => $datos['meta']['resumen'] ?? null,
                        'portal_path' => $datos['meta']['ruta'] ?? null,
                        'tags' => $datos['meta']['etiquetas'] ?? null,
                        'body_md' => $datos['cuerpo'],
                        'status' => ($datos['meta']['estado'] ?? '') === 'borrador'
                            ? PageStatus::Borrador
                            : PageStatus::Publicada,
                        'reviewed_at' => $this->fecha($datos['meta']['actualizado'] ?? null),
                        'position' => ++$posicionPagina,
                        'updated_by' => $usuarioId,
                    ]
                );
                $paginas++;
            }

            // Tareas frecuentes
            $frecuentes = $this->listaSeparada($info['frecuentes'] ?? '', ',');

            if ($frecuentes !== []) {
                $ids = Page::where('section_id', $seccion->id)
                    ->whereIn('slug', $frecuentes)
                    ->pluck('id', 'slug');

                $seccion->featuredPages()->sync(
                    collect($frecuentes)
                        ->filter(fn ($slug) => isset($ids[$slug]))
                        ->values()
                        ->mapWithKeys(fn ($slug, $i) => [$ids[$slug] => ['position' => $i + 1]])
                        ->all()
                );

                foreach ($frecuentes as $slug) {
                    if (! isset($ids[$slug])) {
                        $this->avisos[] = "{$nombreCarpeta}: la tarea frecuente «{$slug}» no corresponde a ninguna página.";
                    }
                }
            }
        }

        return [$secciones, $categorias, $paginas];
    }

    /** Lee archivos «clave: valor», ignorando comentarios y líneas vacías. */
    private function leerClaves(string $archivo): array
    {
        if (! is_file($archivo)) {
            return [];
        }

        $datos = [];

        foreach (preg_split('/\R/', $this->contenido($archivo)) as $linea) {
            $linea = trim($linea);

            if ($linea === '' || str_starts_with($linea, '#') || ! str_contains($linea, ':')) {
                continue;
            }

            [$clave, $valor] = explode(':', $linea, 2);
            $datos[Str::lower(trim($clave))] = trim($valor);
        }

        return $datos;
    }

    /** @return array{meta: array<string, string>, cuerpo: string}|null */
    private function leerPagina(string $archivo): ?array
    {
        $texto = str_replace("\r\n", "\n", $this->contenido($archivo));

        if (! preg_match('/^---\n(.*?)\n---\n?(.*)$/s', $texto, $coincidencias)) {
            return null;
        }

        $meta = [];

        foreach (explode("\n", $coincidencias[1]) as $linea) {
            if (! str_contains($linea, ':')) {
                continue;
            }

            [$clave, $valor] = explode(':', $linea, 2);
            $meta[Str::lower(trim($clave))] = trim($valor);
        }

        return ['meta' => $meta, 'cuerpo' => trim($coincidencias[2])];
    }

    private function contenido(string $archivo): string
    {
        $texto = (string) file_get_contents($archivo);

        // Quita la marca de orden de bytes que deja el Bloc de notas.
        return preg_replace('/^\xEF\xBB\xBF/', '', $texto) ?? $texto;
    }

    /** @return array<int, string> */
    private function listaSeparada(string $valor, string $separador): array
    {
        return collect(explode($separador, $valor))
            ->map(fn (string $v) => trim($v))
            ->filter()
            ->values()
            ->all();
    }

    private function fecha(?string $valor): ?string
    {
        return $valor && preg_match('/^\d{4}-\d{2}-\d{2}$/', $valor) ? $valor : null;
    }
}
