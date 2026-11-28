<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Livewire\Features\SupportAutoInjectedAssets\SupportAutoInjectedAssets;
use Rappasoft\LaravelLivewireTables\Features\AutoInjectRappasoftAssets;
use Symfony\Component\HttpFoundation\Response;

/**
 * El documento se entrega tal cual se arma.
 *
 * Livewire y Rappasoft agregan sus propios <link> y <script> a cualquier
 * respuesta HTML del sistema. Eso está bien en el panel, pero el documento
 * tiene que abrirse con doble clic en la computadora del cliente, sin red:
 * cualquier archivo externo que se cuele ahí no existiría.
 *
 * Las dos banderas se restauran en terminate(), que corre después de que
 * los paquetes revisan la respuesta, para no afectar al resto del panel.
 */
class DocumentoSinInyecciones
{
    private bool $livewire = true;

    private bool $tablas = true;

    private bool $tablasTerceros = true;

    public function handle(Request $request, Closure $next): Response
    {
        $this->livewire = config('livewire.inject_assets', true);
        config(['livewire.inject_assets' => false]);
        SupportAutoInjectedAssets::$forceAssetInjection = false;

        if (class_exists(AutoInjectRappasoftAssets::class)) {
            $this->tablas = AutoInjectRappasoftAssets::$shouldInjectRappasoftAssets;
            $this->tablasTerceros = AutoInjectRappasoftAssets::$shouldInjectRappasoftThirdPartyAssets;

            AutoInjectRappasoftAssets::$shouldInjectRappasoftAssets = false;
            AutoInjectRappasoftAssets::$shouldInjectRappasoftThirdPartyAssets = false;
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        config(['livewire.inject_assets' => $this->livewire]);

        if (class_exists(AutoInjectRappasoftAssets::class)) {
            AutoInjectRappasoftAssets::$shouldInjectRappasoftAssets = $this->tablas;
            AutoInjectRappasoftAssets::$shouldInjectRappasoftThirdPartyAssets = $this->tablasTerceros;
        }
    }
}
