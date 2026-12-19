<?php

namespace Tests\Soporte\ReferenciaDocumental;

use App\Enums\OutputMode;
use App\Enums\PageStatus;
use App\Enums\ProjectStatus;
use App\Enums\ProjectType;
use App\Enums\SectionStatus;
use App\Models\Category;
use App\Models\Client;
use App\Models\Page;
use App\Models\Project;
use App\Models\Section;
use App\Models\User;
use App\Services\Ajustes\AjustesDelSistema;
use App\Services\Media\AlmacenDeLogos;
use App\Services\Media\BibliotecaDeMedios;
use Illuminate\Http\UploadedFile;

/**
 * Fase 8.0.1 (P-06) · Datos permanentes de «referencia-documental-v1».
 *
 * Todo es ficticio y sale de este archivo: empresas, cliente, proyecto,
 * secciones, categorías, páginas e imágenes (ImagenesDeReferencia). Se cargan
 * con los mismos servicios que usa el portal (AlmacenDeLogos para los logotipos,
 * BibliotecaDeMedios para las imágenes), sin factories aleatorias.
 *
 * Cambiar cualquier cosa de aquí cambia la referencia: exige subir la versión
 * (referencia-documental-v2), regenerar el manifiesto con autorización y
 * explicar el porqué (R-82).
 */
final class DatosDeReferencia
{
    public const VERSION_DE_DATOS = 1;

    /** Emisora A: horizontal; emisora B: vertical; «sin logotipo» = A sin logo. */
    public const EMISORES = [
        1 => ['nombre' => 'Aurora Datos Ficticios', 'sitio' => 'https://aurora.ejemplo.test', 'correo' => 'contacto@aurora.ejemplo.test',
            'telefono' => '55 0000 0001', 'color' => '#0B57D0', 'pie' => 'Aurora Datos Ficticios · documento de referencia', 'imagen' => 'logo-horizontal'],
        2 => ['nombre' => 'Bosque Norte Ficticio', 'sitio' => 'https://bosque.ejemplo.test', 'correo' => 'hola@bosque.ejemplo.test',
            'telefono' => '55 0000 0002', 'color' => '#2E7D32', 'pie' => 'Bosque Norte Ficticio · documento de referencia', 'imagen' => 'logo-vertical'],
    ];

    public static function crear(string $carpetaTemporal): Project
    {
        $autora = User::create([
            'name' => 'Persona Autora Ficticia', 'email' => 'autora@referencia.ejemplo.test',
            'password' => 'no-se-usa-para-entrar', 'email_verified_at' => now(),
        ]);

        $logos = app(AlmacenDeLogos::class);
        $subir = function (string $imagen) use ($carpetaTemporal): UploadedFile {
            $ruta = "{$carpetaTemporal}/{$imagen}.png";
            file_put_contents($ruta, ImagenesDeReferencia::png($imagen));

            return new UploadedFile($ruta, "{$imagen}.png", 'image/png', null, true);
        };

        $ajustes = app(AjustesDelSistema::class);
        foreach (self::EMISORES as $numero => $datos) {
            $logo = $logos->guardar($subir($datos['imagen']), "emisor{$numero}");
            $ajustes->guardarEmisor($numero, [...array_diff_key($datos, ['imagen' => 0]), 'logo' => $logo]);
        }
        $ajustes->guardar(['emisor_activo' => '1']);
        $ajustes->olvidar();

        $cliente = Client::create([
            'name' => 'Cooperativa Ficticia del Valle', 'slug' => 'cooperativa-ficticia-del-valle',
            'logo_path' => $logos->guardar($subir('logo-cuadrado'), 'cliente'),
            'contact_name' => 'Contacto Ficticio', 'contact_email' => 'contacto@valle.ejemplo.test',
            'contact_phone' => '55 0000 0003', 'is_active' => true,
        ]);

        $proyecto = Project::create([
            'client_id' => $cliente->id,
            'name' => 'Guía de Operación de Referencia — {{sede}}',
            'slug' => 'guia-de-operacion-de-referencia',
            'type' => ProjectType::Guia,
            'subtitle' => 'Manual ficticio para comprobar el motor documental',
            'description' => 'Proyecto de la referencia documental permanente (8.0.1).',
            'version' => '1.0',
            'output_filename' => 'Guia-de-Referencia.html',
            'output_mode' => OutputMode::SelfContained,
            'status' => ProjectStatus::EnEdicion,
            'created_by' => $autora->id,
            'settings' => ['pie' => 'Documento ficticio · referencia-documental-v1', 'variables' => ['sede' => 'Sede Norte', 'extension' => '4021']],
        ]);

        $biblioteca = app(BibliotecaDeMedios::class);
        foreach (['captura-panel', 'diagrama-transparente'] as $imagen) {
            $ruta = "{$carpetaTemporal}/{$imagen}.png";
            file_put_contents($ruta, ImagenesDeReferencia::png($imagen));
            $biblioteca->guardarDesdeArchivo($proyecto, $ruta, "imagenes/{$imagen}.png", $autora->id);
        }
        $adjunto = "{$carpetaTemporal}/tarifas-ficticias.pdf";
        file_put_contents($adjunto, self::pdfMinimo());
        $biblioteca->guardarDesdeArchivo($proyecto, $adjunto, 'documentos/tarifas-ficticias.pdf', $autora->id);

        foreach (self::estructura() as $s => [$nombre, $slug, $descripcion, $categorias, $paginas]) {
            $seccion = Section::create([
                'project_id' => $proyecto->id, 'name' => $nombre, 'slug' => $slug, 'description' => $descripcion,
                'status' => SectionStatus::Activa, 'position' => $s + 1,
            ]);
            $idsDeCategoria = [];
            foreach ($categorias as $c => $categoria) {
                $idsDeCategoria[$categoria] = Category::create([
                    'section_id' => $seccion->id, 'name' => $categoria, 'slug' => str($categoria)->slug()->value(), 'position' => $c + 1,
                ])->id;
            }
            foreach ($paginas as $p => [$titulo, $paginaSlug, $categoria, $estado, $cuerpo]) {
                Page::create([
                    'section_id' => $seccion->id, 'category_id' => $categoria ? $idsDeCategoria[$categoria] : null,
                    'title' => $titulo, 'slug' => $paginaSlug, 'summary' => "Resumen ficticio: {$titulo}.",
                    'portal_path' => 'Portal ficticio > '.$nombre, 'tags' => 'referencia, ficticio',
                    'body_md' => $cuerpo, 'status' => $estado, 'position' => $p + 1,
                    'updated_by' => $autora->id, 'reviewed_at' => '2026-11-30',
                ]);
            }
        }

        return $proyecto;
    }

    /** Un PDF mínimo escrito a mano (adjunto ficticio), siempre los mismos bytes. */
    public static function pdfMinimo(): string
    {
        return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
            ."3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 100]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
    }

    /**
     * Secciones, categorías y páginas. Cubre lo que el motor ya admite:
     * encabezados, párrafos cortos y largos, listas, tablas, capturas con pasos,
     * imágenes con transparencia, las notas de TiposDeNota, código, enlaces
     * internos, externos y a adjuntos, variables, acentos, eñes y símbolos,
     * páginas con y sin categoría y un borrador que no debe salir.
     *
     * @return array<int, array{0: string, 1: string, 2: string, 3: array<int, string>, 4: array<int, array{0: string, 1: string, 2: ?string, 3: PageStatus, 4: string}>}>
     */
    public static function estructura(): array
    {
        $largo = str_repeat('La operación diaria de {{sede}} depende de registros claros, revisiones periódicas y '
            .'acuerdos que todas las áreas entienden igual; este párrafo es largo a propósito para que el texto '
            .'ocupe varias líneas, se reparta entre páginas del PDF y permita ver el interlineado del estilo. ', 6);

        return [
            ['Primeros pasos', 'primeros-pasos', 'Lo que hay que saber antes de empezar.', ['Conceptos', 'Acceso'], [
                ['Bienvenida a la guía', 'bienvenida', null, PageStatus::Publicada,
                    "## Para quién es esta guía\n\nEsta guía ficticia explica cómo **operar** el servicio en {{sede}}. "
                    ."Usa *cursivas*, **negritas** y `código en línea`.\n\n### Qué incluye\n\n- Altas y cambios\n- Revisión mensual\n  - Subtarea anidada\n- Respaldo\n\n"
                    ."#### Nivel cuatro\n\nPárrafo corto.\n\n{$largo}\n"],
                ['Conceptos básicos', 'conceptos-basicos', 'Conceptos', PageStatus::Publicada,
                    "## Glosario\n\n| Término | Significado | Ejemplo |\n|---|---|---|\n| Extensión | Número interno | {{extension}} |\n"
                    ."| Cola | Grupo de atención | «Recepción» |\n| Año | Periodo fiscal | 2026 |\n| Señal | Ñandú, pingüino, acción | ¿Sí? ¡No! |\n\n"
                    ."> **Consejo:** guarda el glosario a la mano.\n\n> **Recuerda:** los datos son ficticios.\n"],
                ['Cómo entrar al portal', 'como-entrar', 'Acceso', PageStatus::Publicada,
                    "## Pasos\n\n![Pantalla principal](imagenes/captura-panel.png)\n\n1. Abre el portal.\n2. Escribe tu usuario.\n3. Pulsa **Entrar**.\n\n"
                    ."> **Advertencia:** no compartas tu contraseña.\n\nMás detalles en [la revisión mensual](#operacion/revision-mensual).\n"],
            ]],
            ['Operación', 'operacion', 'Tareas de todos los días.', ['Rutinas'], [
                ['Revisión mensual', 'revision-mensual', 'Rutinas', PageStatus::Publicada,
                    "## Lista de revisión\n\n1. Exporta el reporte.\n2. Compara con el mes anterior.\n3. Registra las diferencias.\n\n"
                    ."```\nreporte exportar --mes 11 --sede \"Sede Norte\"\nreporte comparar --contra 10\n```\n\n"
                    ."> **Detalle técnico:** el reporte usa UTF-8.\n\n> **Comprobación:** el total debe cuadrar.\n"],
                ['Flujo de aprobación', 'flujo-de-aprobacion', null, PageStatus::Publicada,
                    "## Diagrama\n\n![Flujo de aprobación](imagenes/diagrama-transparente.png)\n\nEl diagrama tiene fondo transparente.\n\n"
                    ."Consulta las [tarifas ficticias](documentos/tarifas-ficticias.pdf) y el sitio "
                    ."[de ejemplo](https://www.ejemplo.test/ayuda). También https://www.ejemplo.test/autoenlace.\n\n"
                    ."> **Pendiente:** confirmar el responsable.\n"],
                ['Borrador interno', 'borrador-interno', null, PageStatus::Borrador,
                    "## No debe salir\n\nEste borrador no aparece en ningún entregable.\n"],
            ]],
            ['Solución de problemas', 'solucion-de-problemas', 'Qué hacer cuando algo falla.', [], [
                ['Errores frecuentes', 'errores-frecuentes', null, PageStatus::Publicada,
                    "## Síntomas\n\n| Código | Causa | Acción |\n|---|---|---|\n| E-01 | Sin red | Revisar el cable |\n| E-02 | Clave & usuario | Restablecer |\n"
                    ."| E-03 | < 5 % de batería | Cargar > 1 h |\n\nSímbolos: € ° ± × ÷ © ® ™ — … «» “” ‘’ ü Ü ñ Ñ á é í ó ú.\n\n{$largo}\n"],
            ]],
        ];
    }
}
