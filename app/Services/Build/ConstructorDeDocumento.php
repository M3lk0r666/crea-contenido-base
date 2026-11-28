<?php

namespace App\Services\Build;

use App\Enums\BuildStatus;
use App\Jobs\ConstruirDocumento;
use App\Enums\OutputMode;
use App\Models\Build;
use App\Models\Project;
use App\Models\User;
use App\Services\Documento\ArmadorDeDocumento;
use App\Services\Documento\OpcionesDeArmado;
use App\Services\Documento\PlantillaDelDocumento;
use App\Services\Export\ExportadorDeCarpeta;
use App\Services\Media\OptimizadorDeImagen;
use App\Services\Pdf\GeneradorDePdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

/**
 * Genera el archivo que recibe el cliente.
 *
 * Nunca incluye borradores: lo que se entrega es lo publicado. El resultado se
 * guarda en el disco privado «builds» y queda registrado como una construcción.
 */
class ConstructorDeDocumento
{
    public function __construct(
        private readonly ArmadorDeDocumento $armador,
        private readonly PlantillaDelDocumento $plantilla,
        private readonly RevisorDelDocumento $revisor,
        private readonly OptimizadorDeImagen $optimizador,
        private readonly ExportadorDeCarpeta $exportador,
        private readonly GeneradorDePdf $pdf,
        private readonly LimpiadorDeConstrucciones $limpiador,
    ) {}

    public function construir(
        Project $project,
        OpcionesDeConstruccion $opciones,
        ?User $quien = null,
        ?Build $registro = null,
    ): Build {
        $build = $this->generar($project, $opciones, $quien, $registro);

        // Cada construcción deja un archivo de varios MB que nadie borraría.
        $this->limpiador->podarEnSilencio($project);

        return $build;
    }

    private function generar(
        Project $project,
        OpcionesDeConstruccion $opciones,
        ?User $quien,
        ?Build $registro,
    ): Build {
        // El contenido en texto no pasa por el armador: no se dibuja nada,
        // se entregan los archivos tal como se escribieron.
        if ($opciones->modo === OutputMode::Markdown) {
            return $this->construirMarkdown($project, $opciones, $quien, $registro);
        }

        if ($opciones->modo === OutputMode::Pdf) {
            return $this->construirPdf($project, $opciones, $quien, $registro);
        }

        $inicio = microtime(true);

        $documento = $this->armador->armar($project, new OpcionesDeArmado(
            incluirBorradores: false,
            imagenes: $opciones->modo === OutputMode::Folder ? 'carpeta' : 'incrustada',
            vistaPrevia: false,
            anchoMaximoImagen: $opciones->anchoEfectivo(),
        ));

        $revision = $this->revisor->deDocumento($documento, $project);

        if (! $revision->sePuedeConstruir()) {
            throw new RuntimeException(implode(' ', $revision->impedimentos));
        }

        $html = $this->plantilla->html($documento);

        $nombre = self::nombreDeArchivo($project, $opciones->modo);

        $ruta = $this->rutaDestino($project, $nombre);

        $opciones->modo === OutputMode::Folder
            ? $this->escribirCarpeta($ruta, $html, $documento->medios, $opciones)
            : Storage::disk('builds')->put($ruta, $html);

        return $this->registrar($registro, [
            'project_id' => $project->id,
            'user_id' => $quien?->id,
            'status' => BuildStatus::Lista,
            'output_mode' => $opciones->modo,
            'design' => $documento->estilo?->id,
            'filename' => $nombre,
            'disk_path' => $ruta,
            'size' => Storage::disk('builds')->size($ruta),
            'pages_count' => $documento->totalPaginas,
            'images_count' => $revision->resumen['imagenes'] ?? 0,
            'attachments_count' => $revision->resumen['adjuntos'] ?? 0,
            'compressed_images' => $opciones->comprimirImagenes,
            'warnings' => $revision->advertencias,
            'duration_ms' => (int) round((microtime(true) - $inicio) * 1000),
        ]);
    }

    /** La versión para imprimir. */
    private function construirPdf(
        Project $project,
        OpcionesDeConstruccion $opciones,
        ?User $quien,
        ?Build $registro,
    ): Build {
        $inicio = microtime(true);

        // En papel no hace falta una captura de 2000 px, y Dompdf se ahoga
        // con ellas: se reducen siempre, aunque no se pida comprimir.
        $ancho = min($opciones->anchoEfectivo() ?? GeneradorDePdf::ANCHO_IMAGEN, GeneradorDePdf::ANCHO_IMAGEN);

        $documento = $this->armador->armar($project, new OpcionesDeArmado(
            incluirBorradores: false,
            imagenes: 'incrustada',
            vistaPrevia: false,
            anchoMaximoImagen: $ancho,
        ));

        $revision = $this->revisor->deDocumento($documento, $project);

        if (! $revision->sePuedeConstruir()) {
            throw new RuntimeException(implode(' ', $revision->impedimentos));
        }

        $nombre = self::nombreDeArchivo($project, OutputMode::Pdf);
        $ruta = $this->rutaDestino($project, $nombre);

        Storage::disk('builds')->put($ruta, $this->pdf->bytes($documento));

        $avisos = $revision->advertencias;
        $avisos[] = 'Es la versión para imprimir: no lleva menú ni buscador.';

        if ($this->pdf->tieneAdjuntos($documento)) {
            $avisos[] = 'Los archivos adjuntos no van dentro del PDF; aparecen solo con su nombre.';
        }

        return $this->registrar($registro, [
            'project_id' => $project->id,
            'user_id' => $quien?->id,
            'status' => BuildStatus::Lista,
            'output_mode' => OutputMode::Pdf,
            'design' => $documento->estilo?->id,
            'filename' => $nombre,
            'disk_path' => $ruta,
            'size' => Storage::disk('builds')->size($ruta),
            'pages_count' => $documento->totalPaginas,
            'images_count' => $revision->resumen['imagenes'] ?? 0,
            'attachments_count' => $revision->resumen['adjuntos'] ?? 0,
            'compressed_images' => true,
            'warnings' => $avisos,
            'duration_ms' => (int) round((microtime(true) - $inicio) * 1000),
        ]);
    }

    /** El contenido en archivos de texto, listo para volver a importarse. */
    private function construirMarkdown(
        Project $project,
        OpcionesDeConstruccion $opciones,
        ?User $quien,
        ?Build $registro,
    ): Build {
        $inicio = microtime(true);

        $nombre = self::nombreDeArchivo($project, OutputMode::Markdown);
        $ruta = $this->rutaDestino($project, $nombre);

        // Aquí sí van los borradores: es el fuente, no lo que ve el cliente.
        $this->exportador->aZip($project, $ruta, incluirBorradores: true);

        $paginas = $project->pages()->count();

        return $this->registrar($registro, [
            'project_id' => $project->id,
            'user_id' => $quien?->id,
            'status' => BuildStatus::Lista,
            'output_mode' => OutputMode::Markdown,
            // El fuente no tiene estilo: es el contenido en texto.
            'design' => null,
            'filename' => $nombre,
            'disk_path' => $ruta,
            'size' => Storage::disk('builds')->size($ruta),
            'pages_count' => $paginas,
            'images_count' => 0,
            'attachments_count' => 0,
            'compressed_images' => false,
            'warnings' => ['Es el contenido en texto, con borradores incluidos: no es el documento terminado.'],
            'duration_ms' => (int) round((microtime(true) - $inicio) * 1000),
        ]);
    }

    /**
     * ZIP con index.html y los archivos en las mismas rutas que usa el
     * Markdown, para que el HTML los encuentre al descomprimir.
     *
     * @param  array<string, \App\Models\Media>  $medios
     */
    private function escribirCarpeta(string $ruta, string $html, array $medios, OpcionesDeConstruccion $opciones): void
    {
        $temporal = tempnam(sys_get_temp_dir(), 'build');

        if ($temporal === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal de la construcción.');
        }

        $zip = new ZipArchive;

        if ($zip->open($temporal, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($temporal);

            throw new RuntimeException('No se pudo armar el ZIP de la construcción.');
        }

        $zip->addFromString('index.html', $html);

        foreach ($medios as $rutaLogica => $medio) {
            $contenido = $medio->contenido();

            if ($opciones->anchoEfectivo() && $medio->esImagen()) {
                $contenido = $this->optimizador->comprimirContenido(
                    $contenido,
                    $medio->mime ?: 'image/png',
                    $opciones->anchoEfectivo()
                );
            }

            $zip->addFromString($rutaLogica, $contenido);
        }

        $zip->addFromString('LEEME.txt', $this->instrucciones());
        $zip->close();

        Storage::disk('builds')->put($ruta, (string) file_get_contents($temporal));

        @unlink($temporal);
    }

    private function instrucciones(): string
    {
        return implode("\n", [
            'Cómo usar este documento',
            '========================',
            '',
            'Descomprime esta carpeta completa en cualquier lugar de la computadora',
            'y abre el archivo index.html con doble clic.',
            '',
            'Importante: mantén juntas las carpetas que vienen al lado del index.html.',
            'Si mueves el index.html solo, las imágenes dejarán de verse.',
            '',
            'No hace falta internet ni instalar nada.',
            '',
        ]);
    }

    private function rutaDestino(Project $project, string $nombre): string
    {
        return 'proyectos/'.$project->id.'/'.now()->format('Ymd-His').'-'.$nombre;
    }

    /**
     * Registrar la construcción y mandarla a la cola.
     *
     * La fila se crea aquí y no al terminar, para que la pantalla tenga algo
     * concreto que seguir mientras tanto: en cola, construyendo, lista o
     * fallida. El nombre del archivo se sabe de antemano; lo demás lo llena
     * el constructor cuando acaba.
     */
    public function encolar(Project $project, OpcionesDeConstruccion $opciones, ?User $quien = null): Build
    {
        $construccion = Build::create([
            'project_id' => $project->id,
            'user_id' => $quien?->id,
            'status' => BuildStatus::EnCola,
            'output_mode' => $opciones->modo,
            'filename' => self::nombreDeArchivo($project, $opciones->modo),
            'compressed_images' => $opciones->comprimirImagenes,
        ]);

        ConstruirDocumento::dispatch($construccion, $opciones);

        return $construccion;
    }

    /**
     * Cómo se va a llamar el archivo.
     *
     * Vive aparte porque hace falta antes de construir, al registrar la fila
     * que se encola. Antes se calculaba en los tres caminos por separado.
     */
    public static function nombreDeArchivo(Project $project, OutputMode $modo): string
    {
        $base = $project->nombreArchivo();

        return match ($modo) {
            OutputMode::Folder => Str::replaceLast('.html', '.zip', $base),
            OutputMode::Markdown => Str::replaceLast('.html', '-contenido.zip', $base),
            OutputMode::Pdf => Str::replaceLast('.html', '.pdf', $base),
            OutputMode::SelfContained => $base,
        };
    }

    /**
     * Deja registrada la construcción terminada.
     *
     * Si viene un registro —el que se creó al encolar— se rellena ese; si no,
     * se crea uno nuevo. Así el mismo código sirve con cola y sin ella, y
     * quien llame al constructor directo sigue recibiendo su fila.
     *
     * @param  array<string, mixed>  $datos
     */
    private function registrar(?Build $registro, array $datos): Build
    {
        if (! $registro) {
            return Build::create($datos);
        }

        $registro->fill($datos)->save();

        return $registro;
    }
}
