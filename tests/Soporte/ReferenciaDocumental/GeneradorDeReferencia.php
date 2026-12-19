<?php

namespace Tests\Soporte\ReferenciaDocumental;

use App\Enums\OutputMode;
use App\Models\Project;
use App\Models\User;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Build\ConstructorDeDocumento;
use App\Services\Build\OpcionesDeConstruccion;
use App\Services\Estilo\CatalogoDeEstilos;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Fase 8.0.1 (P-06) · Genera los entregables de la referencia con el motor real.
 *
 * Matriz principal: 7 estilos × 3 emisiones (A, B y S = A sin logotipo) ×
 * 2 formatos (HTML autocontenido y PDF) = 42. Complementarias, aparte: el ZIP de
 * HTML con carpeta y el ZIP de Markdown, con el estilo predeterminado.
 *
 * No toca el motor: lo llama igual que el lanzador. El control del tiempo y de
 * los identificadores lo pone la prueba (ReferenciaDocumentalTest).
 */
final class GeneradorDeReferencia
{
    public const EMISIONES = ['A' => 1, 'B' => 2, 'S' => 1];

    public const FORMATOS = ['html' => OutputMode::SelfContained, 'pdf' => OutputMode::Pdf];

    public const COMPLEMENTARIOS = ['carpeta.zip' => OutputMode::Folder, 'markdown.zip' => OutputMode::Markdown];

    /** @return array<int, string> ids de estilo, en el orden del catálogo */
    public static function estilos(): array
    {
        return app(CatalogoDeEstilos::class)->todos()->keys()->values()->all();
    }

    /**
     * @param  callable(): void  $avanzarReloj  la prueba avanza un segundo entre
     *         construcciones (la ruta del archivo lleva la hora: ver T-21)
     * @return array<string, string>  nombre del entregable => ruta del archivo copiado
     */
    public static function generar(Project $proyecto, string $salida, callable $avanzarReloj): array
    {
        @mkdir($salida, 0777, true);

        $ajustes = app(AjustesDelSistema::class);
        $logoA = $ajustes->emisores()[1]['logo'];
        $constructor = app(ConstructorDeDocumento::class);
        $quien = User::where('email', 'autora@referencia.ejemplo.test')->firstOrFail();
        $archivos = [];

        foreach (self::estilos() as $estilo) {
            foreach (self::EMISIONES as $emision => $numero) {
                $ajustes->guardar(['emisor_activo' => (string) $numero]);
                $ajustes->guardarEmisor(1, ['logo' => $emision === 'S' ? '' : $logoA]);
                $ajustes->olvidar();
                $proyecto->forceFill(['design' => $estilo])->save();

                foreach (self::FORMATOS as $extension => $modo) {
                    $nombre = "{$estilo}-{$emision}.{$extension}";
                    $archivos[$nombre] = self::construir($constructor, $proyecto, $modo, $quien, "{$salida}/{$nombre}");
                    $avanzarReloj();
                }
            }
        }

        $ajustes->guardarEmisor(1, ['logo' => $logoA]);
        $ajustes->guardar(['emisor_activo' => '1']);
        $ajustes->olvidar();
        $proyecto->forceFill(['design' => self::estilos()[0]])->save();

        foreach (self::COMPLEMENTARIOS as $sufijo => $modo) {
            $nombre = 'complementario-'.$sufijo;
            $archivos[$nombre] = self::construir($constructor, $proyecto, $modo, $quien, "{$salida}/{$nombre}");
            $avanzarReloj();
        }

        return $archivos;
    }

    private static function construir(ConstructorDeDocumento $c, Project $p, OutputMode $modo, User $quien, string $destino): string
    {
        $build = $c->construir($p->fresh(), new OpcionesDeConstruccion($modo), $quien);
        copy(Storage::disk('builds')->path($build->disk_path), $destino);

        return $destino;
    }

    /** Nombre de los 42 de la matriz principal, en orden. */
    public static function nombresPrincipales(): array
    {
        $nombres = [];
        foreach (self::estilos() as $estilo) {
            foreach (array_keys(self::EMISIONES) as $emision) {
                foreach (array_keys(self::FORMATOS) as $extension) {
                    $nombres[] = "{$estilo}-{$emision}.{$extension}";
                }
            }
        }

        return $nombres;
    }

    public static function esPrincipal(string $nombre): bool
    {
        return ! Str::startsWith($nombre, 'complementario-');
    }
}
