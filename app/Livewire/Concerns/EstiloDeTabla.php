<?php

namespace App\Livewire\Concerns;

/**
 * El aspecto «Creador Studio» para las tablas de rappasoft.
 *
 * Solo cambia clases: búsqueda, orden, filtros y paginación siguen siendo
 * los del paquete. Cada tabla lo aplica llamando a aplicarEstiloDeTabla()
 * dentro de configure(), conforme se rediseña su pantalla.
 *
 * Ojo con el paquete: para quitar sus colores y medidas por omisión hay que
 * apagar a la vez 'default', 'default-colors' y 'default-styling'.
 */
trait EstiloDeTabla
{
    private const SIN_DEFAULTS = ['default' => false, 'default-colors' => false, 'default-styling' => false];

    protected function aplicarEstiloDeTabla(): void
    {
        $this->setTableWrapperAttributes(self::SIN_DEFAULTS + [
            'class' => 'relative overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-800',
        ])
            ->setTableAttributes(self::SIN_DEFAULTS + [
                'class' => 'min-w-full text-left text-sm',
            ])
            ->setTheadAttributes(self::SIN_DEFAULTS + [
                'class' => 'bg-slate-50 dark:bg-slate-800/60',
            ])
            ->setTbodyAttributes(self::SIN_DEFAULTS + [
                'class' => 'divide-y divide-slate-100 bg-white dark:divide-slate-800 dark:bg-slate-900',
            ])
            // La columna «Acciones» va alineada a la derecha, como sus botones.
            ->setThAttributes(fn ($columna) => self::SIN_DEFAULTS + [
                'class' => 'whitespace-nowrap px-3 py-3 text-xs font-semibold uppercase tracking-wider text-slate-500 first:pl-5 last:pr-5 dark:text-slate-400'
                    .($columna->getTitle() === 'Acciones' ? ' text-right' : ''),
            ])
            ->setThSortButtonAttributes(fn () => self::SIN_DEFAULTS + [
                'class' => 'group flex items-center gap-1 text-xs font-semibold uppercase tracking-wider text-slate-500 hover:text-slate-900 focus:outline-none dark:text-slate-400 dark:hover:text-slate-100',
            ])
            // Las filas conservan las clases del paquete: de ahí sale el «hidden»
            // de la fila desplegable de las columnas plegadas en celular. Su
            // rayado alterno se anula en app.css (.rappasoft-striped-row).
            ->setTrAttributes(fn () => [
                'class' => 'group transition-colors duration-150',
            ])
            ->setTdAttributes(fn () => self::SIN_DEFAULTS + [
                'class' => 'px-3 py-3.5 align-middle text-sm text-slate-700 first:pl-5 last:pr-5 dark:text-slate-300',
            ])
            ->setSearchFieldAttributes([
                'class' => 'h-10 w-full rounded-lg border border-slate-200 bg-slate-50 px-3.5 text-sm text-slate-900 placeholder:text-slate-400 transition-colors focus:border-indigo-600 focus:bg-white focus:ring-[3px] focus:ring-indigo-600/15 sm:w-80 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100 dark:focus:bg-slate-900',
            ])
            ->setPerPageFieldAttributes([
                'default-colors' => false,
                'default-styling' => false,
                'class' => 'h-10 rounded-lg border border-slate-200 bg-white pl-3 pr-8 text-sm text-slate-900 focus:border-indigo-600 focus:ring-[3px] focus:ring-indigo-600/15 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-100',
            ])
            ->setSortingPillsItemAttributes(self::SIN_DEFAULTS + [
                'class' => 'inline-flex h-6 items-center gap-1 rounded-full bg-indigo-50 px-2.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300',
            ])
            ->setSortingPillsClearSortButtonAttributes(self::SIN_DEFAULTS + [
                'class' => 'ml-0.5 inline-flex h-4 w-4 items-center justify-center rounded-full text-indigo-400 hover:bg-indigo-100 hover:text-indigo-600 focus:outline-none dark:hover:bg-indigo-500/20',
            ])
            ->setSortingPillsClearAllButtonAttributes(self::SIN_DEFAULTS + [
                'class' => 'text-xs font-medium text-slate-500 hover:text-indigo-600 focus:outline-none dark:text-slate-400 dark:hover:text-indigo-400',
            ])
            ->setFilterPillsItemAttributes(self::SIN_DEFAULTS + [
                'class' => 'inline-flex h-6 items-center gap-1 rounded-full bg-indigo-50 px-2.5 text-xs font-medium text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300',
            ])
            ->setFilterPillsResetFilterButtonAttributes(self::SIN_DEFAULTS + [
                'class' => 'ml-0.5 inline-flex h-4 w-4 items-center justify-center rounded-full text-indigo-400 hover:bg-indigo-100 hover:text-indigo-600 focus:outline-none dark:hover:bg-indigo-500/20',
            ])
            ->setFilterPillsResetAllButtonAttributes(self::SIN_DEFAULTS + [
                'class' => 'text-xs font-medium text-slate-500 hover:text-indigo-600 focus:outline-none dark:text-slate-400 dark:hover:text-indigo-400',
            ]);
    }
}
