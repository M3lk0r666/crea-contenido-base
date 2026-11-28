<?php

namespace App\Services\Paquete;

use App\Services\Estilo\CatalogoDeEstilos;
use App\Models\Client;
use App\Models\Project;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Documento\ArmadorDeDocumento;
use App\Services\Documento\OpcionesDeArmado;
use App\Services\Media\AlmacenDeLogos;

/**
 * Junta varios documentos de un cliente en un solo entregable.
 *
 * Cada documento se arma con el mismo motor de siempre; lo que cambia es que
 * todos comparten una identidad —la del cliente— porque es un solo archivo:
 * mezclar colores distintos por documento se vería como un pegote.
 */
class ArmadorDePaquete
{
    public function __construct(
        private readonly ArmadorDeDocumento $armador,
        private readonly AlmacenDeLogos $logos,
        private readonly AjustesDelSistema $ajustes,
        private readonly CatalogoDeEstilos $estilos,
    ) {}

    /**
     * El paquete siempre lleva todo dentro del archivo.
     *
     * En modo carpeta, dos documentos distintos tendrían una imagen con la
     * misma ruta («imagenes/alta-1.png») y se pisarían. Como además el punto
     * de un paquete es entregar **un** archivo, no hay versión en carpeta.
     *
     * @param  array<int, Project>  $proyectos
     */
    public function armar(
        Client $cliente,
        array $proyectos,
        ?int $anchoMaximoImagen = null,
        ?string $estiloPedido = null,
    ): PaqueteArmado
    {
        $opciones = new OpcionesDeArmado(
            incluirBorradores: false,
            imagenes: 'incrustada',
            vistaPrevia: false,
            anchoMaximoImagen: $anchoMaximoImagen,
        );

        $documentos = [];
        $avisos = [];

        foreach ($proyectos as $proyecto) {
            $documento = $this->armador->armar($proyecto, $opciones);

            // Un documento sin nada publicado no se incluye, pero se avisa.
            if ($documento->estaVacio()) {
                $avisos[] = "«{$proyecto->name}» no tiene páginas publicadas: queda fuera del paquete.";

                continue;
            }

            foreach ($documento->avisos as $aviso) {
                $avisos[] = "{$proyecto->name} · {$aviso}";
            }

            $documentos[] = $documento;
        }

        /*
         * El paquete junta documentos de varios proyectos, que pueden tener
         * estilos distintos. Un solo archivo no puede verse de tres maneras,
         * así que el estilo se elige al armarlo: el paquete es un entregable
         * propio, no es ninguno de los documentos que contiene. Sin elección,
         * el predeterminado. Y tiene que ser uno que sepa mostrar varios
         * documentos a la vez.
         */
        $estilo = $this->estilos->resolver($estiloPedido);

        if (! $estilo->paquete) {
            $conPaquete = $this->estilos->conPaquete()->first();

            if ($conPaquete) {
                $avisos[] = "El estilo «{$estilo->nombre}» no sabe mostrar varios documentos "
                    ."en un archivo; el paquete se armó con «{$conPaquete->nombre}».";
                $estilo = $conPaquete;
            }
        }

        return new PaqueteArmado(
            cliente: $cliente,
            documentos: $documentos,
            tipografia: null,
            estilo: $estilo,
            logoIzquierdo: $this->logo($this->ajustes->obtener('empresa_logo'), $opciones),
            logoDerecho: $this->logo($cliente->logo_path, $opciones),
            pie: $this->ajustes->pieDeDocumento(),
            avisos: $avisos,
        );
    }

    private function logo(?string $ruta, OpcionesDeArmado $opciones): ?string
    {
        return blank($ruta) ? null : $this->logos->incrustado($ruta);
    }
}
