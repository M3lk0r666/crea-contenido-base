<?php

namespace App\Livewire\Concerns;

/**
 * El aspecto Editorial Sand para las tablas de rappasoft (fase 6.3.4,
 * DESIGN_SYSTEM §8.5).
 *
 * Solo cambia clases: búsqueda, orden, filtros, paginación, consultas,
 * columnas y exportación siguen siendo los del paquete y de cada tabla.
 * Cada tabla lo aplica llamando a aplicarEstiloDeTabla() dentro de
 * configure().
 *
 * Lo que el paquete no deja configurar (botón «Filtros», paginación, la «x»
 * del buscador, el mensaje de tabla vacía, los selectores de los filtros) se
 * pinta desde resources/css/app.css con reglas acotadas a .ui-tabla, la
 * clase que este trait pone en el contenedor del componente. No se publicó
 * ninguna vista del paquete (rappasoft/laravel-livewire-tables 3.7.3).
 *
 * Ojo con el paquete: para quitar sus colores y medidas por omisión hay que
 * apagar a la vez 'default', 'default-colors' y 'default-styling'.
 */
trait EstiloDeTabla
{
    private const SIN_DEFAULTS = ['default' => false, 'default-colors' => false, 'default-styling' => false];

    protected function aplicarEstiloDeTabla(): void
    {
        // El id es el mismo que el paquete pone por omisión; solo se agrega la clase.
        $this->setComponentWrapperAttributes([
            'id' => 'datatable-'.$this->getId(),
            'class' => 'ui-tabla',
        ])
            ->setTableWrapperAttributes(self::SIN_DEFAULTS + [
                'class' => 'relative overflow-x-auto rounded-ui border border-ui-border bg-ui-surface',
            ])
            ->setTableAttributes(self::SIN_DEFAULTS + [
                'class' => 'min-w-full text-left text-ui-body-sm',
            ])
            ->setTheadAttributes(self::SIN_DEFAULTS + [
                'class' => 'border-b border-ui-border bg-ui-background',
            ])
            ->setTbodyAttributes(self::SIN_DEFAULTS + [
                'class' => 'divide-y divide-ui-border bg-ui-surface',
            ])
            // Encabezados en mayúsculas de oración (D-06). La columna
            // «Acciones» va alineada a la derecha, como sus botones.
            ->setThAttributes(fn ($columna) => self::SIN_DEFAULTS + [
                'class' => 'whitespace-nowrap px-3 py-2 text-ui-label-md text-ui-on-surface-muted first:pl-5 last:pr-5'
                    .($columna->getTitle() === 'Acciones' ? ' text-right' : ''),
            ])
            ->setThSortButtonAttributes(fn () => self::SIN_DEFAULTS + [
                'class' => 'group flex items-center gap-1 rounded-ui-xs text-ui-label-md text-ui-on-surface-muted transition-colors duration-ui-state hover:text-ui-on-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary',
            ])
            // Las filas conservan las clases del paquete: de ahí sale el «hidden»
            // de la fila desplegable de las columnas plegadas en celular. Su
            // rayado alterno se anula en app.css (.rappasoft-striped-row).
            ->setTrAttributes(fn () => [
                'class' => 'group transition-colors duration-ui-state',
            ])
            ->setTdAttributes(fn () => self::SIN_DEFAULTS + [
                'class' => 'px-3 py-2.5 align-middle text-ui-body-sm text-ui-on-surface first:pl-5 last:pr-5',
            ])
            ->setSearchFieldAttributes(self::SIN_DEFAULTS + [
                'class' => 'ui-control ui-control-buscador',
            ])
            ->setPerPageFieldAttributes([
                'default-colors' => false,
                'default-styling' => false,
                'class' => 'ui-control',
                // Fase 7.0 (accesibilidad): el selector no tenía nombre accesible.
                'aria-label' => 'Filas por página',
            ])
            ->setSortingPillsItemAttributes(self::SIN_DEFAULTS + [
                'class' => 'inline-flex h-6 items-center gap-1 rounded-ui-xs bg-ui-primary-soft px-2 text-ui-label-md text-ui-on-primary-soft',
            ])
            ->setSortingPillsClearSortButtonAttributes(self::SIN_DEFAULTS + [
                'class' => 'ml-0.5 inline-flex h-4 w-4 items-center justify-center rounded-ui-xs text-ui-on-primary-soft hover:bg-ui-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary',
            ])
            ->setSortingPillsClearAllButtonAttributes(self::SIN_DEFAULTS + [
                'class' => 'rounded-ui-xs text-ui-label-md text-ui-on-surface-muted hover:text-ui-primary-text focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary',
            ])
            ->setFilterPillsItemAttributes(self::SIN_DEFAULTS + [
                'class' => 'inline-flex h-6 items-center gap-1 rounded-ui-xs bg-ui-primary-soft px-2 text-ui-label-md text-ui-on-primary-soft',
            ])
            ->setFilterPillsResetFilterButtonAttributes(self::SIN_DEFAULTS + [
                'class' => 'ml-0.5 inline-flex h-4 w-4 items-center justify-center rounded-ui-xs text-ui-on-primary-soft hover:bg-ui-surface-secondary focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary',
            ])
            ->setFilterPillsResetAllButtonAttributes(self::SIN_DEFAULTS + [
                'class' => 'rounded-ui-xs text-ui-label-md text-ui-on-surface-muted hover:text-ui-primary-text focus:outline-none focus-visible:ring-2 focus-visible:ring-ui-primary',
            ]);
    }
}
