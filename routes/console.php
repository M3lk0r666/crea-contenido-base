<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
 * Cada construcción ya poda su propio proyecto al terminar. Esto recoge lo que
 * aquello no alcanza: los proyectos que ya nadie construye.
 *
 * Solo corre si el servidor tiene la entrada que llama a «php artisan
 * schedule:run» cada minuto. Mientras no la tenga —y en desarrollo no la
 * hay— la limpieza al construir es la única que trabaja.
 */
Schedule::command('contenido:limpiar-construcciones')->dailyAt('03:30');

/*
 * Lo mismo que hace la pantalla de construcciones al abrirse, pero para
 * cuando nadie está mirando: da por perdidas las que llevan demasiado
 * esperando en la cola.
 *
 * Cada cinco minutos y no cada minuto porque el margen de espera se mide en
 * minutos, no en segundos: afinar más no cambiaría nada.
 */
Schedule::command('contenido:revisar-cola')->everyFiveMinutes();
