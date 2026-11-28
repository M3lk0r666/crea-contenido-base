<?php

namespace App\Services\Historial;

use App\Models\Page;
use App\Models\PageVersion;

/**
 * Guarda cómo estaba una página antes de cada cambio.
 *
 * Se registra solo cuando algo cambió de verdad: guardar sin tocar nada no
 * debe llenar el historial de filas iguales, o dejaría de servir para ver
 * qué pasó.
 */
class HistorialDePaginas
{
    /** Cuántas versiones se conservan por página. */
    public const MAXIMO = 30;

    /** Campos cuyo cambio merece una versión. */
    private const CAMPOS = ['title', 'summary', 'portal_path', 'tags', 'body_md', 'status'];

    /**
     * Guarda el estado anterior de la página, si cambió.
     *
     * Se llama **antes** de aplicar los cambios: lo que se archiva es lo que
     * había, no lo nuevo.
     *
     * @param  array<string, mixed>  $nuevos  valores que están por guardarse
     */
    public function registrar(Page $pagina, array $nuevos, ?int $usuarioId = null, string $motivo = 'edicion'): ?PageVersion
    {
        if (! $pagina->exists || ! $this->hayCambio($pagina, $nuevos)) {
            return null;
        }

        $version = PageVersion::create([
            'page_id' => $pagina->id,
            'user_id' => $usuarioId,
            'title' => $pagina->title,
            'summary' => $pagina->summary,
            'portal_path' => $pagina->portal_path,
            'tags' => $pagina->tags,
            'body_md' => $pagina->body_md,
            'status' => $pagina->status,
            'motivo' => $motivo,
            'created_at' => now(),
        ]);

        $this->podar($pagina);

        return $version;
    }

    /**
     * Devuelve la página al estado de una versión.
     *
     * Antes de cambiarla se archiva lo que hay ahora, para poder deshacer
     * también la restauración.
     */
    public function restaurar(Page $pagina, PageVersion $version, ?int $usuarioId = null): Page
    {
        $valores = [
            'title' => $version->title,
            'summary' => $version->summary,
            'portal_path' => $version->portal_path,
            'tags' => $version->tags,
            'body_md' => $version->body_md,
        ];

        $this->registrar($pagina, $valores, $usuarioId, 'restauracion');

        $pagina->fill($valores);
        $pagina->updated_by = $usuarioId;
        $pagina->save();

        return $pagina;
    }

    /** @param array<string, mixed> $nuevos */
    private function hayCambio(Page $pagina, array $nuevos): bool
    {
        foreach (self::CAMPOS as $campo) {
            if (! array_key_exists($campo, $nuevos)) {
                continue;
            }

            $antes = $pagina->getOriginal($campo);
            $ahora = $nuevos[$campo];

            // El estado es un enum: se compara por su valor.
            if ($antes instanceof \BackedEnum) {
                $antes = $antes->value;
            }

            if ($ahora instanceof \BackedEnum) {
                $ahora = $ahora->value;
            }

            if ((string) $antes !== (string) $ahora) {
                return true;
            }
        }

        return false;
    }

    /** Las versiones viejas se van: el historial es para volver atrás, no un archivo. */
    private function podar(Page $pagina): void
    {
        $sobran = PageVersion::where('page_id', $pagina->id)
            ->orderByDesc('id')
            ->skip(self::MAXIMO)
            ->take(100)
            ->pluck('id');

        if ($sobran->isNotEmpty()) {
            PageVersion::whereIn('id', $sobran)->delete();
        }
    }
}
