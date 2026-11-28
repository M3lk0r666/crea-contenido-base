<?php

namespace App\Services\Estilo;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Los estilos disponibles, leídos de disco.
 *
 * Cada carpeta bajo resources/deliverable/estilos/ con un estilo.php válido
 * es un estilo. Agregar uno es dejar su carpeta; no hay que tocar la base de
 * datos ni el código del armador.
 */
class CatalogoDeEstilos
{
    /** El que se usa cuando un proyecto no elige, o cuando el elegido ya no está. */
    public const PREDETERMINADO = 'netjer-corporativo';

    /** @var array<string, Estilo>|null */
    private ?array $cache = null;

    public function __construct(private readonly ?string $raiz = null) {}

    /** @return Collection<string, Estilo> */
    public function todos(): Collection
    {
        return collect($this->leer());
    }

    /** Los que saben mostrar varios documentos en un mismo archivo. */
    public function conPaquete(): Collection
    {
        return $this->todos()->filter(fn (Estilo $d) => $d->paquete);
    }

    public function existe(?string $id): bool
    {
        return filled($id) && isset($this->leer()[$id]);
    }

    /**
     * El estilo pedido, o el predeterminado si ese ya no está.
     *
     * Un estilo puede desaparecer porque se renombró o se quitó la carpeta.
     * Cuando eso pasa, el documento se sigue construyendo: el aviso es
     * trabajo de quien llama, no una excusa para fallar.
     */
    public function resolver(?string $id): Estilo
    {
        $estilos = $this->leer();

        if (filled($id) && isset($estilos[$id])) {
            return $estilos[$id];
        }

        if (filled($id)) {
            // Pidieron uno por su nombre y no está. Puede ser una carpeta
            // renombrada o un proceso que lleva corriendo desde antes de
            // que se agregara: en cualquier caso el documento sale con
            // otro aspecto, y eso tiene que quedar escrito.
            Log::warning('El estilo pedido no existe; se usa el predeterminado.', [
                'pedido' => $id,
                'usado' => self::PREDETERMINADO,
                'instalados' => array_keys($estilos),
            ]);
        }

        if (isset($estilos[self::PREDETERMINADO])) {
            return $estilos[self::PREDETERMINADO];
        }

        $primero = reset($estilos);

        if ($primero === false) {
            throw new RuntimeException(
                'No hay ningún estilo instalado en '.$this->carpeta().'.'
            );
        }

        return $primero;
    }

    /** @return array<string, Estilo> */
    private function leer(): array
    {
        if ($this->cache !== null) {
            return $this->cache;
        }

        $estilos = [];

        foreach (glob($this->carpeta().'/*', GLOB_ONLYDIR) ?: [] as $carpeta) {
            $manifiesto = $carpeta.'/estilo.php';

            if (! is_file($manifiesto)) {
                continue;
            }

            $datos = require $manifiesto;

            if (! is_array($datos) || blank($datos['nombre'] ?? null)) {
                continue;
            }

            $id = basename($carpeta);

            $estilos[$id] = new Estilo(
                id: $id,
                nombre: $datos['nombre'],
                descripcion: (string) ($datos['descripcion'] ?? ''),
                para: (string) ($datos['para'] ?? ''),
                estilos: (array) ($datos['estilos'] ?? []),
                script: (string) ($datos['script'] ?? 'documento.js'),
                vista: (string) ($datos['vista'] ?? 'documento'),
                paquete: (bool) ($datos['paquete'] ?? false),
                contrato: (int) ($datos['contrato'] ?? 1),
                carpeta: $carpeta,
                tema: (array) ($datos['tema'] ?? []),
            );
        }

        // El predeterminado primero; el resto por nombre.
        uksort($estilos, function (string $a, string $b) use ($estilos) {
            if ($a === self::PREDETERMINADO) {
                return -1;
            }

            if ($b === self::PREDETERMINADO) {
                return 1;
            }

            return strcmp($estilos[$a]->nombre, $estilos[$b]->nombre);
        });

        return $this->cache = $estilos;
    }

    public function carpeta(): string
    {
        return $this->raiz ?? resource_path('deliverable/estilos');
    }

    /** Para las pruebas, que agregan y quitan carpetas sobre la marcha. */
    public function olvidar(): void
    {
        $this->cache = null;
    }
}
