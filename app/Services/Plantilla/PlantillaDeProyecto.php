<?php

namespace App\Services\Plantilla;

use App\Enums\PageStatus;
use App\Enums\SectionStatus;
use App\Models\Category;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Services\Media\BibliotecaDeMedios;
use App\Services\Variables\VariablesDelProyecto;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * El contenido con el que nace un proyecto nuevo.
 *
 * Lo que resuelve es la pantalla en blanco. Quien crea su primer proyecto no
 * sabe todavía qué es una sección, qué separa a una categoría de una etiqueta
 * ni que existen ocho clases de nota; y nada de eso se descubre mirando un
 * panel vacío. Con un documento chico ya armado, el trabajo deja de ser
 * «inventar una estructura» y pasa a ser duplicar, editar y borrar, que es
 * mucho más fácil de empezar.
 *
 * El contenido no vive aquí sino en «resources/plantillas/base», junto a su
 * manifiesto y sus imágenes, igual que los estilos y la guía de escritura.
 * Así se afina sin tocar PHP: quien use el sistema a diario sabe mejor que
 * nadie qué le hubiera gustado encontrar, y puede cambiarlo él mismo.
 *
 * Dos cosas que esta clase cuida con especial empeño:
 *
 * 1. **Nunca pisa contenido.** Si el proyecto ya tiene secciones, no hace
 *    nada. Sembrar sobre lo escrito sería el peor error posible, mucho peor
 *    que no sembrar.
 *
 * 2. **No tumba el alta del proyecto.** Si falta la carpeta, falla una imagen
 *    o un .md no está, se reporta y se sigue. Un proyecto creado sin ejemplos
 *    es un inconveniente; un proyecto que no se pudo crear es un problema.
 */
class PlantillaDeProyecto
{
    /** Dentro de resources/. Cambiarla aquí cambia de dónde sale todo. */
    public const CARPETA = 'plantillas/base';

    public function __construct(
        private readonly BibliotecaDeMedios $medios,
        private readonly VariablesDelProyecto $variables,
    ) {}

    public function disponible(): bool
    {
        return is_file($this->ruta('plantilla.php'));
    }

    /** @return array<string, mixed> */
    public function manifiesto(): array
    {
        if (! $this->disponible()) {
            return [];
        }

        $manifiesto = require $this->ruta('plantilla.php');

        return is_array($manifiesto) ? $manifiesto : [];
    }

    public function nombre(): string
    {
        return (string) ($this->manifiesto()['nombre'] ?? 'Contenido de ejemplo');
    }

    public function descripcion(): string
    {
        return (string) ($this->manifiesto()['descripcion'] ?? '');
    }

    /**
     * Siembra el proyecto.
     *
     * @param  int|null  $usuarioId  a quién se le atribuye el contenido
     */
    public function aplicar(Project $proyecto, ?int $usuarioId = null): ResumenDeLaPlantilla
    {
        if (! $this->disponible()) {
            return ResumenDeLaPlantilla::noAplicada(
                'No se encontró la carpeta de la plantilla en resources/'.self::CARPETA.'.'
            );
        }

        // Sembrar sobre contenido existente sería imperdonable: ante la duda,
        // no se toca nada.
        if ($proyecto->sections()->exists()) {
            return ResumenDeLaPlantilla::noAplicada(
                'El proyecto ya tiene contenido, así que no se agregó el de ejemplo.'
            );
        }

        $manifiesto = $this->manifiesto();
        $secciones = 0;
        $paginas = 0;

        DB::transaction(function () use ($proyecto, $manifiesto, $usuarioId, &$secciones, &$paginas) {
            foreach ($manifiesto['secciones'] ?? [] as $posicion => $seccion) {
                $paginas += $this->sembrarSeccion($proyecto, $seccion, $posicion + 1, $usuarioId);
                $secciones++;
            }
        });

        // Fuera de la transacción: una imagen que falle no debe deshacer el
        // contenido, que es lo que de verdad importa.
        $imagenes = $this->sembrarImagenes($proyecto, $manifiesto['imagenes'] ?? [], $usuarioId);

        $this->sembrarVariables($proyecto, $manifiesto['variables'] ?? []);

        return new ResumenDeLaPlantilla(
            aplicada: true,
            secciones: $secciones,
            paginas: $paginas,
            imagenes: $imagenes,
        );
    }

    /** @param array<string, mixed> $datos @return int páginas creadas */
    private function sembrarSeccion(Project $proyecto, array $datos, int $posicion, ?int $usuarioId): int
    {
        $seccion = Section::create([
            'project_id' => $proyecto->id,
            'name' => $datos['nombre'] ?? 'Sección',
            'slug' => $datos['slug'] ?? null,
            'description' => $datos['descripcion'] ?? null,
            'search_placeholder' => $datos['buscador'] ?? null,
            'status' => SectionStatus::tryFrom($datos['estado'] ?? '') ?? SectionStatus::Activa,
            'position' => $posicion,
        ]);

        // Las categorías primero: las páginas se cuelgan de ellas por nombre.
        $categorias = [];

        foreach ($datos['categorias'] ?? [] as $i => $nombre) {
            $categorias[$nombre] = Category::create([
                'section_id' => $seccion->id,
                'name' => $nombre,
                'position' => $i + 1,
            ])->id;
        }

        $frecuentes = [];
        $creadas = 0;

        foreach ($datos['paginas'] ?? [] as $i => $pagina) {
            $modelo = Page::create([
                'section_id' => $seccion->id,
                'category_id' => $categorias[$pagina['categoria'] ?? ''] ?? null,
                'title' => $pagina['titulo'] ?? 'Página',
                'slug' => $pagina['slug'] ?? null,
                'summary' => $pagina['resumen'] ?? null,
                'portal_path' => $pagina['ruta'] ?? null,
                'tags' => $pagina['etiquetas'] ?? null,
                'body_md' => $this->cuerpo($pagina['archivo'] ?? null),
                // body_html es caché de la vista previa y nadie la lee para
                // construir: el armador siempre parte del Markdown, porque
                // antes tiene que cambiar las variables.
                'status' => PageStatus::tryFrom($pagina['estado'] ?? '') ?? PageStatus::Publicada,
                'position' => $i + 1,
                'updated_by' => $usuarioId,
            ]);

            if ($pagina['frecuente'] ?? false) {
                $frecuentes[$modelo->id] = ['position' => count($frecuentes) + 1];
            }

            $creadas++;
        }

        if ($frecuentes !== []) {
            $seccion->featuredPages()->sync($frecuentes);
        }

        return $creadas;
    }

    /**
     * El Markdown de una página.
     *
     * Si el archivo no está, la página se crea vacía en lugar de reventar: es
     * preferible una página por llenar a un alta de proyecto que falla.
     */
    private function cuerpo(?string $archivo): string
    {
        if (blank($archivo)) {
            return '';
        }

        $ruta = $this->ruta('paginas/'.$archivo);

        if (! is_file($ruta)) {
            Log::warning('La plantilla de proyecto referencia un archivo que no existe.', [
                'archivo' => $archivo,
            ]);

            return '';
        }

        return (string) file_get_contents($ruta);
    }

    /** @param array<string, string> $imagenes @return int cuántas entraron */
    private function sembrarImagenes(Project $proyecto, array $imagenes, ?int $usuarioId): int
    {
        $puestas = 0;

        foreach ($imagenes as $rutaLogica => $archivo) {
            $origen = $this->ruta('imagenes/'.$archivo);

            if (! is_file($origen)) {
                Log::warning('La plantilla de proyecto referencia una imagen que no existe.', [
                    'archivo' => $archivo,
                ]);

                continue;
            }

            try {
                $this->medios->guardarDesdeArchivo($proyecto, $origen, $rutaLogica, $usuarioId);
                $puestas++;
            } catch (\Throwable $error) {
                // Sin la imagen el contenido sigue sirviendo; solo queda un
                // aviso de imagen faltante, que el editor ya señala.
                report($error);
            }
        }

        return $puestas;
    }

    /**
     * Las variables sugeridas, sin pisar las que ya se capturaron.
     *
     * Quien escribió un valor en el formulario lo escribió a propósito; la
     * plantilla solo rellena los huecos.
     *
     * @param  array<string, string>  $sugeridas
     */
    private function sembrarVariables(Project $proyecto, array $sugeridas): void
    {
        if ($sugeridas === []) {
            return;
        }

        $actuales = $this->variables->de($proyecto);
        $mezcla = $actuales;

        foreach ($sugeridas as $nombre => $valor) {
            $nombre = $this->variables->normalizar((string) $nombre);

            if ($nombre !== '' && ! array_key_exists($nombre, $actuales)) {
                $mezcla[$nombre] = (string) $valor;
            }
        }

        if ($mezcla === $actuales) {
            return;
        }

        ksort($mezcla);

        $proyecto->settings = array_merge($proyecto->settings ?? [], ['variables' => $mezcla]);
        $proyecto->save();
    }

    private function ruta(string $dentro): string
    {
        return resource_path(self::CARPETA.'/'.$dentro);
    }
}
