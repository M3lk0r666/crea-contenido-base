<?php

namespace App\Services\Documento;

use App\Services\Estilo\CatalogoDeEstilos;
use App\Services\Estilo\Estilo;
use App\Services\Estilo\VariablesDelEstilo;
use App\Services\Paquete\PaqueteArmado;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\View as Vista;

/**
 * Convierte un documento armado en el HTML final.
 *
 * Los estilos y el comportamiento se incrustan en el archivo: el entregable
 * tiene que abrir con doble clic, sin internet ni servidor.
 *
 * Qué plantilla, qué hojas y qué script se usan lo decide el estilo del
 * proyecto. Lo único que no cambia entre estilos son los datos: el mismo
 * JSON y el mismo HTML de cada página, para que cambiar de estilo no obligue
 * a volver a generar nada.
 */
class PlantillaDelDocumento
{
    /** Estilos del cuerpo de las páginas, iguales para todos los estilos. */
    private const BASE = 'deliverable/contenido.css';

    public function __construct(private readonly CatalogoDeEstilos $catalogo) {}

    /**
     * @param  array<string, mixed>  $extras  logos y enlaces que dependen del destino
     */
    public function html(DocumentoArmado|PaqueteArmado $documento, array $extras = []): string
    {
        return $this->vista($documento, $extras)->render();
    }

    /**
     * @param  array<string, mixed>  $extras
     */
    public function vista(DocumentoArmado|PaqueteArmado $documento, array $extras = []): View
    {
        $estilo = $this->estilo($documento);

        return Vista::make($estilo->plantilla(), array_merge([
            'documento' => $documento,
            'estilo' => $estilo,
            'estilos' => $this->estilos($documento),
            'script' => $this->script($documento),
            // </script> dentro del JSON cerraría la etiqueta antes de tiempo.
            'datos' => str_replace('</', '<\/', json_encode($documento->datos(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)),
        ], $extras));
    }

    /**
     * El orden importa: primero el cuerpo compartido, luego lo propio del
     * estilo —que puede pisarlo— y hasta el final las variables derivadas de
     * su paleta, que es lo que fija los tonos suaves sin que nadie tenga que
     * elegirlos a mano.
     */
    public function estilos(DocumentoArmado|PaqueteArmado|null $documento = null): string
    {
        $estilo = $this->estilo($documento);

        $hojas = [resource_path(self::BASE)];

        foreach ($estilo->estilos as $archivo) {
            $hojas[] = $estilo->rutaDe($archivo);
        }

        $css = collect($hojas)
            ->filter(fn (string $ruta) => is_file($ruta))
            ->map(fn (string $ruta) => (string) file_get_contents($ruta))
            ->implode("\n");

        $variables = app(VariablesDelEstilo::class)->css($estilo, $documento?->tipografia);

        return $variables === ''
            ? $css
            : $css."\n\n/* Paleta de «".$estilo->nombre."» */\n".$variables;
    }

    public function script(DocumentoArmado|PaqueteArmado|null $documento = null): string
    {
        $ruta = $this->estilo($documento)->rutaDelScript();

        return is_file($ruta) ? (string) file_get_contents($ruta) : '';
    }

    /** El estilo que trae el documento, o el predeterminado. */
    private function estilo(DocumentoArmado|PaqueteArmado|null $documento): Estilo
    {
        return $documento?->estilo ?? $this->catalogo->resolver(null);
    }
}
