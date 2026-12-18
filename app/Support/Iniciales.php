<?php

namespace App\Support;

use Normalizer;

/**
 * Iniciales de una persona para su avatar local (fase 6.7.6, T-52).
 *
 * Toma hasta dos palabras del nombre y de cada una su primera letra o cifra,
 * en mayúscula. Se saltan las partículas cortas en minúscula («de», «la»,
 * «y»…) para que «María de la Luz» dé «ML» y no «MD». Admite acentos y
 * letras de cualquier alfabeto; un nombre de una palabra da una letra y un
 * nombre vacío da una cadena vacía (el avatar pone entonces un icono).
 * Nunca usa el correo.
 */
final class Iniciales
{
    public static function de(?string $nombre): string
    {
        $nombre = trim((string) $nombre);

        if ($nombre === '') {
            return '';
        }

        if (class_exists(Normalizer::class)) {
            $nombre = Normalizer::normalize($nombre, Normalizer::FORM_C) ?: $nombre;
        }

        $palabras = preg_split('/\s+/u', $nombre, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $letras = collect($palabras)
            ->map(fn (string $palabra) => preg_match('/[\p{L}\p{N}]/u', $palabra, $m) ? $m[0] : null)
            ->filter();

        $principales = collect($palabras)
            ->filter(function (string $palabra) {
                if (! preg_match('/[\p{L}\p{N}]/u', $palabra, $m)) {
                    return false;
                }

                // Partícula: corta y empieza en minúscula (de, la, y, von…).
                return ! (mb_strlen($palabra) < 4 && mb_strtolower($m[0]) === $m[0] && mb_strtoupper($m[0]) !== $m[0]);
            })
            ->map(fn (string $palabra) => preg_match('/[\p{L}\p{N}]/u', $palabra, $m) ? $m[0] : null)
            ->filter()
            ->values();

        $elegidas = ($principales->isNotEmpty() ? $principales : $letras)->take(2);

        return $elegidas->map(fn (string $letra) => mb_strtoupper($letra))->implode('');
    }
}
