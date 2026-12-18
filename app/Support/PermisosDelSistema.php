<?php

namespace App\Support;

/**
 * Qué puede hacer cada rol, en los términos en que se administra desde
 * /admin/roles. Cada casilla de esa pantalla es un permiso real: las políticas
 * lo consultan, así que quitarlo bloquea la acción en el portal.
 *
 * **Aquí solo está lo que un rol puede recibir de verdad.** La
 * administración del sistema —usuarios, configuración de la empresa y los
 * propios roles— es exclusiva de admin: sus pantallas están tras
 * «role:admin» en routes/admin.php, y el admin entra por Gate::before sin
 * necesitar permisos sueltos. Ofrecer esas casillas aquí sería mentir: se
 * podrían marcar y no harían nada.
 *
 * Tampoco hay reglas de pertenencia: desde el 27/11/2026 todo el que entra
 * al panel alcanza todos los clientes y proyectos. El interruptor de eso es
 * «User::veTodoElContenido()».
 */
class PermisosDelSistema
{
    /** Columnas de la matriz. */
    public const ACCIONES = [
        'ver' => 'Ver',
        'crear' => 'Crear',
        'editar' => 'Editar',
        'eliminar' => 'Eliminar',
    ];

    /** Filas de la matriz: módulo => etiqueta y nota de ayuda. */
    public const MODULOS = [
        'clientes' => [
            'etiqueta' => 'Clientes',
            'ayuda' => 'Fichas de cada cliente y sus datos de contacto.',
        ],
        'proyectos' => [
            'etiqueta' => 'Proyectos',
            'ayuda' => 'Manuales, guías y tutoriales. Todos los ve quien entra al panel.',
        ],
        'contenido' => [
            'etiqueta' => 'Contenido',
            'ayuda' => 'Secciones, categorías y páginas dentro de un proyecto.',
        ],
    ];

    /** Lo que no encaja en la matriz. */
    public const ESPECIALES = [
        'documentos.previsualizar' => 'Ver la vista previa del documento',
        'construcciones.generar' => 'Construir el documento que se entrega',
        'construcciones.descargar' => 'Descargar los documentos construidos',
        'proyectos.importar' => 'Importar carpetas del generador anterior',
    ];

    /** El rol que siempre puede todo y no se edita desde la pantalla. */
    public const ROL_TOTAL = 'admin';

    /**
     * Los roles que el sistema siembra y da por existentes.
     *
     * No se eliminan desde la pantalla: hay código que los supone —el alta de
     * usuarios arranca en «creador», y «admin» es el atajo de Gate::before—.
     */
    public const ROLES_SEMBRADOS = [self::ROL_TOTAL, 'creador', CuentaProtegida::ROL];

    /**
     * Roles que la pantalla de roles no muestra ni modifica (fase 6.7.1.1).
     * «super-admin» no tiene permisos propios: su acceso viene del rol admin
     * que la cuenta también tiene, y se administra solo desde consola.
     */
    public const ROLES_OCULTOS = [CuentaProtegida::ROL];

    /** @return array<int, string> todos los permisos, en el orden en que se muestran */
    public static function todos(): array
    {
        $permisos = [];

        foreach (array_keys(self::MODULOS) as $modulo) {
            foreach (array_keys(self::ACCIONES) as $accion) {
                $permisos[] = "{$modulo}.{$accion}";
            }
        }

        return array_merge($permisos, array_keys(self::ESPECIALES));
    }

    public static function etiqueta(string $permiso): string
    {
        if (isset(self::ESPECIALES[$permiso])) {
            return self::ESPECIALES[$permiso];
        }

        [$modulo, $accion] = array_pad(explode('.', $permiso, 2), 2, '');

        return (self::ACCIONES[$accion] ?? $accion).' '.mb_strtolower(self::MODULOS[$modulo]['etiqueta'] ?? $modulo);
    }

    /** Lo que trae un rol recién creado o recién sembrado. */
    public static function porOmision(string $rol): array
    {
        return match ($rol) {
            self::ROL_TOTAL => self::todos(),
            /*
             * Leer sin tocar: para quien revisa el contenido o lo consulta,
             * sin que pueda cambiarlo. Es el punto de partida que ofrece la
             * pantalla de roles al crear uno nuevo.
             */
            'consulta' => [
                'clientes.ver',
                'proyectos.ver',
                'contenido.ver',
                'documentos.previsualizar',
                'construcciones.descargar',
            ],
            /*
              * Todo lo que el sistema sabe hacer con documentos. Lo único
              * que no alcanza un creador es la administración —usuarios,
              * configuración y roles—, que no está en este catálogo
              * porque es exclusiva de admin.
              */
            'creador' => self::todos(),
            default => [],
        };
    }
}
