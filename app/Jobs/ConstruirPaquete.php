<?php

namespace App\Jobs;

use App\Enums\BuildStatus;
use App\Models\Build;
use App\Models\Client;
use App\Models\Project;
use App\Services\Paquete\ConstructorDePaquete;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;
use Throwable;

/**
 * Armar fuera del navegador el archivo que reúne todo lo de un cliente.
 *
 * Es la construcción más pesada que hace el sistema: mete varios documentos
 * completos, con sus capturas, dentro de un solo HTML. El de UACM salió de
 * 17 MB, así que es la que menos sentido tenía dejar esperando a Apache.
 *
 * Los proyectos viajan como identificadores y no como modelos: lo que importa
 * es cuáles se eligieron, y leerlos en el momento de construir evita trabajar
 * con una copia que quedó guardada al encolar.
 */
class ConstruirPaquete implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** Varios documentos con sus imágenes: tarda más que uno solo. */
    public int $timeout = 1800;

    /** @param  array<int, int>  $proyectos */
    public function __construct(
        public Build $construccion,
        public Client $cliente,
        public array $proyectos,
        public bool $comprimirImagenes,
        public ?string $estilo = null,
    ) {}

    public function handle(ConstructorDePaquete $constructor): void
    {
        // Si la pantalla ya la dio por perdida —el worker no estaba cuando se
        // pidió—, no se reconstruye a destiempo. La fila dice «fallida» y así
        // se queda; para tenerla hay que volver a pedirla.
        if ($this->construccion->status === BuildStatus::Fallida) {
            return;
        }

        $this->construccion->forceFill(['status' => BuildStatus::Construyendo])->save();

        $proyectos = Project::whereIn('id', $this->proyectos)->orderBy('name')->get()->all();

        $constructor->construir(
            $this->cliente,
            $proyectos,
            $this->comprimirImagenes,
            $this->construccion->user,
            $this->construccion,
            $this->estilo,
        );
    }

    public function failed(Throwable $error): void
    {
        $this->construccion->forceFill([
            'status' => BuildStatus::Fallida,
            'error' => Str::limit($error->getMessage(), 1000),
        ])->save();
    }
}
