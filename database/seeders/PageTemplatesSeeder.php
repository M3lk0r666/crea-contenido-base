<?php

namespace Database\Seeders;

use App\Models\PageTemplate;
use Illuminate\Database\Seeder;

/**
 * Plantillas de arranque.
 *
 * Se siembran con firstOrCreate: si alguien las ajustó, se respetan. Para
 * recuperar el texto original de una, basta con borrarla y volver a sembrar.
 */
class PageTemplatesSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->plantillas() as $posicion => $plantilla) {
            PageTemplate::firstOrCreate(
                ['slug' => $plantilla['slug']],
                $plantilla + ['position' => $posicion]
            );
        }

        $this->command?->info('Plantillas de página: '.PageTemplate::count().'.');
    }

    /** @return array<int, array<string, mixed>> */
    private function plantillas(): array
    {
        return [
            [
                'slug' => 'procedimiento-base',
                'name' => 'Procedimiento (base)',
                'description' => 'La estructura mínima de cualquier tarea: qué se necesita, los pasos y cómo confirmar que quedó.',
                'project_type' => null,
                'is_default' => true,
                'body_md' => <<<'MD'
## Antes de empezar
- Dato o permiso que hace falta tener a la mano.
- Dónde se hace: nombre del portal o del equipo.

## Pasos
![Describe lo que se ve en la captura](imagenes/ejemplo.png)
1. Primer paso, empezando con el verbo: **Abrir**, **Seleccionar**, **Escribir**.
2. Segundo paso.
3. Presionar **Guardar**.

## Verificar
- Qué se debe ver cuando el procedimiento salió bien.

> **Importante:** lo que puede salir mal y cómo evitarlo.
MD,
            ],
            [
                'slug' => 'guia-rapida-equipo',
                'name' => 'Guía rápida de un equipo',
                'description' => 'Para quien usa el aparato todos los días: una acción por bloque, con la foto del equipo.',
                'project_type' => 'guia',
                'is_default' => false,
                'body_md' => <<<'MD'
## Para qué sirve
Una línea que diga qué resuelve esta tarjeta.

## Cómo se hace
![Teclas del equipo](imagenes/ejemplo.png)
1. Presionar la tecla **…**.
2. Marcar la extensión.
3. Colgar.

## Si algo no funciona
- Síntoma más común y qué revisar primero.

> **Nota:** detalle que conviene saber pero no detiene la tarea.
MD,
            ],
            [
                'slug' => 'referencia-tabla',
                'name' => 'Página de referencia (tabla)',
                'description' => 'Datos que se consultan, no pasos: rangos, códigos, equivalencias.',
                'project_type' => 'referencia',
                'is_default' => false,
                'body_md' => <<<'MD'
Para qué sirve esta tabla y cuándo consultarla.

| Concepto | Valor | Notas |
|---|---|---|
| Primer dato | 000 | |
| Segundo dato | 000 | |

> **Importante:** quién mantiene estos datos y cada cuándo se revisan.
MD,
            ],
            [
                'slug' => 'solucion-de-problemas',
                'name' => 'Solución de un problema',
                'description' => 'Cuando lo que se documenta es una falla: síntoma, causa y qué hacer.',
                'project_type' => null,
                'is_default' => false,
                'body_md' => <<<'MD'
## Qué se ve
Cómo se manifiesta el problema, con las palabras que usaría quien lo reporta.

## Por qué pasa
La causa más común, en una o dos líneas.

## Cómo se corrige
![Dónde se revisa](imagenes/ejemplo.png)
1. Primer paso de la revisión.
2. Qué cambiar.

## Si sigue igual
- A quién escalar y qué datos llevar.
MD,
            ],
            [
                'slug' => 'en-blanco',
                'name' => 'Página en blanco',
                'description' => 'Sin estructura previa, para escribir desde cero.',
                'project_type' => null,
                'is_default' => false,
                'body_md' => '',
            ],
        ];
    }
}
