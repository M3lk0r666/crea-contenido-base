<?php

namespace App\Services\Documento;

use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Markdown\MarkdownRenderer;
use App\Services\Media\AlmacenDeLogos;
use App\Services\Media\BibliotecaDeMedios;
use App\Services\Media\OptimizadorDeImagen;
use App\Services\Estilo\CatalogoDeEstilos;
use App\Services\Variables\VariablesDelProyecto;

/**
 * Arma el documento completo a partir de la base de datos.
 *
 * Produce la misma estructura para la vista previa y para el archivo que se
 * entrega al cliente, de modo que lo que se revisa es lo que se entrega.
 */
class ArmadorDeDocumento
{
    public function __construct(
        private readonly MarkdownRenderer $motor,
        private readonly BibliotecaDeMedios $biblioteca,
        private readonly AlmacenDeLogos $logos,
        private readonly AjustesDelSistema $ajustes,
        private readonly OptimizadorDeImagen $optimizador,
        private readonly VariablesDelProyecto $variables,
        private readonly CatalogoDeEstilos $estilos,
    ) {}

    public function armar(
        Project $project,
        ?OpcionesDeArmado $opciones = null,
        /** Fuerza un estilo distinto al del proyecto, para comparar en la vista previa. */
        ?string $forzarEstilo = null,
    ): DocumentoArmado
    {
        $opciones ??= new OpcionesDeArmado;

        // Imágenes y adjuntos se buscan igual: en los medios del proyecto.
        $resolvedor = $this->resolvedor($project, $opciones);
        $motor = $this->motor->conImagenes($resolvedor)->conAdjuntos($resolvedor);

        // Los datos que cambian entre documentos: {{sede}} y compañía.
        $valores = $this->variables->de($project);
        $cambiar = fn (?string $texto) => $this->variables->aplicar($texto, $valores);

        $secciones = [];
        $avisos = [];
        $enlacesRotos = [];
        $totalPaginas = 0;

        $consulta = $project->sections()->with([
            'categories',
            'pages.category',
            'featuredPages',
        ])->get();

        foreach ($consulta as $seccion) {
            $paginas = $this->paginasDe($seccion, $opciones);

            if ($paginas->isEmpty() && ! $seccion->description) {
                // Una sección sin nada que mostrar no llega al documento,
                // salvo que esté marcada como "en preparación" a propósito.
                if ($seccion->estaActiva()) {
                    $avisos[] = "La sección «{$seccion->name}» no tiene páginas publicadas.";

                    continue;
                }
            }

            $paginasArmadas = [];

            foreach ($paginas as $pagina) {
                $titulo = $cambiar($pagina->title);
                $resultado = $motor->render($cambiar($pagina->body_md));

                foreach ($resultado->avisos as $aviso) {
                    $avisos[] = "{$titulo}: {$aviso}";
                }

                // Una variable sin valor llegaría al cliente como «{{sede}}».
                $sinValor = $this->variables->faltantes(
                    implode(' ', [$pagina->title, $pagina->summary, $pagina->portal_path, $pagina->body_md]),
                    $valores
                );

                foreach ($sinValor as $nombre) {
                    $avisos[] = "{$titulo}: la variable «{{{$nombre}}}» no tiene valor en este proyecto.";
                }

                // Se juntan por destino, no por página: el mismo enlace roto
                // suele estar en media docena de páginas y lo que hay que
                // arreglar es el destino, una sola vez.
                foreach ($resultado->enlaces as $referencia) {
                    if (! $this->referenciaExiste($project, $referencia)) {
                        $enlacesRotos[$referencia][] = $titulo;
                    }
                }

                $paginasArmadas[] = [
                    'id' => $pagina->slug,
                    'titulo' => $titulo,
                    'titulo_menu' => $cambiar($pagina->tituloDeMenu()),
                    'categoria' => $cambiar($pagina->category?->name ?? 'General'),
                    'ruta' => $cambiar($pagina->portal_path),
                    'resumen' => $cambiar($pagina->summary),
                    'etiquetas' => implode(' ', $pagina->etiquetas()),
                    'borrador' => $pagina->esBorrador(),
                    'actualizado' => $pagina->reviewed_at?->format('d/m/Y'),
                    'html' => $resultado->html,
                    'texto' => $this->soloTexto($resultado->html),
                ];

                $totalPaginas++;
            }

            // Orden de categorías: el definido, y al final las que aparezcan sueltas.
            $categorias = $seccion->categories->pluck('name')->all();

            foreach ($paginasArmadas as $pagina) {
                if (! in_array($pagina['categoria'], $categorias, true)) {
                    $categorias[] = $pagina['categoria'];
                }
            }

            $secciones[] = [
                'id' => $seccion->slug,
                'nombre' => $seccion->name,
                'descripcion' => $seccion->description,
                'estado' => $seccion->status->etiquetaPublica(),
                'activa' => $seccion->estaActiva(),
                'ejemplo' => $seccion->search_placeholder,
                'categorias' => array_values(array_filter(
                    $categorias,
                    fn (string $c) => collect($paginasArmadas)->contains('categoria', $c)
                )),
                'frecuentes' => $seccion->featuredPages
                    ->filter(fn (Page $p) => collect($paginasArmadas)->contains('id', $p->slug))
                    ->map(fn (Page $p) => $p->slug)
                    ->values()
                    ->all(),
                'paginas' => $paginasArmadas,
            ];
        }

        foreach ($enlacesRotos as $referencia => $paginas) {
            $avisos[] = $this->avisoDeEnlaceRoto((string) $referencia, $paginas);
        }

        // El estilo puede haberse renombrado o quitado: el documento se
        // construye igual, con el predeterminado, pero se dice.
        $pedido = $forzarEstilo ?: $project->estiloEfectivo();
        $estilo = $this->estilos->resolver($pedido);

        if (filled($pedido) && $pedido !== $estilo->id) {
            $avisos[] = "El estilo «{$pedido}» ya no está instalado; se usó «{$estilo->nombre}».";
        }

        return new DocumentoArmado(
            proyecto: $project,
            secciones: $secciones,
            totalPaginas: $totalPaginas,
            avisos: $avisos,
            opciones: $opciones,
            medios: $opciones->imagenes === 'url' ? [] : $this->mediosUsados($project, $secciones),
            logoIzquierdo: $this->logo($this->ajustes->obtener('empresa_logo'), $opciones),
            logoDerecho: $this->logo($project->client?->logo_path, $opciones),
            pie: data_get($project->settings, 'pie') ?: $this->ajustes->pieDeDocumento(),
            tipografia: $project->tipografiaEfectiva(),
            estilo: $estilo,
            titulo: $cambiar($project->name),
            subtitulo: $cambiar($project->subtitle),
        );
    }

    /**
     * Un solo aviso por destino roto, diciendo desde dónde se apunta.
     *
     * @param  array<int, string>  $paginas  títulos que enlazan ahí, con repeticiones
     */
    private function avisoDeEnlaceRoto(string $referencia, array $paginas): string
    {
        $paginas = array_values(array_unique($paginas));
        $cuantas = count($paginas);

        $desde = $cuantas > 3
            ? implode(', ', array_slice($paginas, 0, 3))." y ".($cuantas - 3)." más"
            : implode(', ', $paginas);

        return "El enlace «#{$referencia}» no lleva a ninguna página publicada; "
            .($cuantas === 1 ? 'se usa en' : "lo usan {$cuantas} páginas:")." {$desde}.";
    }

    /**
     * El logo tal como lo necesita el destino: una dirección para el navegador
     * o el archivo dentro del HTML cuando el documento se entrega.
     */
    private function logo(?string $ruta, OpcionesDeArmado $opciones): ?string
    {
        if (blank($ruta)) {
            return null;
        }

        return $opciones->imagenes === 'url'
            ? $this->logos->url($ruta)
            : $this->logos->incrustado($ruta);
    }

    /** @return \Illuminate\Support\Collection<int, Page> */
    private function paginasDe(Section $seccion, OpcionesDeArmado $opciones)
    {
        return $seccion->pages
            ->when(! $opciones->incluirBorradores, fn ($p) => $p->reject(fn (Page $pag) => $pag->esBorrador()))
            ->values();
    }

    /** Cómo se escribe la dirección de cada imagen según el destino. */
    private function resolvedor(Project $project, OpcionesDeArmado $opciones): callable
    {
        if ($opciones->imagenes === 'url') {
            return $this->biblioteca->resolvedorDeUrls($project);
        }

        $indice = $this->biblioteca->indice($project);

        $normalizar = fn (string $ruta) => $this->biblioteca->normalizar($ruta);

        // En la carpeta, la ruta del Markdown es la ruta real del archivo.
        if ($opciones->imagenes === 'carpeta') {
            return function (string $ruta) use ($indice, $normalizar): string {
                $ruta = $normalizar($ruta);

                return isset($indice[$ruta]) ? $ruta : '';
            };
        }

        // Incrustada: el archivo viaja dentro del HTML.
        return function (string $ruta) use ($indice, $normalizar, $opciones): string {
            $ruta = $normalizar($ruta);
            $medio = $indice[$ruta] ?? null;

            if (! $medio) {
                return '';
            }

            $mime = $medio->mime ?: 'image/png';
            $contenido = $medio->contenido();

            if ($opciones->anchoMaximoImagen && $medio->esImagen()) {
                $contenido = $this->optimizador->comprimirContenido($contenido, $mime, $opciones->anchoMaximoImagen);
            }

            return 'data:'.$mime.';base64,'.base64_encode($contenido);
        };
    }

    private function referenciaExiste(Project $project, string $referencia): bool
    {
        [$seccion, $pagina] = array_pad(explode('/', $referencia, 2), 2, null);

        return Page::whereHas('section', fn ($q) => $q
            ->where('project_id', $project->id)
            ->where('slug', $seccion)
        )->where('slug', $pagina)->exists();
    }

    /** Texto plano de la página, para que el buscador del documento no indexe etiquetas. */
    private function soloTexto(string $html): string
    {
        $texto = preg_replace('/<[^>]+>/', ' ', $html) ?? '';

        return trim(preg_replace('/\s+/', ' ', html_entity_decode($texto, ENT_QUOTES | ENT_HTML5, 'UTF-8')) ?? '');
    }

    /**
     * Archivos que hay que copiar cuando el documento se entrega como carpeta.
     *
     * @param  array<int, array<string, mixed>>  $secciones
     * @return array<string, \App\Models\Media>
     */
    private function mediosUsados(Project $project, array $secciones): array
    {
        $indice = $this->biblioteca->indice($project);
        $usados = [];

        foreach ($secciones as $seccion) {
            foreach ($seccion['paginas'] as $pagina) {
                preg_match_all('/(?:src|href)="([^"]+)"/', $pagina['html'], $coincidencias);

                foreach ($coincidencias[1] as $ruta) {
                    if (isset($indice[$ruta])) {
                        $usados[$ruta] = $indice[$ruta];
                    }
                }
            }
        }

        return $usados;
    }
}
