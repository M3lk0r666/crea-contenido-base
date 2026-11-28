<?php

namespace App\Services\Media;

use App\Models\Media;
use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Guarda y organiza las capturas y documentos de un proyecto.
 *
 * Las rutas que se escriben en el Markdown (imagenes/zoom/alta-1.png) se
 * conservan tal cual; el archivo físico vive aparte, con un nombre único.
 */
class BibliotecaDeMedios
{
    /** Ancho máximo de la miniatura que se ve en el panel. */
    private const ANCHO_MINIATURA = 480;

    private const EXTENSIONES_IMAGEN = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

    public function __construct(private readonly OptimizadorDeImagen $optimizador) {}

    /**
     * Sube un archivo al proyecto.
     *
     * @param  string|null  $carpeta  subcarpeta lógica dentro de imagenes/ (ej. "zoom")
     */
    public function guardar(Project $project, UploadedFile $archivo, ?string $carpeta = null, ?int $usuarioId = null): Media
    {
        $extension = Str::lower($archivo->getClientOriginalExtension() ?: 'bin');
        $esImagen = in_array($extension, self::EXTENSIONES_IMAGEN, true);

        $ruta = $this->rutaLogica($project, $archivo->getClientOriginalName(), $carpeta, $esImagen);
        $destino = $this->rutaFisica($project, $extension);

        Storage::disk('public')->put($destino, $archivo->get());

        $medio = new Media([
            'project_id' => $project->id,
            'path' => $ruta,
            'kind' => $esImagen ? Media::IMAGEN : Media::DOCUMENTO,
            'disk_path' => $destino,
            'original_name' => $archivo->getClientOriginalName(),
            'mime' => $archivo->getMimeType(),
            'size' => $archivo->getSize(),
            'created_by' => $usuarioId,
        ]);

        if ($esImagen) {
            $this->completarDatosDeImagen($medio);
        }

        $medio->save();

        return $medio;
    }

    /** Alta directa desde un archivo en disco (lo usa el importador). */
    public function guardarDesdeArchivo(Project $project, string $archivo, string $rutaLogica, ?int $usuarioId = null): Media
    {
        $extension = Str::lower(pathinfo($archivo, PATHINFO_EXTENSION));
        $esImagen = in_array($extension, self::EXTENSIONES_IMAGEN, true);
        $destino = $this->rutaFisica($project, $extension);

        Storage::disk('public')->put($destino, (string) file_get_contents($archivo));

        $medio = new Media([
            'project_id' => $project->id,
            'path' => $this->normalizar($rutaLogica),
            'kind' => $esImagen ? Media::IMAGEN : Media::DOCUMENTO,
            'disk_path' => $destino,
            'original_name' => basename($archivo),
            'mime' => mime_content_type($archivo) ?: null,
            'size' => (int) filesize($archivo),
            'created_by' => $usuarioId,
        ]);

        if ($esImagen) {
            $this->completarDatosDeImagen($medio);
        }

        $medio->save();

        return $medio;
    }

    public function eliminar(Media $medio): void
    {
        Storage::disk('public')->delete(array_filter([$medio->disk_path, $medio->thumb_path]));
        $medio->delete();
    }

    /**
     * Las rutas del proyecto, listas para resolver el Markdown.
     *
     * @return array<string, Media>
     */
    public function indice(Project $project): array
    {
        return Media::where('project_id', $project->id)
            ->get()
            ->keyBy('path')
            ->all();
    }

    /** Convierte la ruta del Markdown en una dirección que el navegador entiende. */
    public function resolvedorDeUrls(Project $project): callable
    {
        $indice = $this->indice($project);

        return function (string $ruta) use ($indice): string {
            $ruta = $this->normalizar($ruta);

            return isset($indice[$ruta]) ? $indice[$ruta]->url() : '';
        };
    }

    /** Ruta tal como se escribirá en el Markdown, sin repetirse. */
    private function rutaLogica(Project $project, string $nombreOriginal, ?string $carpeta, bool $esImagen): string
    {
        $base = $esImagen ? 'imagenes' : 'documentos';
        $carpeta = $carpeta ? '/'.trim(Str::slug($carpeta), '/') : '';

        $nombre = Str::slug(pathinfo($nombreOriginal, PATHINFO_FILENAME));
        $extension = Str::lower(pathinfo($nombreOriginal, PATHINFO_EXTENSION) ?: 'png');
        $nombre = $nombre !== '' ? $nombre : 'archivo';

        $ruta = "{$base}{$carpeta}/{$nombre}.{$extension}";
        $n = 2;

        while (Media::where('project_id', $project->id)->where('path', $ruta)->exists()) {
            $ruta = "{$base}{$carpeta}/{$nombre}-{$n}.{$extension}";
            $n++;
        }

        return $ruta;
    }

    private function rutaFisica(Project $project, string $extension): string
    {
        return "proyectos/{$project->id}/".Str::uuid()->toString().'.'.$extension;
    }

    private function completarDatosDeImagen(Media $medio): void
    {
        $absoluta = Storage::disk('public')->path($medio->disk_path);
        $tamano = @getimagesize($absoluta);

        if ($tamano) {
            $medio->width = $tamano[0];
            $medio->height = $tamano[1];
        }

        $miniatura = preg_replace('/(\.[a-z0-9]+)$/i', '_mini.jpg', $medio->disk_path);

        if ($miniatura && $this->optimizador->miniatura($absoluta, Storage::disk('public')->path($miniatura), self::ANCHO_MINIATURA)) {
            $medio->thumb_path = $miniatura;
        }
    }

    /** La ruta tal como se busca en el índice: sin «./», con barras normales. */
    public function normalizar(string $ruta): string
    {
        return ltrim(str_replace('\\', '/', trim($ruta)), './');
    }
}
