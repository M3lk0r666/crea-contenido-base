<?php

use App\Http\Middleware\DocumentoSinInyecciones;
use App\Models\Client;
use App\Models\Page;
use App\Models\Project;
use App\Services\Ayuda\GuiaDeEscritura;
use App\Services\Documento\ArmadorDeDocumento;
use App\Services\Documento\OpcionesDeArmado;
use App\Services\Documento\PlantillaDelDocumento;
use App\Services\Estilo\CatalogoDeEstilos;
use App\Services\Panel\ResumenDelPanel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Rutas del panel (prefijo /admin, nombres admin.*)
|--------------------------------------------------------------------------
| Registradas en bootstrap/app.php con los middleware de sesión de Jetstream.
| Entra quien tenga algún permiso, sea cual sea su rol: los roles se crean
| desde el portal y una lista fija aquí dejaría fuera a los nuevos.
*/

Route::middleware('can:acceder-al-panel')->group(function () {
    Route::get('/', fn (ResumenDelPanel $resumen) => view('admin.dashboard', [
        'resumen' => $resumen->para(auth()->user()),
    ]))->name('dashboard');

    // Guía de escritura para quien redacta el contenido
    Route::get('como-escribir', function (GuiaDeEscritura $guia) {
        return view('admin.ayuda.escribir', $guia->contenido());
    })->name('ayuda.escribir');

    /*
     * La miniatura del selector de estilos.
     *
     * Vive en la carpeta del estilo, que no es pública, así que se sirve
     * desde aquí. Se cachea un día: solo cambia cuando se regenera.
     */
    Route::get('estilos/{estilo}/miniatura', function (string $estilo, CatalogoDeEstilos $catalogo) {
        abort_unless($catalogo->existe($estilo), 404);

        $ruta = $catalogo->resolver($estilo)->miniatura();

        abort_if($ruta === null, 404);

        return response()->file($ruta, ['Cache-Control' => 'private, max-age=86400']);
    })->name('estilos.miniatura');

    // Clientes
    Route::get('clientes', fn () => view('admin.clients.index'))
        ->can('viewAny', Client::class)
        ->name('clients.index');

    // Lista de clientes en CSV (abre en Excel: BOM y punto y coma). Va antes
    // de clientes/{client} para que «exportar» no se tome como un slug.
    Route::get('clientes/exportar', function () {
        $clientes = Client::query()->withCount('projects')->orderBy('name')->get();

        return response()->streamDownload(function () use ($clientes) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF");
            fputcsv($salida, ['Cliente', 'Slug', 'Contacto', 'Correo', 'Teléfono', 'Proyectos', 'Estado', 'Alta'], ';');

            foreach ($clientes as $c) {
                fputcsv($salida, [
                    $c->name, $c->slug, $c->contact_name, $c->contact_email, $c->contact_phone,
                    $c->projects_count, $c->is_active ? 'Activo' : 'Inactivo', $c->created_at?->format('Y-m-d'),
                ], ';');
            }

            fclose($salida);
        }, 'clientes-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    })->can('viewAny', Client::class)->name('clients.export');

    Route::get('clientes/{client}', function (Client $client) {
        return view('admin.clients.show', ['client' => $client]);
    })->can('view', 'client')->name('clients.show');

    // Proyectos
    Route::get('proyectos', fn () => view('admin.projects.index'))
        ->can('viewAny', Project::class)
        ->name('projects.index');

    Route::get('proyectos/{project}', function (Project $project) {
        return view('admin.projects.show', ['project' => $project->load('client', 'creators')]);
    })->can('view', 'project')->name('projects.show');

    // Contenido del proyecto: secciones, categorías y páginas
    Route::get('proyectos/{project}/contenido', function (Project $project) {
        return view('admin.content.index', ['project' => $project->load('client')]);
    })->can('editContent', 'project')->name('projects.content');

    // Vista previa del documento completo, tal como lo verá el cliente
    Route::get('proyectos/{project}/vista-previa', function (
        Project $project,
        Request $peticion,
        ArmadorDeDocumento $armador,
        PlantillaDelDocumento $plantilla,
    ) {
        $borradores = $peticion->boolean('borradores', true);

        // ?estilo=gitmanual deja comparar estilos con el contenido real
        // antes de guardar la decisión en el proyecto.
        $documento = $armador->armar(
            $project,
            OpcionesDeArmado::paraVistaPrevia($borradores),
            $peticion->string('estilo')->toString() ?: null,
        );

        return response($plantilla->html($documento, [
            'accionesPrevia' => [
                [
                    'texto' => $borradores ? 'Ver solo lo publicado' : 'Incluir borradores',
                    'href' => route('admin.projects.preview', [
                        'project' => $project->id,
                        'borradores' => $borradores ? 0 : 1,
                    ]),
                ],
                [
                    'texto' => '← Volver al contenido',
                    'href' => route('admin.projects.content', $project->id),
                ],
            ],
        ]));
    })->middleware(DocumentoSinInyecciones::class)
        ->can('preview', 'project')
        ->name('projects.preview');

    Route::get('construcciones', fn () => view('admin.builds.index'))
        ->can('viewAny', App\Models\Build::class)
        ->name('builds.index');

    // El entregable vive en un disco privado: se baja por aquí, con permiso.
    Route::get('construcciones/{build}/descargar', function (App\Models\Build $build) {
        abort_unless($build->estaLista(), 404, 'El archivo de esta construcción ya no está en el servidor.');

        return Storage::disk('builds')->download($build->disk_path, $build->filename);
    })->can('download', 'build')->name('builds.download');

    // Editor del contenido de una página
    Route::get('paginas/{page}/editar', function (Page $page) {
        return view('admin.content.editor', ['page' => $page->load('section.project.client', 'category')]);
    })->can('update', 'page')->name('pages.edit');
});

// Exclusivo del administrador.
Route::middleware('role:admin')->group(function () {
    Route::get('usuarios', fn () => view('admin.users.index'))->name('users.index');

    Route::get('configuracion', fn () => view('admin.settings.index'))->name('settings.index');

    Route::get('roles', fn () => view('admin.roles.index'))->name('roles.index');
});
