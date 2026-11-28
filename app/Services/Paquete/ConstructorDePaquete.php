<?php

namespace App\Services\Paquete;

use App\Enums\BuildStatus;
use App\Enums\OutputMode;
use App\Jobs\ConstruirPaquete;
use App\Models\Build;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use App\Services\Build\LimpiadorDeConstrucciones;
use App\Services\Documento\PlantillaDelDocumento;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Genera el archivo que reúne varios documentos de un cliente.
 *
 * Es un solo HTML con todo dentro: el cliente lo abre con doble clic y se
 * mueve entre documentos, secciones y páginas sin instalar nada ni depender
 * de que alguien le explique cuál archivo abrir.
 */
class ConstructorDePaquete
{
    /** A partir de aquí ya no pasa por correo y conviene avisarlo. */
    public const PESADO_MB = 20;

    public function __construct(
        private readonly ArmadorDePaquete $armador,
        private readonly PlantillaDelDocumento $plantilla,
        private readonly LimpiadorDeConstrucciones $limpiador,
    ) {}

    /**
     * @param  array<int, Project>  $proyectos
     */
    public function construir(
        Client $cliente,
        array $proyectos,
        bool $comprimirImagenes = false,
        ?User $quien = null,
        ?Build $registro = null,
        ?string $estilo = null,
    ): Build {
        $inicio = microtime(true);

        $paquete = $this->armador->armar(
            $cliente,
            $proyectos,
            $comprimirImagenes ? 1600 : null,
            $estilo,
        );

        if ($paquete->estaVacio()) {
            throw new RuntimeException(
                'Ninguno de los documentos elegidos tiene páginas publicadas: no hay nada que entregar.'
            );
        }

        $html = $this->plantilla->html($paquete);
        $nombre = self::nombreDeArchivo($cliente);
        $ruta = 'clientes/'.$cliente->id.'/'.now()->format('Ymd-His').'-'.$nombre;

        Storage::disk('builds')->put($ruta, $html);

        // El paquete se guarda contra el primer proyecto para que aparezca en
        // el historial; los demás quedan nombrados en los avisos.
        $principal = $paquete->documentos[0]->proyecto;

        $build = $this->registrar($registro, [
            'project_id' => $principal->id,
            'user_id' => $quien?->id,
            'status' => BuildStatus::Lista,
            'output_mode' => OutputMode::SelfContained,
            'filename' => $nombre,
            'disk_path' => $ruta,
            'size' => Storage::disk('builds')->size($ruta),
            'pages_count' => $paquete->totalPaginas(),
            'images_count' => 0,
            'attachments_count' => 0,
            'compressed_images' => $comprimirImagenes,
            'warnings' => array_merge(
                ['Paquete de '.$paquete->totalDocumentos().' documento(s): '
                    .collect($paquete->documentos)->map(fn ($d) => $d->titulo())->implode(', ').'.'],
                $paquete->avisos,
            ),
            'duration_ms' => (int) round((microtime(true) - $inicio) * 1000),
        ]);

        $this->limpiador->podarEnSilencio($principal);

        return $build;
    }

    /**
     * Registrar el paquete y mandarlo a la cola.
     *
     * La fila se queda con el primer proyecto elegido hasta que se arma de
     * verdad: cuál acaba siendo el principal solo se sabe al terminar, y para
     * entonces esta misma fila se corrige.
     *
     * @param  array<int, Project>  $proyectos
     */
    public function encolar(
        Client $cliente,
        array $proyectos,
        bool $comprimirImagenes = false,
        ?User $quien = null,
        ?string $estilo = null,
    ): Build {
        if ($proyectos === []) {
            throw new RuntimeException('No se eligió ningún documento para el paquete.');
        }

        $construccion = Build::create([
            'project_id' => $proyectos[0]->id,
            'user_id' => $quien?->id,
            'status' => BuildStatus::EnCola,
            'output_mode' => OutputMode::SelfContained,
            'design' => $estilo,
            'filename' => self::nombreDeArchivo($cliente),
            'compressed_images' => $comprimirImagenes,
        ]);

        ConstruirPaquete::dispatch(
            $construccion,
            $cliente,
            array_map(fn (Project $proyecto) => $proyecto->id, $proyectos),
            $comprimirImagenes,
            $estilo,
        );

        return $construccion;
    }

    /** Cómo se llama el archivo del paquete, que hace falta antes de armarlo. */
    public static function nombreDeArchivo(Client $cliente): string
    {
        return Str::slug($cliente->name).'-documentacion.html';
    }

    /**
     * Deja registrado el paquete terminado: rellena la fila que se creó al
     * encolar, o crea una nueva si se llamó al constructor directo.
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
