<?php

namespace App\Services\Import\Word;

/**
 * Un trozo del documento, ya clasificado.
 *
 * Es solo un dato: el lector lo produce y el validador lo interpreta. No
 * sabe nada de Markdown ni de la base.
 */
class BloqueDeWord
{
    public function __construct(
        /** titulo-documento | titulo | parrafo | paso | vineta | nota | imagen | tabla */
        public readonly string $tipo,
        public readonly string $texto,
        /** Posición dentro del cuerpo, para poder decir dónde está lo que falla. */
        public readonly int $posicion,
        /**
         * El mismo texto con las negritas y cursivas ya en Markdown.
         *
         * Va aparte del texto plano a propósito: clasificar (¿es nota?, ¿va
         * numerado?) se hace sobre el plano, y los asteriscos estorbarían.
         */
        public readonly string $textoMarcado = '',
        /** Solo en «titulo»: 1, 2, 3… */
        public readonly ?int $nivel = null,
        /** Solo en «imagen»: rutas dentro del .docx, como «word/media/image3.png». */
        public readonly array $imagenes = [],
        /** Solo en «tabla». @var array<int, array<int, string>> */
        public readonly array $filas = [],
        public readonly bool $negritas = false,
        /** Solo en «paso»: la numeración venía escrita a mano, no era lista de Word. */
        public readonly bool $aMano = false,
        /** Solo en «nota»: el identificador de TiposDeNota. */
        public readonly ?string $tipoDeNota = null,
    ) {}

    /**
     * Un párrafo en negritas, corto y sin punto final parece un título que
     * nadie marcó como tal. Es el caso más común en los documentos reales y
     * lo que el validador propone corregir antes de importar.
     */
    public function pareceTitulo(): bool
    {
        return $this->tipo === 'parrafo'
            && $this->negritas
            && $this->texto !== ''
            && mb_strlen($this->texto) < 80
            && ! str_ends_with($this->texto, '.');
    }
}
